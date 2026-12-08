<?php
/*
 * session/api/deck.php  (Module C - Siaw)
 * ---------------------------------------
 * GET session/api/deck.php?id=SESSION_ID
 * Returns (JSON) the food spot cards the logged-in user still has to swipe.
 *
 * This file has TWO jobs:
 *   1. It holds the shared functions of the swipe/match engine
 *      (find_member_session, deck_spots, mark_done_if_finished ...).
 *      session/swipe.php, session/match.php, api/swipe.php and
 *      api/match_status.php load them with:
 *          define('DECK_LIBRARY_ONLY', true);
 *          require __DIR__ . '/api/deck.php';
 *   2. When the browser opens it directly, it answers the AJAX request
 *      (the code at the bottom, after the "return").
 */
require_once __DIR__ . '/../../includes/bootstrap.php';


/* =====================================================================
 * Shared functions
 * ===================================================================== */

/**
 * Load a session, but ONLY if $userId is a participant of it.
 * Returns the session row (+ the group name and my participant status)
 * or null when the session does not exist / I am not in it.
 */
function find_member_session(int $sessionId, int $userId): ?array
{
    $stmt = db()->prepare(
        'SELECT s.*, g.group_name, p.status AS my_status
         FROM swipe_sessions s
         JOIN friend_groups g ON g.group_id = s.group_id
         JOIN session_participants p ON p.session_id = s.session_id AND p.user_id = ?
         WHERE s.session_id = ?'
    );
    $stmt->execute([$userId, $sessionId]);
    return $stmt->fetch() ?: null;
}

/**
 * Cards per session. Everyone swipes the SAME DECK_SIZE spots (picked from
 * the spots that fit the session), then the spot with the most right swipes
 * wins. A tie (or no likes at all) goes to Spin the Wheel.
 */
const DECK_SIZE = 10;

/**
 * Dietary needs that only WARN instead of hiding food spots.
 *
 * Strict needs (halal, no pork) still hide every spot that cannot cater
 * for them: for Muslim users these are rules, not preferences.
 * For the needs listed here, few food spots are tagged yet and most places
 * have suitable options (e.g. vegetarian dishes), so hiding untagged spots
 * would leave the whole group with an EMPTY deck. "Not tagged" means
 * "not confirmed", not "unsuitable", so these spots stay in the deck with a
 * warning badge such as "Check: Vegetarian".
 * Any new dietary option added later is strict unless it is added here.
 */
const SOFT_DIETARY_CODES = ['vegetarian', 'vegan', 'no_beef', 'nut_allergy', 'seafood_allergy'];

/** "'no_beef', 'nut_allergy', ..." for use inside an SQL IN (...) list. */
function soft_dietary_sql_list(): string
{
    return "'" . implode("', '", SOFT_DIETARY_CODES) . "'";
}

/**
 * The swipe deck: every active food spot that
 *   a) passes the session filters (max price, cuisine, halal only, open now),
 *   b) suits the strict dietary needs of EVERY participant (user_dietary), and
 *   c) $userId has not swiped yet in this session.
 * Each row also lists, in 'unconfirmed_needs', the soft dietary needs of the
 * group that the spot is not tagged for (shown as warnings on the card).
 *
 * Order: best rated first, then most reviewed, then by name. Every member
 * gets the SAME order, so the group reaches a match faster.
 *
 * $session must be a row from find_member_session().
 */
function deck_spots(array $session, int $userId): array
{
    $soft = soft_dietary_sql_list();

    // The first ? is the session id used by the 'unconfirmed_needs' column.
    $params = [(int) $session['session_id']];

    // f = food spot, c = its cuisine, r = average rating (view), dish = one signature dish.
    // LEFT JOIN LATERAL = "for each spot, pick its first signature dish (if any)".
    // unconfirmed_needs = the group's soft needs this spot is NOT tagged for,
    //                     e.g. "Nut allergy|No beef" (NULL when there are none).
    $sql = "SELECT f.spot_id, f.name, f.price_range, f.halal_status, f.photo_path, f.description,
                   c.name AS cuisine,
                   r.avg_rating, COALESCE(r.review_count, 0) AS review_count,
                   dish.dish_name, dish.price AS dish_price, dish.photo_path AS dish_photo,
                   (SELECT string_agg(DISTINCT o.label, '|')
                    FROM session_participants p
                    JOIN user_dietary ud   ON ud.user_id = p.user_id
                    JOIN dietary_options o ON o.dietary_id = ud.dietary_id
                    WHERE p.session_id = ?
                      AND o.code IN ($soft)
                      AND NOT EXISTS (SELECT 1 FROM food_spot_dietary fd
                                      WHERE fd.spot_id = f.spot_id AND fd.dietary_id = ud.dietary_id)
                   ) AS unconfirmed_needs
            FROM food_spots f
            JOIN cuisines c ON c.cuisine_id = f.cuisine_id
            LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
            LEFT JOIN LATERAL (
                SELECT d.dish_name, d.price, d.photo_path
                FROM signature_dishes d
                WHERE d.spot_id = f.spot_id
                ORDER BY d.dish_id
                LIMIT 1
            ) dish ON TRUE
            WHERE f.is_active = TRUE";

    // ---- a) Session filters (NULL / FALSE = no filter) ----
    if ($session['filter_max_price'] !== null) {
        $sql .= ' AND f.price_range <= ?';
        $params[] = (int) $session['filter_max_price'];
    }
    if ($session['filter_cuisine_id'] !== null) {
        $sql .= ' AND f.cuisine_id = ?';
        $params[] = (int) $session['filter_cuisine_id'];
    }
    if ($session['filter_halal_only']) {
        $sql .= " AND f.halal_status IN ('halal_certified', 'muslim_friendly')";
    }
    if ($session['filter_open_now']) {
        // Open now = today's opening hours contain the current time.
        // If close_time < open_time the spot closes after midnight, so it is
        // also open early in the morning on yesterday's hours.
        $sql .= " AND EXISTS (
                    SELECT 1 FROM opening_hours h
                    WHERE h.spot_id = f.spot_id
                      AND (
                            (h.day_of_week = EXTRACT(DOW FROM now())
                             AND (   (h.open_time <= h.close_time AND LOCALTIME BETWEEN h.open_time AND h.close_time)
                                  OR (h.open_time >  h.close_time AND LOCALTIME >= h.open_time)))
                         OR (h.day_of_week = EXTRACT(DOW FROM now() - INTERVAL '1 day')
                             AND h.open_time > h.close_time AND LOCALTIME < h.close_time)
                      )
                  )";
    }

    // ---- b) Strict dietary needs of every participant ----
    // "There is NO participant with a strict need this spot cannot cater for."
    //   Halal need   -> spot must be halal_certified or muslim_friendly
    //   No pork need -> halal / muslim-friendly spots are fine, or a 'no_pork' tag
    //   Soft needs (SOFT_DIETARY_CODES: vegetarian, vegan, allergies, no beef)
    //   are skipped here: they only add a warning badge.
    $sql .= " AND NOT EXISTS (
                SELECT 1
                FROM session_participants p
                JOIN user_dietary ud    ON ud.user_id = p.user_id
                JOIN dietary_options o  ON o.dietary_id = ud.dietary_id
                WHERE p.session_id = ?
                  AND o.code NOT IN ($soft)
                  AND NOT (
                        (o.code IN ('halal', 'no_pork') AND f.halal_status IN ('halal_certified', 'muslim_friendly'))
                     OR EXISTS (SELECT 1 FROM food_spot_dietary fd
                                WHERE fd.spot_id = f.spot_id AND fd.dietary_id = ud.dietary_id)
                  )
              )";
    $params[] = (int) $session['session_id'];

    // ---- c) The session's fixed deck: DECK_SIZE spots in a shuffled order ----
    // md5(session id + spot id) is a "random" order that is the SAME every time
    // for this session, so every member gets the same cards in the same order,
    // and a new session gets a different mix.
    $sql .= " ORDER BY md5(? || '-' || f.spot_id), f.spot_id LIMIT " . DECK_SIZE;
    $params[] = (string) $session['session_id'];

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $deck = $stmt->fetchAll();

    // ---- d) Leave out the cards I have already swiped ----
    $stmt = db()->prepare('SELECT spot_id FROM swipes WHERE session_id = ? AND user_id = ?');
    $stmt->execute([(int) $session['session_id'], $userId]);
    $swiped = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    return array_values(array_filter($deck, function ($spot) use ($swiped) {
        return !in_array((int) $spot['spot_id'], $swiped, true);
    }));
}

/** Text for the halal badge on a card. */
function halal_label(string $status): string
{
    $labels = [
        'halal_certified' => 'Halal',
        'muslim_friendly' => 'Muslim-friendly',
        'non_halal'       => 'Non-halal',
        'unknown'         => 'Halal: unverified',
    ];
    return $labels[$status] ?? $status;
}

/** Turn one deck row into the small array the JavaScript card needs. */
function card_json(array $spot): array
{
    return [
        'spot_id'      => (int) $spot['spot_id'],
        'name'         => $spot['name'],
        'cuisine'      => $spot['cuisine'],
        'price'        => price_label((int) $spot['price_range']),
        'halal_status' => $spot['halal_status'],
        'halal_label'  => halal_label($spot['halal_status']),
        'description'  => $spot['description'],
        'photo_url'    => $spot['photo_path'] ? url($spot['photo_path']) : null,
        'avg_rating'   => $spot['avg_rating'] !== null ? (float) $spot['avg_rating'] : null,
        'review_count' => (int) $spot['review_count'],
        // Soft dietary needs of the group this spot is not tagged for -> warning badges.
        'unconfirmed_needs' => $spot['unconfirmed_needs'] === null ? [] : explode('|', $spot['unconfirmed_needs']),
        'dish'         => $spot['dish_name'] === null ? null : [
            'name'      => $spot['dish_name'],
            'price'     => 'RM' . number_format((float) $spot['dish_price'], 2),
            'photo_url' => $spot['dish_photo'] ? url($spot['dish_photo']) : null,
        ],
    ];
}

/**
 * Called when a user has no cards left:
 *   1. mark them 'done' in session_participants,
 *   2. if EVERY participant is done, count the votes (right swipes):
 *        one spot has the most votes -> session = 'matched' with that spot
 *        a tie, or no likes at all   -> session = 'no_match' (Spin the Wheel
 *                                       then picks between the tied spots)
 * The UPDATEs have WHERE conditions so running them twice changes nothing.
 */
function mark_done_if_finished(int $sessionId, int $userId): void
{
    $stmt = db()->prepare(
        "UPDATE session_participants SET status = 'done'
         WHERE session_id = ? AND user_id = ? AND status <> 'done'"
    );
    $stmt->execute([$sessionId, $userId]);

    // Is anybody still swiping?
    $stmt = db()->prepare("SELECT COUNT(*) FROM session_participants WHERE session_id = ? AND status <> 'done'");
    $stmt->execute([$sessionId]);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }

    count_votes_and_finish($sessionId);
}

/**
 * Count the votes and close the session (status 'swiping' only).
 * Used when everyone has finished, and by session/api/end_voting.php when the
 * leader ends voting early.
 *   one spot has the most votes -> 'matched' with that spot ("Most votes wins!")
 *   a tie, or no votes at all   -> 'no_match' (the wheel spins between the tied spots)
 */
function count_votes_and_finish(int $sessionId): void
{
    // The two spots with the most votes tell us if there is a winner.
    $stmt = db()->prepare(
        "SELECT spot_id, COUNT(*) AS votes FROM swipes
         WHERE session_id = ? AND direction = 'right'
         GROUP BY spot_id ORDER BY votes DESC, spot_id LIMIT 2"
    );
    $stmt->execute([$sessionId]);
    $top = $stmt->fetchAll();
    $hasWinner = $top && (count($top) === 1 || (int) $top[0]['votes'] > (int) $top[1]['votes']);

    if ($hasWinner) {
        $stmt = db()->prepare(
            "UPDATE swipe_sessions SET status = 'matched', matched_spot_id = ?, matched_at = now()
             WHERE session_id = ? AND status = 'swiping'"
        );
        $stmt->execute([(int) $top[0]['spot_id'], $sessionId]);
    } else {
        $stmt = db()->prepare("UPDATE swipe_sessions SET status = 'no_match' WHERE session_id = ? AND status = 'swiping'");
        $stmt->execute([$sessionId]);
    }
}

/**
 * How was the session's spot chosen?
 *   'swipes' -> every participant swiped right on it ("It's a Match!")
 *   'votes'  -> it had the most right swipes, but not from everyone
 *   'wheel'  -> Spin the Wheel picked it (e.g. after a tie)
 */
function decided_by(int $sessionId, int $spotId): string
{
    if (everyone_swiped_right($sessionId, $spotId)) {
        return 'swipes';
    }
    $stmt = db()->prepare(
        "SELECT spot_id, COUNT(*) AS votes FROM swipes
         WHERE session_id = ? AND direction = 'right'
         GROUP BY spot_id ORDER BY votes DESC, spot_id LIMIT 2"
    );
    $stmt->execute([$sessionId]);
    $top = $stmt->fetchAll();
    $uniqueTop = $top && (int) $top[0]['spot_id'] === $spotId
        && (count($top) === 1 || (int) $top[0]['votes'] > (int) $top[1]['votes']);
    return $uniqueTop ? 'votes' : 'wheel';
}

/**
 * Votes per spot for the result page, most votes first:
 *   [['spot_id' => 4, 'name' => 'Restoran ...', 'votes' => 3], ...]
 * Spots nobody voted for are left out.
 */
function vote_breakdown(int $sessionId): array
{
    $stmt = db()->prepare(
        "SELECT f.spot_id, f.name, COUNT(*) AS votes
         FROM swipes w JOIN food_spots f ON f.spot_id = w.spot_id
         WHERE w.session_id = ? AND w.direction = 'right'
         GROUP BY f.spot_id, f.name
         ORDER BY votes DESC, f.name"
    );
    $stmt->execute([$sessionId]);
    return $stmt->fetchAll();
}

/** The session leader = whoever created the session, or the group owner. */
function is_session_leader(array $session, int $userId): bool
{
    if ((int) $session['created_by'] === $userId) {
        return true;
    }
    $stmt = db()->prepare('SELECT owner_id FROM friend_groups WHERE group_id = ?');
    $stmt->execute([$session['group_id']]);
    return (int) $stmt->fetchColumn() === $userId;
}

/**
 * Did EVERY participant swipe right on this spot?
 *   true  -> a real swipe match ("It's a Match!")
 *   false -> the spot was chosen another way: Spin the Wheel (wheel/index.php)
 *            also sets status = 'matched' + matched_spot_id, but not everyone
 *            swiped right on it. We work this out from the swipes, so no
 *            extra column is needed.
 */
function everyone_swiped_right(int $sessionId, int $spotId): bool
{
    $stmt = db()->prepare(
        "SELECT (SELECT COUNT(*) FROM swipes
                 WHERE session_id = ? AND spot_id = ? AND direction = 'right')
              = (SELECT COUNT(*) FROM session_participants WHERE session_id = ?)"
    );
    $stmt->execute([$sessionId, $spotId, $sessionId]);
    return (bool) $stmt->fetchColumn();
}

/** Read and check the ?id= (or POST session_id) value. Returns 0 if invalid. */
function session_id_from(string $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? 0 : $id;
}


// Other files only wanted the functions above - stop here for them.
if (defined('DECK_LIBRARY_ONLY')) {
    return;
}


/* =====================================================================
 * AJAX endpoint: GET session/api/deck.php?id=SESSION_ID
 * ===================================================================== */

// AJAX gets a JSON error instead of being redirected to the login page.
if (!is_logged_in()) {
    json_response(['ok' => false, 'error' => 'Please log in again.'], 401);
}

$sessionId = session_id_from(get('id'));
$session = $sessionId ? find_member_session($sessionId, current_user_id()) : null;
if ($session === null) {
    json_response(['ok' => false, 'error' => 'Session not found or you are not in it.'], 404);
}

// Only build a deck while the group is swiping.
if ($session['status'] !== 'swiping') {
    json_response(['ok' => true, 'status' => $session['status'], 'cards' => []]);
}

$cards = array_map('card_json', deck_spots($session, current_user_id()));

// Nothing left for me (e.g. the filters are very strict): I am done.
if (!$cards) {
    mark_done_if_finished($sessionId, current_user_id());
}

// How many cards I have already swiped: lets the page tell
// "no spot fits this session" (0) apart from "you swiped every card".
$countStmt = db()->prepare('SELECT COUNT(*) FROM swipes WHERE session_id = ? AND user_id = ?');
$countStmt->execute([$sessionId, current_user_id()]);
$mySwipes = (int) $countStmt->fetchColumn();

// The deck is the same for everyone apart from their own swipes, so if it is
// empty and NOBODY has swiped yet, no spot fits this session at all. End it
// now ('no_match'), so the group is not stuck and can start a new session.
if (!$cards && $mySwipes === 0) {
    db()->prepare(
        "UPDATE swipe_sessions SET status = 'no_match'
         WHERE session_id = ? AND status = 'swiping'
           AND NOT EXISTS (SELECT 1 FROM swipes WHERE session_id = ?)"
    )->execute([$sessionId, $sessionId]);
}

json_response([
    'ok'            => true,
    'status'        => $session['status'],
    'cards'         => $cards,
    'swiped_count'  => $mySwipes,
]);

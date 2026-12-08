<?php
/*
 * wheel/index.php?session_id=  -  "Can't agree? Spin the wheel!"
 * ---------------------------------------------------------------
 * Module B unique feature (Charles).
 *
 * 1. Only members of the session's group may open this page.
 * 2. Wheel candidates (max 8):
 *      - the spots with the MOST right swipes in this session, or
 *      - if nobody swiped right yet: active spots that fit the session filters.
 * 3. assets/js/wheel.js draws the wheel on a <canvas>, spins it and shows
 *    the result card (links to the food spot page and the review form).
 * 4. "Let's go here!" (POST) saves the result in swipe_sessions.matched_spot_id
 *    - the same column the match engine uses - but ONLY if the session has
 *    no result yet. This also makes review/create.php work, because a review
 *    linked to a session must be for that session's matched spot (foreign key).
 *
 * Tables read: swipe_sessions, group_members, session_participants, swipes,
 *              food_spots, cuisines, opening_hours
 * Table updated: swipe_sessions (matched_spot_id, matched_at, status)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

// Shared swipe-engine functions (soft_dietary_sql_list() for the dietary rule).
define('DECK_LIBRARY_ONLY', true);
require_once __DIR__ . '/../session/api/deck.php';

const WHEEL_MAX_SPOTS = 8;                                  // more than 8 slices gets hard to read
const WHEEL_OPEN_STATUSES = ['lobby', 'swiping', 'no_match']; // a result can still be saved

/* ------------------------------------------------------------------
 * Helper functions (application logic)
 * ------------------------------------------------------------------ */

/**
 * SQL condition: food spot "f" suits the dietary needs of EVERY participant
 * of the session (same rules as the swipe deck in Module C):
 *   "There is NO participant with a need this spot cannot cater for."
 *     Halal need   -> spot must be halal_certified or muslim_friendly
 *     No pork need -> halal / muslim-friendly spots are fine, or a 'no_pork' tag
 *     (no other strict needs at the moment)
 *     Soft needs (vegetarian, vegan, allergies, no beef) never remove a spot - see SOFT_DIETARY_CODES
 *     in session/api/deck.php - so liked spots with a warning can still win.
 * It has ONE ? placeholder: the session id.
 */
function wheel_dietary_sql(): string
{
    return "NOT EXISTS (
                SELECT 1
                FROM session_participants p
                JOIN user_dietary ud   ON ud.user_id = p.user_id
                JOIN dietary_options o ON o.dietary_id = ud.dietary_id
                WHERE p.session_id = ?
                  AND o.code NOT IN (" . soft_dietary_sql_list() . ")
                  AND NOT (
                        (o.code IN ('halal', 'no_pork') AND f.halal_status IN ('halal_certified', 'muslim_friendly'))
                     OR EXISTS (SELECT 1 FROM food_spot_dietary fd
                                WHERE fd.spot_id = f.spot_id AND fd.dietary_id = ud.dietary_id)
                  )
            )";
}

/**
 * The spots TIED for the most right swipes in this session (the wheel breaks
 * the tie between them).
 * Spots that break a participant's dietary needs are left out (e.g. someone
 * changed their needs after swiping). Ties are sorted by spot_id so the list
 * is always the same (needed when we check a POSTed spot later).
 */
function wheel_top_swiped(int $sessionId): array
{
    $stmt = db()->prepare(
        "SELECT f.spot_id, f.name, f.price_range, f.halal_status, c.name AS cuisine,
                COUNT(*) AS votes
         FROM swipes s
         JOIN food_spots f ON f.spot_id = s.spot_id
         JOIN cuisines c   ON c.cuisine_id = f.cuisine_id
         WHERE s.session_id = ? AND s.direction = 'right' AND f.is_active
           AND " . wheel_dietary_sql() . "
         GROUP BY f.spot_id, f.name, f.price_range, f.halal_status, c.name
         HAVING COUNT(*) = (SELECT MAX(v) FROM (SELECT COUNT(*) AS v FROM swipes
                                                WHERE session_id = ? AND direction = 'right'
                                                GROUP BY spot_id) top_votes)
         ORDER BY votes DESC, f.spot_id
         LIMIT " . WHEEL_MAX_SPOTS
    );
    $stmt->execute([$sessionId, $sessionId, $sessionId]);
    return $stmt->fetchAll();
}

/**
 * Active spots that fit the session's filters AND every participant's
 * dietary needs (used when nobody swiped right). Picks a random 8.
 * If $onlySpotId is given, it only checks that ONE spot
 * (returns 1 row if it fits, 0 rows if not).
 */
function wheel_filtered_spots(array $session, ?int $onlySpotId = null): array
{
    // Build the WHERE part step by step; every value uses a ? placeholder.
    // Dietary needs of every participant first (same rules as the swipe deck).
    $where = ['f.is_active', wheel_dietary_sql()];
    $params = [(int) $session['session_id']];

    if ($session['filter_max_price'] !== null) {
        $where[] = 'f.price_range <= ?';
        $params[] = (int) $session['filter_max_price'];
    }
    if ($session['filter_cuisine_id'] !== null) {
        $where[] = 'f.cuisine_id = ?';
        $params[] = (int) $session['filter_cuisine_id'];
    }
    if ($session['filter_halal_only']) {
        $where[] = "f.halal_status IN ('halal_certified', 'muslim_friendly')";
    }
    if ($session['filter_open_now']) {
        // Open now = today's hours contain the current time, OR yesterday's
        // hours go past midnight (close_time < open_time) and are not over yet.
        $today = (int) date('w');           // 0 = Sunday ... 6 = Saturday
        $yesterday = ($today + 6) % 7;
        $now = date('H:i:s');
        $where[] = 'EXISTS (
            SELECT 1 FROM opening_hours h
            WHERE h.spot_id = f.spot_id AND (
                (h.day_of_week = ? AND h.open_time <= h.close_time AND ? BETWEEN h.open_time AND h.close_time)
             OR (h.day_of_week = ? AND h.open_time >  h.close_time AND ? >= h.open_time)
             OR (h.day_of_week = ? AND h.open_time >  h.close_time AND ? <  h.close_time)
            ))';
        array_push($params, $today, $now, $today, $now, $yesterday, $now);
    }
    if ($onlySpotId !== null) {
        $where[] = 'f.spot_id = ?';
        $params[] = $onlySpotId;
    }

    $sql = 'SELECT f.spot_id, f.name, f.price_range, f.halal_status, c.name AS cuisine, 0 AS votes
            FROM food_spots f
            JOIN cuisines c ON c.cuisine_id = f.cuisine_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY random()
            LIMIT ' . WHEEL_MAX_SPOTS;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Readable halal status for the result card. */
function wheel_halal_label(string $status): string
{
    $labels = [
        'halal_certified' => 'Halal certified',
        'muslim_friendly' => 'Muslim friendly',
        'non_halal'       => 'Non-halal',
        'unknown'         => 'Halal: unverified',
    ];
    return $labels[$status] ?? $status;
}

/* ------------------------------------------------------------------
 * 1. Validate the session id and load the session
 * ------------------------------------------------------------------ */
$sessionId = filter_var(is_post() ? post('session_id') : get('session_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($sessionId === false) {
    flash('error', 'Please choose a swipe session first.');
    redirect('session/index.php');
}

$stmt = db()->prepare(
    'SELECT s.*, g.group_name
     FROM swipe_sessions s
     JOIN friend_groups g ON g.group_id = s.group_id
     WHERE s.session_id = ?'
);
$stmt->execute([$sessionId]);
$session = $stmt->fetch();
if (!$session) {
    flash('error', 'That swipe session does not exist.');
    redirect('session/index.php');
}

/* ------------------------------------------------------------------
 * 2. Only members of this session's group may spin
 * ------------------------------------------------------------------ */
$stmt = db()->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?');
$stmt->execute([$session['group_id'], current_user_id()]);
if (!$stmt->fetchColumn()) {
    http_response_code(403);
    exit('Sorry, only members of this group can spin the wheel.');
}

// The wheel can save a result only while the session has none yet.
$canRecord = $session['matched_spot_id'] === null
    && in_array($session['status'], WHEEL_OPEN_STATUSES, true);

// Only the session LEADER (creator or group owner) decides with the wheel,
// so on a tie everybody doesn't spin their own wheel and get a different
// answer. Everyone else watches and is sent to the result automatically.
$isLeader = is_session_leader($session, current_user_id());
$stmt = db()->prepare('SELECT full_name FROM users WHERE user_id = ?');
$stmt->execute([$session['created_by']]);
$leaderName = (string) $stmt->fetchColumn();
$waitForLeader = $canRecord && !$isLeader;

/* ------------------------------------------------------------------
 * 3. Candidates: most right-swiped spots, else spots fitting the filters
 * ------------------------------------------------------------------ */
$candidates = wheel_top_swiped($sessionId);
$fromSwipes = count($candidates) > 0;
if (!$fromSwipes) {
    $candidates = wheel_filtered_spots($session);
}

/* ------------------------------------------------------------------
 * 4. POST "Let's go here!" -> save the wheel result
 * ------------------------------------------------------------------ */
if (is_post() && post('action') === 'group_spin') {
    // The leader's spin (AJAX from wheel.js). The SERVER picks the spot and
    // saves it at once, so every phone can play the same spin: the others
    // read the spot from session/api/match_status.php (wheel-wait.js).
    verify_csrf();
    if (!$isLeader) {
        json_response(['ok' => false, 'error' => 'Only the session leader can spin for the group.'], 403);
    }
    $resultUrl = url('session/match.php?id=' . $sessionId);
    if ($canRecord && $candidates) {
        $picked = $candidates[random_int(0, count($candidates) - 1)];
        // Same guard as below: never overwrite a result that is already saved.
        $stmt = db()->prepare(
            "UPDATE swipe_sessions
             SET matched_spot_id = ?, matched_at = now(), status = 'matched'
             WHERE session_id = ? AND matched_spot_id IS NULL
               AND status IN ('lobby', 'swiping', 'no_match')"
        );
        $stmt->execute([(int) $picked['spot_id'], $sessionId]);
    }
    // Answer with whatever is saved now (mine, or an earlier result).
    $stmt = db()->prepare('SELECT matched_spot_id FROM swipe_sessions WHERE session_id = ?');
    $stmt->execute([$sessionId]);
    $savedSpot = $stmt->fetchColumn();
    if (!$savedSpot) {
        json_response(['ok' => false, 'error' => 'Nothing to spin.'], 422);
    }
    json_response(['ok' => true, 'spot_id' => (int) $savedSpot, 'result_url' => $resultUrl]);
}

if (is_post()) {
    verify_csrf();
    $spotId = filter_var(post('spot_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    // The spot must really be one of this session's wheel candidates.
    $isCandidate = false;
    if ($spotId !== false) {
        if ($fromSwipes) {
            $isCandidate = in_array($spotId, array_map('intval', array_column($candidates, 'spot_id')), true);
        } else {
            $isCandidate = count(wheel_filtered_spots($session, $spotId)) === 1;
        }
    }

    if (!$isCandidate) {
        flash('error', 'That food spot is not on this wheel. Please spin again.');
    } elseif ($waitForLeader) {
        flash('error', 'Only the session leader can spin the wheel for the group.');
    } elseif (!$canRecord) {
        flash('info', 'This session already has a result, so the spin was not saved.');
    } else {
        // "AND matched_spot_id IS NULL" stops two phones saving at the same time
        // (or overwriting a real match from the swipe engine).
        $stmt = db()->prepare(
            "UPDATE swipe_sessions
             SET matched_spot_id = ?, matched_at = now(), status = 'matched'
             WHERE session_id = ? AND matched_spot_id IS NULL
               AND status IN ('lobby', 'swiping', 'no_match')"
        );
        $stmt->execute([$spotId, $sessionId]);
        if ($stmt->rowCount() === 1) {
            // Straight to the result page (confetti!) when I am in the session.
            $stmt = db()->prepare('SELECT 1 FROM session_participants WHERE session_id = ? AND user_id = ?');
            $stmt->execute([$sessionId, current_user_id()]);
            if ($stmt->fetchColumn()) {
                redirect('session/match.php?id=' . $sessionId);
            }
            flash('success', 'Decided! The wheel picked your makan spot.');
        } else {
            flash('info', 'Someone in your group already decided. Here is the result.');
        }
    }
    redirect('wheel/index.php?session_id=' . $sessionId);
}

/* ------------------------------------------------------------------
 * 5. Data for the page
 * ------------------------------------------------------------------ */
// The saved result (from the match engine or an earlier spin), if any.
$decided = null;
if ($session['matched_spot_id'] !== null) {
    $stmt = db()->prepare(
        'SELECT f.spot_id, f.name, f.price_range, f.halal_status, c.name AS cuisine
         FROM food_spots f JOIN cuisines c ON c.cuisine_id = f.cuisine_id
         WHERE f.spot_id = ?'
    );
    $stmt->execute([$session['matched_spot_id']]);
    $decided = $stmt->fetch() ?: null;
}

$stmt = db()->prepare('SELECT COUNT(*) FROM session_participants WHERE session_id = ?');
$stmt->execute([$sessionId]);
$participantCount = (int) $stmt->fetchColumn();

// Right swipes in this session (only used to word the "where do these spots come from" text).
$stmt = db()->prepare("SELECT COUNT(*) FROM swipes WHERE session_id = ? AND direction = 'right'");
$stmt->execute([$sessionId]);
$rightSwipeCount = (int) $stmt->fetchColumn();

// "1 spot" but "3 spots" in the text above the wheel.
$spotWord = count($candidates) === 1 ? 'spot' : 'spots';

// Only send what the JavaScript needs (no private data).
$wheelData = array_map(function (array $spot): array {
    return [
        'id'      => (int) $spot['spot_id'],
        'name'    => $spot['name'],
        'cuisine' => $spot['cuisine'],
        'price'   => price_label((int) $spot['price_range']),
        'halal'   => wheel_halal_label($spot['halal_status']),
        'votes'   => (int) $spot['votes'],
    ];
}, $candidates);

// Back arrow goes to the right step of the session.
$backPages = ['lobby' => 'session/lobby.php', 'swiping' => 'session/swipe.php'];
$backUrl = ($backPages[$session['status']] ?? 'session/match.php') . '?id=' . $sessionId;

$pageTitle = 'Spin the wheel';
$eyebrow = $session['group_name'];
$showHeading = false;
$extraCss = ['assets/css/wheel.css'];
$extraJs = ['assets/js/wheel.js', 'assets/js/wheel-wait.js'];
require __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title wheel-title">Can't agree?<br>Spin the wheel!</h1>
<p class="lead"><?= e($session['title']) ?></p>

<?php if ($decided): ?>
    <!-- Result already saved for this session -->
    <section class="card card--peach wheel-result">
        <p class="wheel-result__label">You're eating at</p>
        <h2 class="wheel-result__name"><?= e($decided['name']) ?></h2>
        <p class="muted"><?= e($decided['cuisine']) ?> &middot; <?= e(price_label((int) $decided['price_range'])) ?> &middot; <?= e(wheel_halal_label($decided['halal_status'])) ?></p>
        <div class="wheel-result__actions">
            <a class="btn btn--secondary" href="<?= e(url('foodspot/view.php?id=' . (int) $decided['spot_id'])) ?>">View spot</a>
            <a class="btn btn--accent" href="<?= e(url('review/create.php?spot_id=' . (int) $decided['spot_id'] . '&session_id=' . $sessionId)) ?>">Write a review</a>
        </div>
    </section>
<?php endif; ?>

<?php if (!$candidates): ?>
    <!-- Nothing to put on the wheel -->
    <section class="card text-center">
        <p>No food spots fit this session's filters and everyone's dietary needs yet.</p>
        <a class="btn btn--primary" href="<?= e(url('foodspot/index.php')) ?>">Browse food spots</a>
    </section>
<?php else: ?>
    <p class="muted wheel-source">
        <?php if ($fromSwipes): ?>
            The <?= count($candidates) ?> <?= $spotWord ?> your group swiped right on the most.
        <?php else: ?>
            <?php if ($rightSwipeCount > 0): ?>
                <!-- There were right swipes, but those spots break someone's dietary needs. -->
                None of the spots your group liked work for everyone, so here are
            <?php elseif (in_array($session['status'], ['lobby', 'swiping'], true)): ?>
                Nobody swiped right yet, so here are
            <?php else: ?>
                <!-- Swiping is over (e.g. no_match): there will be no more swipes. -->
                Nobody swiped right on any spot, so here are
            <?php endif; ?>
            <?= count($candidates) ?> <?= $spotWord ?> that fit your filters and everyone's dietary needs.
        <?php endif; ?>
        <?php if (!$canRecord): ?>
            This session is already decided &ndash; spinning is just for fun.
        <?php endif; ?>
    </p>

    <!-- The wheel. Spot data is passed to wheel.js as JSON. -->
    <div class="wheel"
         id="wheel"
         data-spots="<?= e(json_encode($wheelData)) ?>"
         data-participants="<?= $participantCount ?>"
         data-view-url="<?= e(url('foodspot/view.php?id=')) ?>"
         <?php if ($canRecord && $isLeader): ?>
         data-group-spin-url="<?= e(url('wheel/index.php')) ?>"
         data-session-id="<?= (int) $sessionId ?>"
         data-csrf="<?= e(csrf_token()) ?>"
         <?php endif; ?>>
        <div class="wheel__pointer" aria-hidden="true"></div>
        <canvas class="wheel__canvas" id="wheel-canvas" width="320" height="320"
                role="img" aria-label="Wheel with <?= count($candidates) ?> food spots"></canvas>
    </div>
    <noscript><p class="field-error text-center">Please turn on JavaScript to spin the wheel.</p></noscript>

    <?php if ($waitForLeader): ?>
        <!-- Not the leader: wait; wheel-wait.js opens the result once it is saved. -->
        <section class="card card--peach text-center wait-leader" id="wait-for-leader"
                 data-status-url="<?= e(url('session/api/match_status.php?id=' . $sessionId)) ?>"
                 data-result-url="<?= e(url('session/match.php?id=' . $sessionId)) ?>">
            <p class="wait-leader__dots" aria-hidden="true"><span></span><span></span><span></span></p>
            <p><strong>Waiting for <?= e($leaderName) ?> to spin&hellip;</strong></p>
            <p class="muted">The leader spins for the whole group. Keep this page open to watch the wheel spin.</p>
        </section>
    <?php else: ?>
        <button type="button" class="btn btn--accent btn--block" id="spin-button"><?= $canRecord ? 'Spin for the group!' : 'Spin!' ?></button>
        <?php if ($canRecord): ?>
            <p class="muted text-center">Everyone in the session watches this spin on their phone. The result is final.</p>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Result card: hidden until the wheel stops (filled in by wheel.js) -->
    <section class="card card--peach wheel-result" id="wheel-result" hidden aria-live="polite">
        <p class="wheel-result__label">The wheel says</p>
        <h2 class="wheel-result__name" id="result-name"></h2>
        <p class="muted" id="result-meta"></p>
        <div class="wheel-result__actions">
            <a class="btn btn--secondary" id="result-view" href="#">View spot</a>
        </div>
        <p class="muted wheel-result__hint" id="wheel-going" hidden>Saved for the whole group &ndash; opening the result&hellip;</p>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

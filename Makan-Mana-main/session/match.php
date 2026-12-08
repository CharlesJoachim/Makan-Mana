<?php
/*
 * session/match.php?id=SESSION_ID  (Module C - Siaw)
 * --------------------------------------------------
 * The result of a swipe session.
 *   status 'matched'  -> the food spot everyone swiped right on, with links to
 *                        the spot page (Module B) and "Review after eating" (Module C2).
 *                        If not everyone swiped right on it, Spin the Wheel picked it:
 *                        then the page says "The wheel picked" instead of "It's a Match!"
 *   status 'no_match' -> a tie for the most votes (or no votes at all):
 *                        "Spin the wheel" between the tied spots (Module B)
 *   Both show "How you voted": right swipes per spot.
 *   other statuses    -> send the user to the right page (lobby / swipe deck)
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

define('DECK_LIBRARY_ONLY', true);
require __DIR__ . '/api/deck.php';   // find_member_session(), halal_label(), session_id_from()

$userId = current_user_id();

// ---------- 1. Which session? Am I in it? ----------
$sessionId = session_id_from(get('id'));
$session = $sessionId ? find_member_session($sessionId, $userId) : null;
if ($session === null) {
    flash('error', 'That swipe session was not found, or you are not part of it.');
    redirect('session/index.php');
}

// ---------- 2. Not finished yet? Go to the right page ----------
if ($session['status'] === 'lobby') {
    redirect('session/lobby.php?id=' . $sessionId);
}
if ($session['status'] === 'swiping') {
    redirect('session/swipe.php?id=' . $sessionId);
}
if ($session['status'] === 'cancelled') {
    flash('info', 'This session was cancelled.');
    redirect('session/index.php');
}

// ---------- 3. Load the result ----------
$spot = null;       // the matched spot (status matched)
$dishes = [];       // its signature dishes
$myReviewId = null; // my review of this session, if I already wrote one
$byWheel = false;   // true = the spot was chosen by Spin the Wheel, not by swipes
$decidedBy = '';    // 'swipes' (everyone said yes), 'votes' (most votes) or 'wheel'
$topSpot = null;    // most liked spot (status no_match)

if ($session['status'] === 'matched' && $session['matched_spot_id'] !== null) {
    $stmt = db()->prepare(
        'SELECT f.*, c.name AS cuisine, r.avg_rating, COALESCE(r.review_count, 0) AS review_count
         FROM food_spots f
         JOIN cuisines c ON c.cuisine_id = f.cuisine_id
         LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
         WHERE f.spot_id = ?'
    );
    $stmt->execute([$session['matched_spot_id']]);
    $spot = $stmt->fetch() ?: null;

    // Everyone said yes, most votes, or picked by Spin the Wheel (after a tie).
    $decidedBy = decided_by($sessionId, (int) $session['matched_spot_id']);
    $byWheel = $decidedBy === 'wheel';

    $stmt = db()->prepare(
        'SELECT dish_name, price FROM signature_dishes WHERE spot_id = ? ORDER BY dish_id LIMIT 3'
    );
    $stmt->execute([$session['matched_spot_id']]);
    $dishes = $stmt->fetchAll();

    // One review per person per session (UNIQUE user_id, session_id).
    $stmt = db()->prepare('SELECT review_id FROM visit_reviews WHERE user_id = ? AND session_id = ?');
    $stmt->execute([$userId, $sessionId]);
    $myReviewId = $stmt->fetchColumn() ?: null;
}

// ---------- Share / directions / calendar (only for a matched spot) ----------
$shareText = '';
$mapsUrl   = '';
$waUrl     = '';
if ($spot) {
    // Area = the town part of the address: "Jalan Genuang, 85000 Segamat, Johor" -> "Segamat".
    $parts = array_values(array_filter(array_map('trim', explode(',', $spot['address']))));
    $area  = count($parts) >= 2 ? $parts[count($parts) - 2] : ($parts[0] ?? '');
    $area  = trim(preg_replace('/^\d{5}\s*/', '', $area)) ?: $spot['address'];

    $mapsUrl   = 'https://www.google.com/maps/dir/?api=1&destination='
        . rawurlencode($spot['latitude'] . ',' . $spot['longitude']);
    $shareText = 'We are eating at ' . $spot['name'] . ' (' . $area . ')! Google Maps: ' . $mapsUrl;
    $waUrl     = 'https://wa.me/?text=' . rawurlencode($shareText);
}

if ($session['status'] === 'no_match') {
    // The spot with the most right swipes (shown as "closest to a match").
    $stmt = db()->prepare(
        "SELECT f.spot_id, f.name, COUNT(*) AS likes
         FROM swipes w JOIN food_spots f ON f.spot_id = w.spot_id
         WHERE w.session_id = ? AND w.direction = 'right'
         GROUP BY f.spot_id, f.name
         ORDER BY likes DESC, f.name
         LIMIT 1"
    );
    $stmt->execute([$sessionId]);
    $topSpot = $stmt->fetch() ?: null;
}

// On a tie only the leader spins the wheel; everyone else waits for the result.
$isLeader = is_session_leader($session, $userId);
$stmt = db()->prepare('SELECT full_name FROM users WHERE user_id = ?');
$stmt->execute([$session['created_by']]);
$leaderName = (string) $stmt->fetchColumn();

// Tie (spots got votes): non-leaders go straight to the wheel page to WATCH
// the leader's spin live; they see the vote breakdown on the result page after.
if ($session['status'] === 'no_match' && $topSpot && !$isLeader) {
    redirect('wheel/index.php?session_id=' . $sessionId);
}

// Votes per spot ("Nasi Lemak 3 votes, Pizza 1 ...") for the "How you voted" card.
$votes = vote_breakdown($sessionId);

// Who took part (names shown under the result).
$stmt = db()->prepare(
    'SELECT u.full_name, u.avatar_path
     FROM session_participants p JOIN users u ON u.user_id = p.user_id
     WHERE p.session_id = ?
     ORDER BY u.full_name'
);
$stmt->execute([$sessionId]);
$people = $stmt->fetchAll();

// ---------- 4. Page ----------
if ($session['status'] !== 'matched') {
    $pageTitle = $topSpot ? 'Tie! Spin the wheel' : 'No votes this time';
} elseif ($byWheel) {
    $pageTitle = 'The wheel has spoken';
} elseif ($decidedBy === 'votes') {
    $pageTitle = 'Most votes wins!';
} else {
    $pageTitle = "It's a Match!";
}
$eyebrow   = $session['group_name'] . ' · ' . $session['title'];
$backUrl   = 'session/index.php';
$extraCss  = ['assets/css/swipe.css', 'assets/css/wheel.css'];   // wheel.css: waiting dots on a tie
require __DIR__ . '/../includes/header.php';
?>

<?php if ($session['status'] === 'matched' && $spot): ?>
    <!-- ===== Matched ===== -->
    <section class="card card--peach result-card">
        <?php if ($spot['photo_path']): ?>
            <img class="result-card__photo" src="<?= e(url($spot['photo_path'])) ?>" alt="<?= e($spot['name']) ?>">
        <?php else: ?>
            <div class="result-card__photo result-card__photo--empty" aria-hidden="true"><?= spot_emoji($spot['name'], $spot['cuisine'] ?? '') ?></div>
        <?php endif; ?>

        <?php if ($byWheel): ?>
            <p class="muted result-card__lead">The wheel picked &#127905;</p>
        <?php elseif ($decidedBy === 'votes'): ?>
            <p class="muted result-card__lead">Your group's top pick &#128499;&#65039;</p>
        <?php else: ?>
            <p class="muted result-card__lead">Everyone swiped right on</p>
        <?php endif; ?>
        <h2 class="result-card__name"><?= e($spot['name']) ?></h2>

        <div class="spot-card__badges">
            <span class="badge badge--<?= e($spot['halal_status']) ?>"><?= e(halal_label($spot['halal_status'])) ?></span>
            <span class="badge"><?= e($spot['cuisine']) ?></span>
            <span class="badge"><?= e(price_label((int) $spot['price_range'])) ?></span>
        </div>

        <p class="spot-card__rating">
            <?php if ($spot['avg_rating'] !== null): ?>
                &#9733; <?= e($spot['avg_rating']) ?> (<?= e($spot['review_count']) ?> reviews)
            <?php else: ?>
                &#9734; No reviews yet
            <?php endif; ?>
        </p>
        <p class="muted">&#128205; <?= e($spot['address']) ?></p>
        <?php if ($spot['description']): ?>
            <p><?= e($spot['description']) ?></p>
        <?php endif; ?>

        <?php if ($dishes): ?>
            <h3>Must try</h3>
            <ul class="list result-dishes">
                <?php foreach ($dishes as $dish): ?>
                    <li><span><?= e($dish['dish_name']) ?></span> <strong>RM<?= e(number_format((float) $dish['price'], 2)) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($session['matched_at']): ?>
            <p class="muted"><?= $byWheel ? 'Decided on' : 'Matched on' ?> <?= e(date('j M Y, g:i a', strtotime($session['matched_at']))) ?></p>
        <?php endif; ?>
    </section>

    <div class="stack">
        <a class="btn btn--accent btn--block" href="<?= e(url('foodspot/view.php?id=' . $spot['spot_id'])) ?>">View food spot &amp; map</a>
        <?php if ($myReviewId): ?>
            <a class="btn btn--primary btn--block" href="<?= e(url('review/edit.php?id=' . $myReviewId)) ?>">Edit my review</a>
        <?php else: ?>
            <a class="btn btn--primary btn--block" href="<?= e(url('review/create.php?spot_id=' . $spot['spot_id'] . '&session_id=' . $sessionId)) ?>">Review after eating</a>
        <?php endif; ?>
    </div>

    <!-- ===== Tell the group / get there / save the date ===== -->
    <section class="card match-plan" aria-labelledby="match-plan-title">
        <h2 class="match-plan__title" id="match-plan-title">Make it happen</h2>
        <div class="match-plan__actions">
            <!-- Without JavaScript this is a plain WhatsApp link; match-share.js uses
                 the phone's share sheet (navigator.share) when it is available. -->
            <a class="btn btn--secondary btn--block" id="share-group"
               href="<?= e($waUrl) ?>" target="_blank" rel="noopener"
               data-share-title="<?= e($spot['name']) ?>"
               data-share-text="<?= e($shareText) ?>">&#128228; Share to group</a>
            <a class="btn btn--secondary btn--block" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener">&#129517; Open in Google Maps</a>
        </div>

        <form class="match-plan__calendar" method="get" action="<?= e(url('session/ics.php')) ?>">
            <input type="hidden" name="id" value="<?= e($sessionId) ?>">
            <p class="match-plan__label">&#128197; Add to calendar</p>
            <div class="match-plan__when">
                <div class="field">
                    <label for="ics-day">Day</label>
                    <select class="input" id="ics-day" name="day">
                        <option value="today">Today</option>
                        <option value="tomorrow">Tomorrow</option>
                    </select>
                </div>
                <div class="field">
                    <label for="ics-time">Time</label>
                    <input class="input" type="time" id="ics-time" name="time" value="19:00" required>
                </div>
            </div>
            <button type="submit" class="btn btn--primary btn--block">Download calendar event (.ics)</button>
        </form>
        <p class="muted match-plan__status" id="share-status" role="status" aria-live="polite"></p>
    </section>

    <!-- One burst of emoji confetti for every result (a gentle fade instead of
         falling when the phone asks for less motion). match-share.js plays it. -->
    <div class="match-confetti" id="match-confetti" aria-hidden="true">
        <?php foreach (['&#127881;', '&#127836;', '&#10024;', '&#127829;', '&#127881;', '&#129361;', '&#10024;', '&#127835;',
                        '&#127882;', '&#127843;', '&#10024;', '&#129474;', '&#127881;', '&#127860;', '&#127882;', '&#129385;'] as $piece): ?>
            <span><?= $piece ?></span>
        <?php endforeach; ?>
    </div>

<?php elseif ($session['status'] === 'matched'): ?>
    <!-- The matched spot was deleted later (matched_spot_id became NULL). -->
    <div class="card card--peach">
        <p>This session had a match, but that food spot no longer exists.</p>
    </div>

<?php else: ?>
    <!-- ===== No match: the deck ran out ===== -->
    <section class="card card--peach result-card">
        <p class="swipe-empty__emoji" aria-hidden="true">&#129300;</p>
        <?php if ($topSpot): ?>
            <h2 class="result-card__name">It's a tie!</h2>
            <p class="muted">More than one spot got the most votes. Let the wheel decide between them.</p>
        <?php else: ?>
            <h2 class="result-card__name">Nobody voted yes</h2>
            <p class="muted">No spot got a single vote. Spin the wheel, or start a new session with other filters.</p>
        <?php endif; ?>
    </section>

    <?php if (!$isLeader): ?>
        <!-- wheel-wait.js opens the result on every phone once the leader's spin is saved -->
        <section class="card text-center wait-leader" id="wait-for-leader"
                 data-status-url="<?= e(url('session/api/match_status.php?id=' . $sessionId)) ?>"
                 data-result-url="<?= e(url('session/match.php?id=' . $sessionId)) ?>">
            <p class="wait-leader__dots" aria-hidden="true"><span></span><span></span><span></span></p>
            <p><strong>Waiting for <?= e($leaderName) ?> to spin the wheel&hellip;</strong></p>
            <p class="muted">The result will open here automatically.</p>
        </section>
    <?php endif; ?>
    <?php if ($isLeader): ?>
        <!-- The group owner and the session creator are both leaders: if the
             other one spins, follow them to the result (wheel-wait.js). -->
        <div id="wait-for-leader" hidden
             data-status-url="<?= e(url('session/api/match_status.php?id=' . $sessionId)) ?>"
             data-result-url="<?= e(url('session/match.php?id=' . $sessionId)) ?>"></div>
    <?php endif; ?>
    <div class="stack">
        <?php if ($isLeader): ?>
            <a class="btn btn--accent btn--block" href="<?= e(url('wheel/index.php?session_id=' . $sessionId)) ?>">&#127905; Spin the wheel for the group</a>
        <?php else: ?>
            <a class="btn btn--secondary btn--block" href="<?= e(url('wheel/index.php?session_id=' . $sessionId)) ?>">&#127905; Watch the wheel</a>
        <?php endif; ?>
        <a class="btn btn--secondary btn--block" href="<?= e(url('session/create.php?group_id=' . $session['group_id'])) ?>">Start a new session</a>
    </div>
<?php endif; ?>

<?php if ($votes): ?>
    <!-- How everyone voted (right swipes per spot) -->
    <div class="section-head">
        <h2>How you voted</h2>
        <span class="muted"><?= count($people) ?> voters</span>
    </div>
    <section class="card">
        <ul class="vote-list">
            <?php foreach ($votes as $v): ?>
                <?php
                $isWinner = $spot && (int) $v['spot_id'] === (int) $spot['spot_id'];
                $percent = count($people) > 0 ? round((int) $v['votes'] / count($people) * 100) : 0;
                ?>
                <li class="vote-row<?= $isWinner ? ' vote-row--win' : '' ?>">
                    <span class="vote-row__name"><?= e($v['name']) ?></span>
                    <strong><?= e($v['votes']) ?> <?= (int) $v['votes'] === 1 ? 'vote' : 'votes' ?></strong>
                    <span class="vote-row__bar" aria-hidden="true"><span style="width: <?= (int) $percent ?>%"></span></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- Who was in this session -->
<div class="section-head">
    <h2>Who swiped</h2>
    <span class="muted"><?= count($people) ?> people</span>
</div>
<ul class="list">
    <?php foreach ($people as $person): ?>
        <li class="member-row">
            <?php if ($person['avatar_path']): ?>
                <img class="avatar" src="<?= e(url($person['avatar_path'])) ?>" alt="">
            <?php else: ?>
                <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($person['full_name'])) ?></span>
            <?php endif; ?>
            <span class="member-row__text"><strong><?= e($person['full_name']) ?></strong></span>
        </li>
    <?php endforeach; ?>
</ul>

<?php
$extraJs = $spot ? ['assets/js/match-share.js'] : ['assets/js/wheel-wait.js'];
require __DIR__ . '/../includes/footer.php';
?>

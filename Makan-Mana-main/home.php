<?php
/*
 * home.php - dashboard after login (shared page, links into every module).
 * -----------------------------------------------------------------------
 * Sections (top to bottom):
 *   1. Greeting                 "Good evening, Siaw!"
 *   2. Quick actions            Create group, Join with code, Start session
 *   3. My active sessions       sessions in "lobby" / "swiping" that I take part in (Module C)
 *   4. Waiting for your review  decided sessions (real match or Spin the Wheel) I have not reviewed yet
 *   5. My groups                groups I am a member of (Module A)
 *   6. Recent reviews           newest visit reviews from everyone (Module C + B)
 *   7. Admin shortcuts          only for admins (Module B management)
 *
 * This page only READS data (SELECT). All create/update/delete happens on the module pages.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$me   = current_user();
$myId = current_user_id();

// ---------- 1. Greeting based on the time in Malaysia ----------
$now  = new DateTime('now', new DateTimeZone('Asia/Kuala_Lumpur'));
$hour = (int) $now->format('G');            // 0 - 23
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}
// Only the first name, e.g. "Admin Makan Mana" -> "Admin".
$firstName = explode(' ', trim($me['full_name']))[0];

// ---------- 5. My groups (needed first: "Start session" uses them) ----------
// m  = my membership row, m2 = every member row of the same group (to count members).
$stmt = db()->prepare(
    'SELECT g.group_id, g.group_name, g.invite_code, g.owner_id,
            COUNT(m2.user_id) AS member_count
     FROM group_members m
     JOIN friend_groups g  ON g.group_id = m.group_id
     JOIN group_members m2 ON m2.group_id = g.group_id
     WHERE m.user_id = ?
     GROUP BY g.group_id, g.group_name, g.invite_code, g.owner_id
     ORDER BY g.group_name'
);
$stmt->execute([$myId]);
$groups = $stmt->fetchAll();

// ---------- 3. My active sessions ----------
// me = my participant row, p = every participant (to count "3 of 4 ready").
$stmt = db()->prepare(
    "SELECT s.session_id, s.title, s.status, g.group_name,
            COUNT(p.user_id) AS total_count,
            SUM(CASE WHEN p.status = 'ready' THEN 1 ELSE 0 END) AS ready_count
     FROM session_participants me
     JOIN swipe_sessions s       ON s.session_id = me.session_id
     JOIN friend_groups g        ON g.group_id = s.group_id
     JOIN session_participants p ON p.session_id = s.session_id
     WHERE me.user_id = ?
       AND s.status IN ('lobby', 'swiping')
     GROUP BY s.session_id, s.title, s.status, g.group_name, s.created_at
     ORDER BY s.created_at DESC"
);
$stmt->execute([$myId]);
$activeSessions = $stmt->fetchAll();

// ---------- 4. Decided sessions I joined but have not reviewed yet ----------
// status 'matched' is set by the match engine OR by the Spin the Wheel.
// It was a REAL match only if every participant swiped right on the chosen spot
// (same rule as session/match.php), otherwise the wheel picked it.
// is_real_match = (right swipes on the spot) = (number of participants).
$stmt = db()->prepare(
    "SELECT s.session_id, s.title, f.spot_id, f.name AS spot_name,
            (SELECT COUNT(*) FROM swipes w
             WHERE w.session_id = s.session_id
               AND w.spot_id = s.matched_spot_id
               AND w.direction = 'right')
            =
            (SELECT COUNT(*) FROM session_participants p
             WHERE p.session_id = s.session_id) AS is_real_match
     FROM session_participants me
     JOIN swipe_sessions s ON s.session_id = me.session_id
     JOIN food_spots f     ON f.spot_id = s.matched_spot_id
     WHERE me.user_id = ?
       AND s.status = 'matched'
       AND NOT EXISTS (
           SELECT 1 FROM visit_reviews r
           WHERE r.user_id = me.user_id AND r.session_id = s.session_id
       )
     ORDER BY s.matched_at DESC
     LIMIT 3"
);
$stmt->execute([$myId]);
$toReview = $stmt->fetchAll();

// ---------- 6. Recent reviews (everyone, newest first) ----------
$stmt = db()->prepare(
    'SELECT r.review_id, r.user_id, r.rating, r.comment, r.visited_on,
            u.full_name, u.avatar_path,
            f.spot_id, f.name AS spot_name
     FROM visit_reviews r
     JOIN users u      ON u.user_id = r.user_id
     JOIN food_spots f ON f.spot_id = r.spot_id
     ORDER BY r.visited_on DESC, r.created_at DESC
     LIMIT 5'
);
$stmt->execute();
$recentReviews = $stmt->fetchAll();

// Link for "Start session": with one group go straight to the form,
// otherwise the user picks a group from the list that opens below the button.
$startSessionUrl = count($groups) === 1
    ? 'session/create.php?group_id=' . (int) $groups[0]['group_id']
    : null;

// ---------- Page ----------
$pageTitle   = $greeting . ', ' . $firstName . '!';
$eyebrow     = 'Makan Mana?';
$showHeading = false;                       // we print our own greeting heading below
$extraCss    = ['assets/css/home.css'];
// Live banner when someone starts a session (assets/js/live-sessions.js).
$extraJs = array_merge($extraJs ?? [], ['assets/js/live-sessions.js']);
require __DIR__ . '/includes/header.php';
?>
<div id="live-sessions" data-url="<?= e(url('session/api/live.php')) ?>"></div>
<?php
?>

<!-- 1. Greeting -->
<section class="home-hero">
    <p class="home-hero__hello"><?= e($greeting) ?>,</p>
    <h1 class="page-title home-hero__name"><?= e($firstName) ?>! &#128075;</h1>
    <p class="lead">Where are we eating today?</p>
</section>

<!-- 2. Quick actions -->
<section aria-labelledby="quick-title">
    <h2 id="quick-title" class="visually-hidden">Quick actions</h2>
    <div class="quick-actions">
        <a class="quick-action" href="<?= e(url('group/create.php')) ?>">
            <span class="quick-action__icon" aria-hidden="true">&#10133;</span>
            <span>Create group</span>
        </a>

        <?php if ($startSessionUrl !== null): ?>
            <a class="quick-action quick-action--accent" href="<?= e(url($startSessionUrl)) ?>">
                <span class="quick-action__icon" aria-hidden="true">&#128293;</span>
                <span>Start session</span>
            </a>
        <?php else: ?>
            <!-- <details> opens a list of groups without any JavaScript -->
            <details class="quick-action quick-action--accent quick-action--menu">
                <summary>
                    <span class="quick-action__icon" aria-hidden="true">&#128293;</span>
                    <span>Start session</span>
                </summary>
                <div class="quick-menu">
                    <?php if (!$groups): ?>
                        <p class="muted">Join or create a group first.</p>
                    <?php else: ?>
                        <p class="muted">Pick a group:</p>
                        <?php foreach ($groups as $g): ?>
                            <a href="<?= e(url('session/create.php?group_id=' . (int) $g['group_id'])) ?>"><?= e($g['group_name']) ?></a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </details>
        <?php endif; ?>
    </div>

    <!-- Join with code: a GET form, group/join.php checks the code (server-side validation there) -->
    <form class="card card--peach join-card" method="get" action="<?= e(url('group/join.php')) ?>">
        <label for="join-code" class="join-card__label">Got an invite code?</label>
        <div class="join-card__row">
            <input class="input join-card__input" id="join-code" name="code"
                   maxlength="6" pattern="[A-Za-z0-9]{6}" placeholder="CNM225"
                   autocomplete="off" autocapitalize="characters"
                   title="6 letters or numbers" required>
            <button type="submit" class="btn btn--accent">Join</button>
        </div>
    </form>
</section>

<!-- 3. My active sessions -->
<section>
    <div class="section-head">
        <h2>Active sessions</h2>
        <a class="muted" href="<?= e(url('session/index.php')) ?>">See all</a>
    </div>

    <?php if (!$activeSessions): ?>
        <p class="muted empty-note">No session running. Start one with your group!</p>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($activeSessions as $s): ?>
                <?php
                // Lobby -> lobby page (ready status); swiping -> straight to the swipe deck.
                $isLobby = $s['status'] === 'lobby';
                $link = ($isLobby ? 'session/lobby.php?id=' : 'session/swipe.php?id=') . (int) $s['session_id'];
                ?>
                <li>
                    <a class="card session-card" href="<?= e(url($link)) ?>">
                        <span class="member-row__text">
                            <strong><?= e($s['title']) ?></strong>
                            <span class="muted"><?= e($s['group_name']) ?></span>
                        </span>
                        <?php if ($isLobby): ?>
                            <span class="pill pill--choosing"><?= (int) $s['ready_count'] ?> of <?= (int) $s['total_count'] ?> ready</span>
                        <?php else: ?>
                            <span class="pill pill--ready">Swiping</span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- 4. Waiting for your review (only shown if there is something to review) -->
<?php if ($toReview): ?>
    <section>
        <h2>How was it? Rate it</h2>
        <ul class="list">
            <?php foreach ($toReview as $t): ?>
                <?php $isRealMatch = (bool) $t['is_real_match']; // PDO gives true/false for a boolean column ?>
                <li>
                    <a class="list-row" href="<?= e(url('review/create.php?spot_id=' . (int) $t['spot_id'] . '&session_id=' . (int) $t['session_id'])) ?>">
                        <!-- star = everyone swiped right, wheel = Spin the Wheel decided -->
                        <span class="avatar avatar--initials" aria-hidden="true"><?= $isRealMatch ? '&#11088;' : '&#127905;' ?></span>
                        <span class="member-row__text">
                            <?php if ($isRealMatch): ?>
                                <strong>It was a match! <?= e($t['spot_name']) ?></strong>
                            <?php else: ?>
                                <strong>The wheel picked <?= e($t['spot_name']) ?> &ndash; rate it</strong>
                            <?php endif; ?>
                            <span class="muted"><?= e($t['title']) ?></span>
                        </span>
                        <span class="pill pill--choosing">Rate it</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- 5. My groups -->
<section>
    <div class="section-head">
        <h2>Your groups</h2>
        <a class="muted" href="<?= e(url('group/index.php')) ?>">See all</a>
    </div>

    <?php if (!$groups): ?>
        <div class="card card--peach">
            <p>You are not in any group yet.</p>
            <a class="btn btn--primary" href="<?= e(url('group/create.php')) ?>">Create a group</a>
        </div>
    <?php else: ?>
        <ul class="list">
            <?php foreach (array_slice($groups, 0, 5) as $g): ?>
                <li>
                    <a class="list-row" href="<?= e(url('group/view.php?id=' . (int) $g['group_id'])) ?>">
                        <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($g['group_name'])) ?></span>
                        <span class="member-row__text">
                            <strong><?= e($g['group_name']) ?></strong>
                            <span class="muted">
                                <?= (int) $g['member_count'] ?> members
                                <?= (int) $g['owner_id'] === $myId ? '&middot; you own it' : '' ?>
                            </span>
                        </span>
                        <span class="list-row__chevron" aria-hidden="true">&#8250;</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- 6. Recent reviews -->
<section>
    <div class="section-head">
        <h2>Recent reviews</h2>
        <a class="muted" href="<?= e(url('review/index.php')) ?>">See all</a>
    </div>

    <?php if (!$recentReviews): ?>
        <p class="muted empty-note">No reviews yet.</p>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($recentReviews as $r): ?>
                <li class="card review-card">
                    <div class="member-row">
                        <?php if ($r['avatar_path']): ?>
                            <img class="avatar avatar--small" src="<?= e(url($r['avatar_path'])) ?>" alt="">
                        <?php else: ?>
                            <span class="avatar avatar--initials avatar--small" aria-hidden="true"><?= e(initials($r['full_name'])) ?></span>
                        <?php endif; ?>
                        <span class="member-row__text">
                            <a class="review-card__spot" href="<?= e(url('foodspot/view.php?id=' . (int) $r['spot_id'])) ?>"><?= e($r['spot_name']) ?></a>
                            <span class="muted">
                                <?= (int) $r['user_id'] === $myId ? 'You' : e($r['full_name']) ?>
                                &middot; <?= e(date('j M', strtotime($r['visited_on']))) ?>
                            </span>
                        </span>
                        <!-- Stars: filled for the rating, empty for the rest (out of 5) -->
                        <span class="stars" aria-label="<?= (int) $r['rating'] ?> out of 5 stars">
                            <?= str_repeat('&#9733;', (int) $r['rating']) ?><span class="stars__empty"><?= str_repeat('&#9733;', 5 - (int) $r['rating']) ?></span>
                        </span>
                    </div>
                    <?php if ($r['comment'] !== null && $r['comment'] !== ''): ?>
                        <p class="review-card__comment"><?= e($r['comment']) ?></p>
                    <?php endif; ?>
                    <?php if ((int) $r['user_id'] === $myId): ?>
                        <a class="review-card__edit" href="<?= e(url('review/edit.php?id=' . (int) $r['review_id'])) ?>">Edit my review</a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- 7. Admin shortcuts (role check) -->
<?php if (is_admin()): ?>
    <section>
        <h2>Admin</h2>
        <div class="grid-2">
            <a class="card tile" href="<?= e(url('foodspot/index.php')) ?>">&#127836; Manage food spots</a>
            <a class="card tile" href="<?= e(url('dish/index.php')) ?>">&#127858; Manage dishes</a>
            <a class="card tile" href="<?= e(url('foodspot/create.php')) ?>">&#10133; Add food spot</a>
            <a class="card tile" href="<?= e(url('foodspot/map.php')) ?>">&#128506; Spot map</a>
            <a class="card tile" href="<?= e(url('admin/stats.php')) ?>">&#128202; App statistics</a>
        </div>
    </section>
<?php endif; ?>

<p class="muted text-center home-footnote">
    <a href="<?= e(url('foodspot/map.php')) ?>">Food spot map</a>
    &middot;
    <a href="<?= e(url('demo/lobby.php')) ?>">Design demo</a>
</p>

<?php require __DIR__ . '/includes/footer.php'; ?>

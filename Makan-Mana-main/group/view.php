<?php
/*
 * group/view.php?id=3 - Module A2 (Jasper): one group  (CRUD: Read - detail)
 * -------------------------------------------------------------------------
 * Figma "group lobby" style page:
 *   - group name + invite code card with a copy button
 *   - "Invite" (QR / link page) and "Start session" (Module C) buttons
 *   - member list with each member's dietary needs (Module A1 data)
 *   - the group's swipe sessions (Module C data), newest first
 *   - owner: Edit group; member: Leave group
 *
 * Only members of the group may open this page.
 * Tables: friend_groups, group_members, users, user_dietary, dietary_options,
 *         swipe_sessions, food_spots
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$myId = current_user_id();

// ---- 1. Validate the id from the URL (must be a whole number >= 1) ----
$groupId = filter_var(get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId === false) {
    flash('error', 'Group not found.');
    redirect('group/index.php');
}

// ---- 2. Load the group - the JOIN only finds it if I am a member ----
$stmt = db()->prepare(
    'SELECT g.group_id, g.group_name, g.invite_code, g.owner_id, g.created_at
     FROM friend_groups g
     JOIN group_members m ON m.group_id = g.group_id AND m.user_id = ?
     WHERE g.group_id = ?'
);
$stmt->execute([$myId, $groupId]);
$group = $stmt->fetch();
if (!$group) {
    flash('error', 'Group not found, or you are not a member of it.');
    redirect('group/index.php');
}
$isOwner = (int) $group['owner_id'] === $myId;

// ---- 3. Members + their dietary needs as one text, e.g. "Halal, Nut allergy" ----
// LEFT JOIN so members with no dietary needs still appear (needs = NULL).
$stmt = db()->prepare(
    "SELECT u.user_id, u.full_name, u.avatar_path,
            STRING_AGG(d.label, ', ' ORDER BY d.sort_order) AS needs
     FROM group_members m
     JOIN users u                ON u.user_id = m.user_id
     LEFT JOIN user_dietary ud   ON ud.user_id = u.user_id
     LEFT JOIN dietary_options d ON d.dietary_id = ud.dietary_id
     WHERE m.group_id = ?
     GROUP BY u.user_id, u.full_name, u.avatar_path, m.joined_at
     ORDER BY (u.user_id = ?) DESC, m.joined_at"   // owner first, then by join date
);
$stmt->execute([$groupId, $group['owner_id']]);
$members = $stmt->fetchAll();

// ---- 4. This group's swipe sessions (Module C), newest first ----
$stmt = db()->prepare(
    'SELECT s.session_id, s.title, s.status, s.created_at, f.name AS matched_spot
     FROM swipe_sessions s
     LEFT JOIN food_spots f ON f.spot_id = s.matched_spot_id
     WHERE s.group_id = ?
     ORDER BY s.created_at DESC
     LIMIT 20'
);
$stmt->execute([$groupId]);
$sessions = $stmt->fetchAll();

// How each session status is shown: [pill text, pill CSS class]
$statusLabels = [
    'lobby'     => ['In lobby',  'pill--choosing'],
    'swiping'   => ['Swiping',   'pill--choosing'],
    'matched'   => ['Matched',   'pill--ready'],
    'no_match'  => ['No match',  'pill--neutral'],
    'cancelled' => ['Cancelled', 'pill--neutral'],
];

$pageTitle = $group['group_name'];
$eyebrow = 'Your group';
$backUrl = 'group/index.php';
$extraCss = ['assets/css/group.css'];
// Live banner when someone starts a session (assets/js/live-sessions.js).
$extraJs = array_merge($extraJs ?? [], ['assets/js/live-sessions.js']);
require __DIR__ . '/../includes/header.php';
?>
<div id="live-sessions" data-url="<?= e(url('session/api/live.php?group_id=' . (int) $groupId . '')) ?>"></div>
<?php
?>

<!-- Invite code card (the copy button is handled by assets/js/app.js via data-copy) -->
<section class="card card--peach invite-card">
    <div>
        <p class="invite-card__label">Invite code</p>
        <p class="invite-card__code"><?= e($group['invite_code']) ?></p>
    </div>
    <button type="button" class="icon-button" data-copy="<?= e($group['invite_code']) ?>" aria-label="Copy invite code">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>
        </svg>
    </button>
</section>

<div class="button-row">
    <a class="btn btn--secondary" href="<?= e(url('group/invite.php?id=' . $groupId)) ?>">Invite</a>
    <a class="btn btn--primary" href="<?= e(url('session/create.php?group_id=' . $groupId)) ?>">Start session</a>
</div>

<!-- Members -->
<div class="section-head">
    <h2>The gang</h2>
    <span class="muted"><?= count($members) ?> <?= count($members) === 1 ? 'member' : 'members' ?></span>
</div>

<ul class="list">
    <?php foreach ($members as $m): ?>
        <?php
        $isMe = (int) $m['user_id'] === $myId;
        $needs = $m['needs'] ?: 'No dietary needs';
        ?>
        <li class="member-row">
            <?php if ($m['avatar_path']): ?>
                <img class="avatar" src="<?= e(url($m['avatar_path'])) ?>" alt="">
            <?php else: ?>
                <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($m['full_name'])) ?></span>
            <?php endif; ?>
            <span class="member-row__text">
                <strong><?= e($m['full_name']) ?><?= $isMe ? ' (You)' : '' ?></strong>
                <span class="muted"><?= e($needs) ?></span>
            </span>
            <?php if ((int) $m['user_id'] === (int) $group['owner_id']): ?>
                <span class="pill pill--choosing">Owner</span>
            <?php elseif ($isMe): ?>
                <a class="muted group-small-link" href="<?= e(url('profile/edit.php')) ?>">Edit needs</a>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<!-- Sessions (Module C) -->
<div class="section-head">
    <h2>Sessions</h2>
</div>

<?php if (!$sessions): ?>
    <p class="muted">No swipe sessions yet. Tap <strong>Start session</strong> to decide where to eat!</p>
<?php else: ?>
    <ul class="list">
        <?php foreach ($sessions as $s): ?>
            <?php [$label, $pillClass] = $statusLabels[$s['status']] ?? [$s['status'], 'pill--neutral']; ?>
            <li>
                <a class="list-row" href="<?= e(url('session/lobby.php?id=' . $s['session_id'])) ?>">
                    <span class="member-row__text">
                        <strong><?= e($s['title']) ?></strong>
                        <span class="muted">
                            <?= e(date('j M Y, g:i a', strtotime($s['created_at']))) ?>
                            <?php if ($s['matched_spot']): ?>
                                &middot; <?= e($s['matched_spot']) ?>
                            <?php endif; ?>
                        </span>
                    </span>
                    <span class="pill <?= e($pillClass) ?>"><?= e($label) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- Owner / member actions -->
<div class="group-actions">
    <?php if ($isOwner): ?>
        <a class="btn btn--secondary btn--block" href="<?= e(url('group/edit.php?id=' . $groupId)) ?>">Edit group</a>
    <?php else: ?>
        <form method="post" action="<?= e(url('group/leave.php')) ?>"
              onsubmit="return confirm('Leave this group?');">
            <?= csrf_field() ?>
            <input type="hidden" name="group_id" value="<?= (int) $groupId ?>">
            <button type="submit" class="btn btn--danger btn--block">Leave group</button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

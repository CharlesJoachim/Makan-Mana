<?php
/*
 * group/index.php - Module A2 (Jasper): "My groups"  (CRUD: Read - list)
 * ---------------------------------------------------------------------
 * Shows every friend group the logged-in user belongs to as a card with
 * the group name, member avatars and the member count.
 * Buttons: create a new group / join a group with an invite code.
 *
 * Tables: friend_groups, group_members, users
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

// Old links (e.g. from the dashboard) may use group/index.php?id=3 - send them to the group page.
if (get('id') !== '') {
    redirect('group/view.php?id=' . (int) get('id'));
}

$myId = current_user_id();

// 1) The groups I am a member of, with the number of members in each.
$stmt = db()->prepare(
    'SELECT g.group_id, g.group_name, g.invite_code, g.owner_id,
            COUNT(all_m.user_id) AS member_count
     FROM group_members my_m
     JOIN friend_groups g      ON g.group_id = my_m.group_id
     JOIN group_members all_m  ON all_m.group_id = g.group_id
     WHERE my_m.user_id = ?
     GROUP BY g.group_id, g.group_name, g.invite_code, g.owner_id
     ORDER BY g.group_name'
);
$stmt->execute([$myId]);
$groups = $stmt->fetchAll();

// 2) The members of those groups (for the little avatar row on each card).
//    One query for all groups, then sort them into $membersByGroup[group_id].
$stmt = db()->prepare(
    'SELECT m.group_id, u.full_name, u.avatar_path
     FROM group_members m
     JOIN users u ON u.user_id = m.user_id
     WHERE m.group_id IN (SELECT group_id FROM group_members WHERE user_id = ?)
     ORDER BY m.joined_at'
);
$stmt->execute([$myId]);
$membersByGroup = [];
foreach ($stmt->fetchAll() as $row) {
    $membersByGroup[$row['group_id']][] = $row;
}

$maxAvatars = 4; // show at most 4 faces, then "+N"

$pageTitle = 'My groups';
$eyebrow = 'Friend groups';
$backUrl = 'home.php';
$extraCss = ['assets/css/group.css'];
require __DIR__ . '/../includes/header.php';
?>

<div class="button-row">
    <a class="btn btn--secondary" href="<?= e(url('group/join.php')) ?>">Join</a>
    <a class="btn btn--primary" href="<?= e(url('group/create.php')) ?>">+ New group</a>
</div>

<?php if (!$groups): ?>
    <!-- Empty state -->
    <div class="card card--peach group-empty">
        <p><strong>You are not in any group yet.</strong></p>
        <p class="muted">Create a group and share the invite code, or join your friends with their code.</p>
    </div>
<?php else: ?>
    <ul class="list group-list">
        <?php foreach ($groups as $g): ?>
            <?php
            $members = $membersByGroup[$g['group_id']] ?? [];
            $extra = count($members) - $maxAvatars; // how many faces are hidden
            ?>
            <li>
                <a class="card group-card" href="<?= e(url('group/view.php?id=' . $g['group_id'])) ?>">
                    <div class="group-card__head">
                        <h3 class="group-card__name"><?= e($g['group_name']) ?></h3>
                        <?php if ((int) $g['owner_id'] === $myId): ?>
                            <span class="pill pill--choosing group-badge">Owner</span>
                        <?php endif; ?>
                    </div>

                    <div class="group-card__foot">
                        <!-- Overlapping member avatars (photo or initials) -->
                        <span class="avatar-stack" aria-hidden="true">
                            <?php foreach (array_slice($members, 0, $maxAvatars) as $m): ?>
                                <?php if ($m['avatar_path']): ?>
                                    <img class="avatar avatar--sm" src="<?= e(url($m['avatar_path'])) ?>" alt="">
                                <?php else: ?>
                                    <span class="avatar avatar--sm avatar--initials"><?= e(initials($m['full_name'])) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if ($extra > 0): ?>
                                <span class="avatar avatar--sm avatar--more">+<?= $extra ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="muted">
                            <?= (int) $g['member_count'] ?> <?= (int) $g['member_count'] === 1 ? 'member' : 'members' ?>
                            &middot; <?= e($g['invite_code']) ?>
                        </span>
                    </div>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

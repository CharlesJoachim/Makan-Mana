<?php
/*
 * demo/lobby.php - STATIC design demo of the Figma "group lobby" screen.
 * ---------------------------------------------------------------------
 * No database here: the data is a PHP array so module workers can copy
 * the HTML pattern and swap the array for a real query, e.g.
 *
 *   SELECT u.full_name, u.avatar_path, p.status
 *   FROM session_participants p JOIN users u ON u.user_id = p.user_id
 *   WHERE p.session_id = ?
 *
 * Classes used: card card--peach invite-card, member-row, avatar,
 * pill--ready / pill--choosing, chip-group + chip, button-row, btn--primary / btn--secondary
 */
require_once __DIR__ . '/../includes/bootstrap.php';

// ---- Pretend data (matches the Figma frame) ----
$group = ['name' => 'Weekend Lunch Gang', 'invite_code' => 'CNM225'];

$members = [
    ['name' => 'Siaw',       'is_me' => true,  'status' => 'choosing', 'needs' => []],
    ['name' => 'Unc Jasper', 'is_me' => false, 'status' => 'ready',    'needs' => []],
    ['name' => 'Charles',    'is_me' => false, 'status' => 'ready',    'needs' => []],
    ['name' => 'Miguel',     'is_me' => false, 'status' => 'ready',    'needs' => ['No beef']],
];

$dietaryOptions = [
    1 => 'Halal', 2 => 'Vegetarian', 3 => 'Vegan', 4 => 'No beef',
    5 => 'No pork', 6 => 'Nut allergy', 7 => 'Seafood allergy',
];
$myNeeds = [2]; // Vegetarian is pre-selected, like the design

$readyCount = count(array_filter($members, fn($m) => $m['status'] === 'ready'));

// ---- Page ----
$pageTitle = $group['name'];
$eyebrow = 'Your group';
$backUrl = 'home.php';
$extraJs = ['assets/js/lobby-demo.js'];
require __DIR__ . '/../includes/header.php';
?>

<!-- Invite code card -->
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

<!-- Members + ready status -->
<div class="section-head">
    <h2>The gang</h2>
    <span class="muted" id="ready-count"><?= $readyCount ?> of <?= count($members) ?> ready</span>
</div>

<ul class="list">
    <?php foreach ($members as $m): ?>
        <li class="member-row"<?= $m['is_me'] ? ' id="my-row"' : '' ?>>
            <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($m['name'])) ?></span>
            <span class="member-row__text">
                <strong><?= e($m['name']) ?></strong>
                <span class="muted">
                    <?= $m['is_me'] ? 'You' : e($m['needs'] ? implode(', ', $m['needs']) : 'No dietary needs') ?>
                </span>
            </span>
            <?php if ($m['status'] === 'ready'): ?>
                <span class="pill pill--ready">Ready</span>
            <?php else: ?>
                <span class="pill pill--choosing">Choosing&hellip;</span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<!-- My dietary needs (a real page would POST this form) -->
<form method="post" action="#" id="lobby-form">
    <?= csrf_field() ?>
    <h2>Your dietary needs</h2>
    <div class="chip-group">
        <?php foreach ($dietaryOptions as $id => $label): ?>
            <label class="chip">
                <input type="checkbox" name="dietary[]" value="<?= $id ?>" <?= in_array($id, $myNeeds, true) ? 'checked' : '' ?>>
                <span><?= e($label) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <p class="muted">Your choices are shared with the group.</p>

    <div class="button-row">
        <button type="button" class="btn btn--primary" id="ready-button">I'm ready</button>
        <button type="button" class="btn btn--secondary">Continue</button>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

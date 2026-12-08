<?php
/*
 * session/create.php?group_id=  - Module C1 (Siaw): CREATE a swipe session.
 * -------------------------------------------------------------------------
 * A group member picks a title and the deck filters. We then insert:
 *   1. one row in swipe_sessions (status = 'lobby')
 *   2. one row in session_participants for EVERY member of the group
 * and send everybody to the lobby (session/lobby.php?id=).
 *
 * Only members of the group may start a session for it.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$me = current_user_id();

// ---- Lists for the form ----
// Groups I am a member of (the group drop-down).
$stmt = db()->prepare(
    'SELECT g.group_id, g.group_name
     FROM friend_groups g
     JOIN group_members gm ON gm.group_id = g.group_id
     WHERE gm.user_id = ?
     ORDER BY g.group_name'
);
$stmt->execute([$me]);
$myGroups = $stmt->fetchAll();
$myGroupIds = array_map('intval', array_column($myGroups, 'group_id'));

// All cuisines (the cuisine chips).
$cuisines = db()->query('SELECT cuisine_id, name FROM cuisines ORDER BY name')->fetchAll();
$cuisineIds = array_map('strval', array_column($cuisines, 'cuisine_id'));

// Price options: value => label shown on the chip ('' = any price).
$priceOptions = ['' => 'Any', '1' => '$', '2' => '$$', '3' => '$$$'];

// ---- Default values (GET) ----
$form = [
    'group_id'   => get('group_id'),
    'title'      => '',
    'max_price'  => '',
    'cuisine_id' => '',
    'halal_only' => false,
    'open_now'   => false,
];

$errors = [];
if (is_post()) {
    verify_csrf();

    // Read the submitted values.
    $form = [
        'group_id'   => post('group_id'),
        'title'      => post('title'),
        'max_price'  => post('max_price'),
        'cuisine_id' => post('cuisine_id'),
        'halal_only' => post('halal_only') === '1',
        'open_now'   => post('open_now') === '1',
    ];

    // ---- Validation (server side) ----
    validate_required($errors, 'group_id', $form['group_id'], 'Group');
    validate_int_range($errors, 'group_id', $form['group_id'], 'Group', 1, PHP_INT_MAX);
    if (!isset($errors['group_id']) && !in_array((int) $form['group_id'], $myGroupIds, true)) {
        $errors['group_id'] = 'You can only start a session for a group you are in.';
    }
    validate_required($errors, 'title', $form['title'], 'Title');
    validate_length($errors, 'title', $form['title'], 'Title', 3, 60);
    validate_in($errors, 'max_price', $form['max_price'], 'price', ['1', '2', '3']);
    validate_in($errors, 'cuisine_id', $form['cuisine_id'], 'cuisine', $cuisineIds);

    if (!$errors) {
        $pdo = db();
        // A transaction: either BOTH inserts are saved, or neither is.
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO swipe_sessions
                    (group_id, created_by, title, status, filter_max_price, filter_cuisine_id, filter_halal_only, filter_open_now)
                 VALUES (?, ?, ?, \'lobby\', ?, ?, ?, ?)
                 RETURNING session_id'
            );
            $stmt->execute([
                (int) $form['group_id'],
                $me,
                $form['title'],
                $form['max_price'] === '' ? null : (int) $form['max_price'],    // NULL = no price filter
                $form['cuisine_id'] === '' ? null : (int) $form['cuisine_id'],  // NULL = any cuisine
                $form['halal_only'] ? 'true' : 'false',
                $form['open_now'] ? 'true' : 'false',
            ]);
            $sessionId = (int) $stmt->fetchColumn();

            // Every group member joins the session (status 'choosing' by default).
            $stmt = $pdo->prepare(
                'INSERT INTO session_participants (session_id, user_id)
                 SELECT ?, user_id FROM group_members WHERE group_id = ?'
            );
            $stmt->execute([$sessionId, (int) $form['group_id']]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e; // shown by the error page in bootstrap.php
        }

        flash('success', 'Session created! Tell your gang to get ready.');
        redirect('session/lobby.php?id=' . $sessionId);
    }
}

// ---- Page ----
$pageTitle = 'New swipe session';
$eyebrow = 'Swipe session';
$backUrl = 'session/index.php';
$extraCss = ['assets/css/session.css'];
require __DIR__ . '/../includes/header.php';
?>

<?php if (!$myGroups): ?>
    <!-- Cannot start a session without a group -->
    <div class="card card--peach">
        <p><strong>You are not in any group yet.</strong></p>
        <p class="muted">Create a group or join one with an invite code first.</p>
        <div class="button-row">
            <a class="btn btn--secondary" href="<?= e(url('group/join.php')) ?>">Join</a>
            <a class="btn btn--primary" href="<?= e(url('group/create.php')) ?>">Create group</a>
        </div>
    </div>
<?php else: ?>
    <form method="post" class="stack" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="group_id">Group</label>
            <select class="input" id="group_id" name="group_id" required>
                <option value="">Choose a group</option>
                <?php foreach ($myGroups as $g): ?>
                    <option value="<?= (int) $g['group_id'] ?>" <?= (string) $g['group_id'] === $form['group_id'] ? 'selected' : '' ?>>
                        <?= e($g['group_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'group_id') ?>
        </div>

        <div class="field">
            <label for="title">Title</label>
            <input class="input" id="title" name="title" maxlength="60" required
                   placeholder="e.g. Saturday lunch" value="<?= e($form['title']) ?>">
            <?= field_error($errors, 'title') ?>
        </div>

        <!-- Budget: radio chips (only one can be picked) -->
        <fieldset class="field filter-set">
            <legend>Budget (max per person)</legend>
            <div class="chip-group">
                <?php foreach ($priceOptions as $value => $label): ?>
                    <label class="chip">
                        <input type="radio" name="max_price" value="<?= e($value) ?>" <?= (string) $value === $form['max_price'] ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="muted filter-hint">$ under RM10 &middot; $$ RM10-25 &middot; $$$ above RM25</p>
            <?= field_error($errors, 'max_price') ?>
        </fieldset>

        <!-- Cuisine: radio chips ('' = any) -->
        <fieldset class="field filter-set">
            <legend>Cuisine</legend>
            <div class="chip-group">
                <label class="chip">
                    <input type="radio" name="cuisine_id" value="" <?= $form['cuisine_id'] === '' ? 'checked' : '' ?>>
                    <span>Any</span>
                </label>
                <?php foreach ($cuisines as $c): ?>
                    <label class="chip">
                        <input type="radio" name="cuisine_id" value="<?= (int) $c['cuisine_id'] ?>" <?= (string) $c['cuisine_id'] === $form['cuisine_id'] ? 'checked' : '' ?>>
                        <span><?= e($c['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?= field_error($errors, 'cuisine_id') ?>
        </fieldset>

        <!-- Yes/no filters: checkbox chips -->
        <fieldset class="field filter-set">
            <legend>Extra filters</legend>
            <div class="chip-group">
                <label class="chip">
                    <input type="checkbox" name="halal_only" value="1" <?= $form['halal_only'] ? 'checked' : '' ?>>
                    <span>Halal only</span>
                </label>
                <label class="chip">
                    <input type="checkbox" name="open_now" value="1" <?= $form['open_now'] ? 'checked' : '' ?>>
                    <span>Open now</span>
                </label>
            </div>
            <p class="muted filter-hint">Everyone's dietary needs are also applied to the deck automatically.</p>
        </fieldset>

        <button type="submit" class="btn btn--accent btn--block">Create session</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

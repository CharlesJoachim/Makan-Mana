<?php
/*
 * session/edit.php?id=  - Module C1 (Siaw): UPDATE a session's title + filters.
 * ----------------------------------------------------------------------------
 * Rules:
 *   - only the person who created the session (or the group owner) may edit it
 *   - only while it is still in the lobby (nobody has started swiping yet)
 * The group cannot be changed (the participants were copied from it).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$me = current_user_id();

// ---- Load the session (id must be a positive whole number) ----
$id = filter_var(get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    flash('error', 'That session does not exist.');
    redirect('session/index.php');
}

$stmt = db()->prepare(
    'SELECT s.*, g.group_name, g.owner_id
     FROM swipe_sessions s
     JOIN friend_groups g ON g.group_id = s.group_id
     WHERE s.session_id = ?'
);
$stmt->execute([$id]);
$session = $stmt->fetch();

// ---- Permission checks ----
$canManage = $session && ((int) $session['created_by'] === $me || (int) $session['owner_id'] === $me);
if (!$canManage) {
    flash('error', 'Only the person who created this session can edit it.');
    redirect('session/index.php');
}
if ($session['status'] !== 'lobby') {
    flash('error', 'This session has already started, so its filters can no longer be changed.');
    redirect('session/lobby.php?id=' . $id);
}

// ---- Lists for the form ----
$cuisines = db()->query('SELECT cuisine_id, name FROM cuisines ORDER BY name')->fetchAll();
$cuisineIds = array_map('strval', array_column($cuisines, 'cuisine_id'));
$priceOptions = ['' => 'Any', '1' => '$', '2' => '$$', '3' => '$$$'];

// Start with the values saved in the database.
$form = [
    'title'      => $session['title'],
    'max_price'  => (string) $session['filter_max_price'],   // NULL becomes '' (= any)
    'cuisine_id' => (string) $session['filter_cuisine_id'],
    'halal_only' => (bool) $session['filter_halal_only'],
    'open_now'   => (bool) $session['filter_open_now'],
];

$errors = [];
if (is_post()) {
    verify_csrf();

    $form = [
        'title'      => post('title'),
        'max_price'  => post('max_price'),
        'cuisine_id' => post('cuisine_id'),
        'halal_only' => post('halal_only') === '1',
        'open_now'   => post('open_now') === '1',
    ];

    validate_required($errors, 'title', $form['title'], 'Title');
    validate_length($errors, 'title', $form['title'], 'Title', 3, 60);
    validate_in($errors, 'max_price', $form['max_price'], 'price', ['1', '2', '3']);
    validate_in($errors, 'cuisine_id', $form['cuisine_id'], 'cuisine', $cuisineIds);

    if (!$errors) {
        // "AND status = 'lobby'" makes sure nobody started swiping in the meantime.
        $stmt = db()->prepare(
            'UPDATE swipe_sessions
             SET title = ?, filter_max_price = ?, filter_cuisine_id = ?, filter_halal_only = ?, filter_open_now = ?
             WHERE session_id = ? AND status = \'lobby\''
        );
        $stmt->execute([
            $form['title'],
            $form['max_price'] === '' ? null : (int) $form['max_price'],
            $form['cuisine_id'] === '' ? null : (int) $form['cuisine_id'],
            $form['halal_only'] ? 'true' : 'false',
            $form['open_now'] ? 'true' : 'false',
            $id,
        ]);

        if ($stmt->rowCount() === 1) {
            flash('success', 'Session updated.');
        } else {
            flash('error', 'This session has already started, so it was not changed.');
        }
        redirect('session/lobby.php?id=' . $id);
    }
}

// ---- Page ----
$pageTitle = 'Edit session';
$eyebrow = $session['group_name'];
$backUrl = 'session/lobby.php?id=' . $id;
$extraCss = ['assets/css/session.css'];
require __DIR__ . '/../includes/header.php';
?>

<form method="post" class="stack" novalidate>
    <?= csrf_field() ?>

    <div class="field">
        <label for="title">Title</label>
        <input class="input" id="title" name="title" maxlength="60" required value="<?= e($form['title']) ?>">
        <?= field_error($errors, 'title') ?>
    </div>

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
    </fieldset>

    <button type="submit" class="btn btn--accent btn--block">Save changes</button>
</form>

<!-- DELETE (soft): cancel the session. Separate form, POST + CSRF. -->
<form method="post" action="<?= e(url('session/cancel.php')) ?>" class="danger-zone"
      onsubmit="return confirm('Cancel this session for the whole group?');">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <button type="submit" class="btn btn--danger btn--block">Cancel session</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

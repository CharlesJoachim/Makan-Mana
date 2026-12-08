<?php
/*
 * foodspot/edit.php?id=  -  Module B1 Food Spot: UPDATE (admin only)
 * ------------------------------------------------------------------
 * GET : show the form filled with the spot's current values.
 * POST: validate, replace/remove the photo if asked, then update
 *       food_spots and re-save its dietary tags + opening hours.
 * Also used to RESTORE a hidden spot (tick "Active" again).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_form.php';
require_admin();

// ---- 1. Which spot? The id must be a positive whole number. ----
$spotId = filter_var(get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($spotId === false) {
    flash('error', 'Invalid food spot.');
    redirect('foodspot/index.php');
}

$stmt = db()->prepare('SELECT * FROM food_spots WHERE spot_id = ?');
$stmt->execute([$spotId]);
$spot = $stmt->fetch();
if (!$spot) {
    flash('error', 'That food spot does not exist.');
    redirect('foodspot/index.php');
}

$cuisines = foodspot_cuisines();
$dietaryTags = foodspot_dietary_tags();
$errors = [];

if (is_post()) {
    verify_csrf();
    $form = foodspot_form_from_post();
    foodspot_validate($form, $errors, $cuisines, $dietaryTags, $spotId);

    // Photo: keep the old one, replace it with a new upload, or remove it.
    $oldPhoto = $spot['photo_path'];
    $newPhoto = null;
    if (!$errors) {
        $newPhoto = save_uploaded_image('photo', 'spots', $errors);
    }
    $photoPath = $oldPhoto;
    if ($newPhoto !== null) {
        $photoPath = $newPhoto;
    } elseif (isset($_POST['remove_photo'])) {
        $photoPath = null;
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'UPDATE food_spots
                 SET name = ?, cuisine_id = ?, price_range = ?, halal_status = ?, address = ?,
                     latitude = ?, longitude = ?, photo_path = ?, description = ?, is_active = ?
                 WHERE spot_id = ?'
            );
            $stmt->execute([
                $form['name'],
                (int) $form['cuisine_id'],
                (int) $form['price_range'],
                $form['halal_status'],
                $form['address'],
                $form['latitude'],
                $form['longitude'],
                $photoPath,
                $form['description'] !== '' ? $form['description'] : null,
                $form['is_active'] ? 'true' : 'false',   // PostgreSQL BOOLEAN
                $spotId,
            ]);
            foodspot_save_children($spotId, $form);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            delete_uploaded_image($newPhoto); // new file is not used
            throw $e;
        }

        // Saved: the old file is no longer used if it was replaced or removed.
        if ($oldPhoto !== $photoPath) {
            delete_uploaded_image($oldPhoto);
        }
        flash('success', 'Food spot updated.');
        redirect('foodspot/view.php?id=' . $spotId);
    }
} else {
    // First visit: load the current tags and hours into the form.
    $stmt = db()->prepare('SELECT dietary_id FROM food_spot_dietary WHERE spot_id = ?');
    $stmt->execute([$spotId]);
    $dietaryIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = db()->prepare('SELECT day_of_week, open_time, close_time FROM opening_hours WHERE spot_id = ?');
    $stmt->execute([$spotId]);
    $hours = foodspot_hours_by_day($stmt->fetchAll());

    $form = foodspot_form_from_db($spot, $dietaryIds, $hours);
}

$pageTitle = 'Edit ' . $spot['name'];
$eyebrow = 'Admin';
$backUrl = 'foodspot/view.php?id=' . $spotId;
$extraCss = ['assets/css/foodspot.css'];
require __DIR__ . '/../includes/header.php';

foodspot_render_form($form, $errors, $cuisines, $dietaryTags, $spot['photo_path'], 'Save changes', 'foodspot/view.php?id=' . $spotId, true);
?>

<!-- Delete is a separate POST form (see delete.php). -->
<form method="post" action="<?= e(url('foodspot/delete.php')) ?>" class="fs-delete-form"
      onsubmit="return confirm('Delete this food spot? If it already has swipes or reviews it will be hidden instead.');">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $spotId ?>">
    <button type="submit" class="btn btn--danger btn--block">Delete food spot</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

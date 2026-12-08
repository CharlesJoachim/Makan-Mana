<?php
/*
 * dish/edit.php?id=7 - Module B2 (Charles): UPDATE a signature dish.
 * ------------------------------------------------------------------
 * Admin only. Change the name, price, description or photo of a dish.
 * The "Delete dish" button at the bottom posts to delete.php.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/functions.php';
require_admin();

// 1. Load the dish (the id must be a positive whole number of a dish that exists).
$dishId = dish_parse_id(get('id'));
$dish = $dishId ? dish_find($dishId) : null;
if (!$dish) {
    flash('error', 'Dish not found.');
    redirect('dish/index.php');
}

$errors = [];

if (is_post()) {
    verify_csrf();

    // 2. Check the text fields, then the (optional) new photo.
    $values = dish_validate_form($errors);
    $newPhoto = save_uploaded_image('photo', 'dishes', $errors);

    // Which photo should the dish have after saving?
    $oldPhoto = $dish['photo_path'];
    if ($newPhoto) {
        $photoPath = $newPhoto;          // replaced with the new upload
    } elseif (post('remove_photo') === '1') {
        $photoPath = null;               // admin ticked "Remove current photo"
    } else {
        $photoPath = $oldPhoto;          // unchanged
    }

    // 3. Save when everything is valid.
    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'UPDATE signature_dishes
                 SET dish_name = ?, price = ?, photo_path = ?, description = ?
                 WHERE dish_id = ?'
            );
            $stmt->execute([$values['dish_name'], $values['price'], $photoPath, $values['description'], $dish['dish_id']]);

            // The database now points to the new photo (or none): delete the old file.
            if ($oldPhoto && $oldPhoto !== $photoPath) {
                delete_uploaded_image($oldPhoto);
            }
            flash('success', 'Dish "' . $values['dish_name'] . '" updated.');
            redirect('dish/index.php?spot_id=' . $dish['spot_id']);
        } catch (PDOException $e) {
            if (!dish_is_duplicate_error($e)) {
                throw $e;
            }
            $errors['dish_name'] = 'This food spot already has another dish with that name.';
        }
    }

    // Something failed: throw away the new upload, keep the old photo.
    if ($errors && $newPhoto) {
        delete_uploaded_image($newPhoto);
    }
    if ($errors && !empty($_FILES['photo']['name']) && !isset($errors['photo'])) {
        $errors['photo'] = 'Please choose the photo again.';
    }
}

$pageTitle = 'Edit dish';
$eyebrow = $dish['spot_name'];
$backUrl = 'dish/index.php?spot_id=' . $dish['spot_id'];
$extraCss = ['assets/css/dish.css'];
require __DIR__ . '/../includes/header.php';

// Variables used by _form.php
$submitLabel = 'Save changes';
$cancelUrl = $backUrl;
require __DIR__ . '/_form.php';
?>

<!-- DELETE: a separate POST form with its own CSRF token (never delete with a GET link). -->
<form method="post" action="<?= e(url('dish/delete.php')) ?>" class="dish-delete"
      onsubmit="return confirm('Delete this dish? This cannot be undone.');">
    <?= csrf_field() ?>
    <input type="hidden" name="dish_id" value="<?= (int) $dish['dish_id'] ?>">
    <button type="submit" class="btn btn--danger btn--block">Delete dish</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

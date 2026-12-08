<?php
/*
 * dish/create.php?spot_id=3 - Module B2 (Charles): CREATE a signature dish.
 * -------------------------------------------------------------------------
 * Admin only. Adds a dish (name, price in RM, description, photo) to one food spot.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/functions.php';
require_admin();

// 1. Which food spot? The id must be a positive whole number of a spot that exists.
$spotId = dish_parse_id(get('spot_id'));
$spot = $spotId ? dish_find_spot($spotId) : null;
if (!$spot) {
    flash('error', 'Food spot not found. Choose a spot first.');
    redirect('foodspot/index.php');
}

$errors = [];

if (is_post()) {
    verify_csrf();

    // 2. Check the text fields, then the (optional) photo.
    $values = dish_validate_form($errors);
    $photoPath = save_uploaded_image('photo', 'dishes', $errors);

    // 3. Save when everything is valid.
    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO signature_dishes (spot_id, dish_name, price, photo_path, description)
                 VALUES (?, ?, ?, ?, ?) RETURNING dish_id'
            );
            $stmt->execute([$spot['spot_id'], $values['dish_name'], $values['price'], $photoPath, $values['description']]);

            flash('success', 'Dish "' . $values['dish_name'] . '" added to ' . $spot['name'] . '.');
            redirect('dish/index.php?spot_id=' . $spot['spot_id']);
        } catch (PDOException $e) {
            if (!dish_is_duplicate_error($e)) {
                throw $e; // a real database problem: let the error page handle it
            }
            // UNIQUE (spot_id, dish_name): this spot already has a dish with that name.
            $errors['dish_name'] = 'This food spot already has a dish with that name.';
        }
    }

    // Something failed: do not keep a photo that belongs to no dish.
    if ($errors && $photoPath) {
        delete_uploaded_image($photoPath);
    }
    if ($errors && !empty($_FILES['photo']['name']) && !isset($errors['photo'])) {
        $errors['photo'] = 'Please choose the photo again.'; // browsers cannot refill file inputs
    }
}

$pageTitle = 'New dish';
$eyebrow = $spot['name'];
$backUrl = 'dish/index.php?spot_id=' . $spot['spot_id'];
$extraCss = ['assets/css/dish.css'];
require __DIR__ . '/../includes/header.php';

// Variables used by _form.php
$dish = [];
$submitLabel = 'Add dish';
$cancelUrl = $backUrl;
require __DIR__ . '/_form.php';

require __DIR__ . '/../includes/footer.php';

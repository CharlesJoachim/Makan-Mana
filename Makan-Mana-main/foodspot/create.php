<?php
/*
 * foodspot/create.php  -  Module B1 Food Spot: CREATE (admin only)
 * ----------------------------------------------------------------
 * GET : show an empty form.
 * POST: validate, save the photo, then insert into
 *       food_spots + food_spot_dietary + opening_hours (one transaction).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_form.php';
require_admin();                       // only admins manage food spots

$cuisines = foodspot_cuisines();
$dietaryTags = foodspot_dietary_tags();
$form = foodspot_empty_form();
$errors = [];

if (is_post()) {
    verify_csrf();
    $form = foodspot_form_from_post();
    $form['is_active'] = true;         // new spots are always active
    foodspot_validate($form, $errors, $cuisines, $dietaryTags);

    // Save the photo only when everything else is valid (no orphan files).
    $photoPath = null;
    if (!$errors) {
        $photoPath = save_uploaded_image('photo', 'spots', $errors);
    }

    if (!$errors) {
        $pdo = db();
        try {
            // Transaction: either ALL three tables are saved, or nothing is.
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO food_spots (name, cuisine_id, price_range, halal_status, address, latitude, longitude, photo_path, description, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                 RETURNING spot_id'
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
                $form['description'] !== '' ? $form['description'] : null, // empty = NULL
                current_user_id(),
            ]);
            $spotId = (int) $stmt->fetchColumn();
            foodspot_save_children($spotId, $form);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            delete_uploaded_image($photoPath); // the record was not saved, so remove the file too
            throw $e;                          // bootstrap shows the friendly error page
        }

        flash('success', 'Food spot "' . $form['name'] . '" added.');
        redirect('foodspot/view.php?id=' . $spotId);
    }
}

$pageTitle = 'New food spot';
$eyebrow = 'Admin';
$backUrl = 'foodspot/index.php';
$extraCss = ['assets/css/foodspot.css'];
require __DIR__ . '/../includes/header.php';

foodspot_render_form($form, $errors, $cuisines, $dietaryTags, null, 'Add food spot', 'foodspot/index.php', false);

require __DIR__ . '/../includes/footer.php';

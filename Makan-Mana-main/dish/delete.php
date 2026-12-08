<?php
/*
 * dish/delete.php - Module B2 (Charles): DELETE a signature dish.
 * ---------------------------------------------------------------
 * Admin only, POST only (with CSRF token). Sent by the "Delete" buttons on
 * dish/index.php and dish/edit.php with a hidden field dish_id.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/functions.php';
require_admin();

// Deleting must never happen from a simple link (GET), only from a form.
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Please use the Delete button.');
}
verify_csrf();

// 1. Find the dish.
$dishId = dish_parse_id(post('dish_id'));
$dish = $dishId ? dish_find($dishId) : null;
if (!$dish) {
    flash('error', 'Dish not found (maybe it was already deleted).');
    redirect('dish/index.php');
}

// 2. Delete the row, then its photo file.
$stmt = db()->prepare('DELETE FROM signature_dishes WHERE dish_id = ?');
$stmt->execute([$dish['dish_id']]);
delete_uploaded_image($dish['photo_path']);

flash('success', 'Dish "' . $dish['dish_name'] . '" deleted.');
redirect('dish/index.php?spot_id=' . $dish['spot_id']);

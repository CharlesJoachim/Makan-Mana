<?php
/*
 * foodspot/delete.php  -  Module B1 Food Spot: DELETE (admin only, POST only)
 * --------------------------------------------------------------------------
 * Called by the "Delete food spot" form on view.php / edit.php.
 *
 * Two kinds of delete:
 *   - HARD delete (real DELETE) when nobody has swiped or reviewed the spot yet.
 *     Its dishes, dietary tags and opening hours are removed too (ON DELETE CASCADE).
 *   - SOFT delete (is_active = FALSE) when the spot is used by Module C
 *     (swipes / visit reviews). A real DELETE would also wipe those votes and
 *     reviews, so instead we hide the spot. An admin can restore it on edit.php.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

// Deleting must never happen from a simple link (GET).
if (!is_post()) {
    http_response_code(405);
    exit('Please use the Delete button.');
}
verify_csrf();

$spotId = filter_var(post('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($spotId === false) {
    flash('error', 'Invalid food spot.');
    redirect('foodspot/index.php');
}

$stmt = db()->prepare('SELECT spot_id, name, photo_path FROM food_spots WHERE spot_id = ?');
$stmt->execute([$spotId]);
$spot = $stmt->fetch();
if (!$spot) {
    flash('error', 'That food spot does not exist.');
    redirect('foodspot/index.php');
}

// Is the spot used by Module C? (swipes, reviews, or a session's match result)
$stmt = db()->prepare(
    'SELECT (SELECT COUNT(*) FROM swipes WHERE spot_id = ?)
          + (SELECT COUNT(*) FROM visit_reviews WHERE spot_id = ?)
          + (SELECT COUNT(*) FROM swipe_sessions WHERE matched_spot_id = ?)'
);
$stmt->execute([$spotId, $spotId, $spotId]);
$usedCount = (int) $stmt->fetchColumn();

if ($usedCount > 0) {
    // Soft delete: keep the history, hide the spot.
    db()->prepare('UPDATE food_spots SET is_active = FALSE WHERE spot_id = ?')->execute([$spotId]);
    flash('info', '"' . $spot['name'] . '" is used by swipe sessions or reviews, so it was hidden instead of deleted. Tick "Active" on the edit page to show it again.');
    redirect('foodspot/view.php?id=' . $spotId);
}

// Hard delete. Collect dish photos first: the dish rows disappear with the spot.
$stmt = db()->prepare('SELECT photo_path FROM signature_dishes WHERE spot_id = ? AND photo_path IS NOT NULL');
$stmt->execute([$spotId]);
$dishPhotos = $stmt->fetchAll(PDO::FETCH_COLUMN);

db()->prepare('DELETE FROM food_spots WHERE spot_id = ?')->execute([$spotId]);

// Remove the photo files that belonged to the deleted rows.
delete_uploaded_image($spot['photo_path']);
foreach ($dishPhotos as $path) {
    delete_uploaded_image($path);
}

flash('success', 'Food spot "' . $spot['name'] . '" deleted.');
redirect('foodspot/index.php');

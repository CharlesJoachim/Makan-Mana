<?php
/*
 * review/delete.php - DELETE a visit review (Module C2 - Siaw)
 * ------------------------------------------------------------
 * POST only (with CSRF token), sent by the "Delete" buttons on
 * review/index.php and review/edit.php.  Fields: review_id, back (optional)
 *
 * Allowed: the author of the review, or an admin (to remove bad reviews).
 * The review's photo file is deleted too.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/review_functions.php';
require_login();

// Deleting must never happen from a simple link (GET).
if (!is_post()) {
    http_response_code(405);
    exit('Please use the Delete button.');
}
verify_csrf();

$reviewId = review_valid_id(post('review_id'));
$review   = $reviewId !== null ? review_find($reviewId) : null;
if ($review === null) {
    flash('error', 'Review not found.');
    redirect('review/index.php');
}

$isOwner = (int) $review['user_id'] === current_user_id();
if (!$isOwner && !is_admin()) {
    http_response_code(403);
    exit('Sorry, you can only delete your own reviews.');
}

$stmt = db()->prepare('DELETE FROM visit_reviews WHERE review_id = ?');
$stmt->execute([$reviewId]);
review_delete_photo($reviewId);

flash('success', 'Review of ' . $review['spot_name'] . ' deleted.');

// Go back to the spot's review list if we came from there, else to "My reviews".
if (post('back') === 'spot') {
    redirect('review/index.php?spot_id=' . (int) $review['spot_id']);
}
redirect('review/index.php');

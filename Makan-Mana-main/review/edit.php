<?php
/*
 * review/edit.php?id= - UPDATE a visit review (Module C2 - Siaw)
 * --------------------------------------------------------------
 * Only the person who wrote the review can edit it.
 * They can change the rating, comment, visit date and photo.
 * The food spot and session stay the same (the review belongs to that visit).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/review_functions.php';
require_login();

// ---- 1. Load the review and check the owner ----
$reviewId = review_valid_id(is_post() ? post('review_id') : get('id'));
$review   = $reviewId !== null ? review_find($reviewId) : null;

if ($review === null) {
    flash('error', 'Review not found.');
    redirect('review/index.php');
}
if ((int) $review['user_id'] !== current_user_id()) {
    http_response_code(403);
    exit('Sorry, you can only edit your own reviews.');
}

// The visit cannot be before the session matched.
$matchedDate = null;
if ($review['session_id'] !== null) {
    $stmt = db()->prepare('SELECT matched_at FROM swipe_sessions WHERE session_id = ?');
    $stmt->execute([$review['session_id']]);
    $matchedAt = $stmt->fetchColumn();
    $matchedDate = $matchedAt ? date('Y-m-d', strtotime($matchedAt)) : null;
}

$errors = [];
$values = [
    'rating'     => (string) $review['rating'],
    'comment'    => (string) $review['comment'],
    'visited_on' => $review['visited_on'],
];

// ---- 2. Handle the submitted form ----
if (is_post()) {
    verify_csrf();

    $values['rating']     = post('rating');
    $values['comment']    = post('comment');
    $values['visited_on'] = post('visited_on');
    review_validate_form($errors, $values['rating'], $values['comment'], $values['visited_on'], $matchedDate);

    if (!$errors) {
        // Photo first: a new photo replaces the old one. If it is rejected, nothing is saved.
        $newPhotoChosen = isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE;
        if (review_save_photo($reviewId, $errors)) {
            if (post('remove_photo') === '1' && !$newPhotoChosen) {
                review_delete_photo($reviewId);
            }
            // AND user_id = ? : extra safety, only the owner's row can change.
            $stmt = db()->prepare(
                'UPDATE visit_reviews
                 SET rating = ?, comment = ?, visited_on = ?
                 WHERE review_id = ? AND user_id = ?'
            );
            $stmt->execute([
                (int) $values['rating'],
                $values['comment'] !== '' ? $values['comment'] : null,
                $values['visited_on'],
                $reviewId,
                current_user_id(),
            ]);
            flash('success', 'Your review was updated.');
            redirect('review/index.php');
        }
    }
}

// ---- 3. Show the page ----
$photoPath = review_photo_path($reviewId);
$pageTitle = 'Edit review';
$eyebrow   = 'Visit review';
$backUrl   = 'review/index.php';
$extraCss  = ['assets/css/review.css'];
require __DIR__ . '/../includes/header.php';
?>

<section class="card card--peach review-match">
    <p class="invite-card__label">Your visit</p>
    <p class="review-match__spot"><?= e($review['spot_name']) ?></p>
    <?php if ($review['session_title'] !== null): ?>
        <p class="muted"><?= e($review['session_title']) ?></p>
    <?php endif; ?>
</section>

<form method="post" enctype="multipart/form-data" class="stack" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="review_id" value="<?= (int) $reviewId ?>">

    <?php require __DIR__ . '/_form.php'; ?>

    <div class="button-row">
        <a class="btn btn--secondary" href="<?= e(url('review/index.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn--accent">Save changes</button>
    </div>
</form>

<!-- Delete lives in its own small POST form (with CSRF) -->
<form method="post" action="<?= e(url('review/delete.php')) ?>" class="review-delete"
      onsubmit="return confirm('Delete this review? This cannot be undone.');">
    <?= csrf_field() ?>
    <input type="hidden" name="review_id" value="<?= (int) $reviewId ?>">
    <button type="submit" class="btn btn--danger btn--block">Delete review</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

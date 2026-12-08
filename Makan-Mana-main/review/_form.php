<?php
/*
 * review/_form.php - the form fields shared by create.php and edit.php.
 * --------------------------------------------------------------------
 * Not opened directly: create.php / edit.php set these variables and then
 *     require __DIR__ . '/_form.php';
 *
 *   $errors     array   validation messages (from review_validate_form)
 *   $values     array   ['rating' => '4', 'comment' => '...', 'visited_on' => '2026-11-28']
 *   $photoPath  ?string current photo (edit page only), e.g. uploads/reviews/review_7.jpg
 *
 * The star rating is 5 radio buttons styled as stars (assets/css/review.css).
 * It works without JavaScript: tapping a star checks its radio button.
 */
if (!isset($values, $errors)) {   // someone opened review/_form.php directly
    http_response_code(404);
    exit;
}
$photoPath = $photoPath ?? null;
?>
<!-- Star rating (required) -->
<fieldset class="field star-field">
    <legend>Your rating</legend>
    <!-- Stars are printed 5 -> 1 and shown right-to-left by CSS, so
         "the checked star and every star after it in the HTML" = the stars on its left. -->
    <div class="star-input">
        <?php for ($star = 5; $star >= 1; $star--): ?>
            <input type="radio" id="star<?= $star ?>" name="rating" value="<?= $star ?>"
                <?= $values['rating'] === (string) $star ? 'checked' : '' ?>>
            <label for="star<?= $star ?>" title="<?= e(REVIEW_RATING_WORDS[$star]) ?>">
                <span aria-hidden="true">&#9733;</span>
                <span class="visually-hidden"><?= $star ?> star<?= $star > 1 ? 's' : '' ?> - <?= e(REVIEW_RATING_WORDS[$star]) ?></span>
            </label>
        <?php endfor; ?>
    </div>
    <p class="muted star-hint">1 = Bad &middot; 3 = Good &middot; 5 = Amazing</p>
    <?= field_error($errors, 'rating') ?>
</fieldset>

<!-- Comment (optional, max 500 characters) -->
<div class="field">
    <label for="comment">Comment <span class="muted">(optional)</span></label>
    <textarea class="input" id="comment" name="comment" maxlength="500"
        placeholder="What did you eat? Would you go again?"><?= e($values['comment']) ?></textarea>
    <?= field_error($errors, 'comment') ?>
</div>

<!-- Visit date (required, not in the future) -->
<div class="field">
    <label for="visited_on">Visit date</label>
    <input class="input" type="date" id="visited_on" name="visited_on"
        value="<?= e($values['visited_on']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
    <?= field_error($errors, 'visited_on') ?>
</div>

<!-- Photo (optional) -->
<div class="field">
    <label for="photo">Photo <span class="muted">(optional, JPG/PNG/WEBP, max 2 MB)</span></label>
    <?php if ($photoPath): ?>
        <img class="review-photo" src="<?= e(url($photoPath)) ?>" alt="Current review photo">
        <label class="chip review-remove-photo">
            <input type="checkbox" name="remove_photo" value="1">
            <span>Remove this photo</span>
        </label>
    <?php endif; ?>
    <input class="input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
    <?= field_error($errors, 'photo') ?>
</div>

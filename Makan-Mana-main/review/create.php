<?php
/*
 * review/create.php - CREATE a visit review (Module C2 - Siaw)
 * ------------------------------------------------------------
 * URL: review/create.php?session_id=2            (from the match screen)
 *      review/create.php?spot_id=14              (from the food spot page)
 *      review/create.php?spot_id=14&session_id=2 (both - they must agree)
 *
 * Rules:
 *  - You can only review a spot that one of YOUR sessions matched
 *    (you took part in the session or are in its group).
 *  - One review per person per visit (session). The database also enforces
 *    this with UNIQUE (user_id, session_id).
 *  - Rating 1-5 (tap the stars), optional comment, visit date, optional photo.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/review_functions.php';
require_login();

$userId = current_user_id();

// ---- 1. Read the ids from the URL (GET) or the hidden form fields (POST) ----
$sessionInput = is_post() ? post('session_id') : get('session_id');
$spotInput    = is_post() ? post('spot_id')    : get('spot_id');
$sessionId    = $sessionInput === '' ? null : review_valid_id($sessionInput);
$spotId       = $spotInput === ''    ? null : review_valid_id($spotInput);

if (($sessionInput !== '' && $sessionId === null) || ($spotInput !== '' && $spotId === null)
    || ($sessionId === null && $spotId === null)) {
    flash('error', 'Please choose a matched place to review.');
    redirect('review/index.php');
}

// ---- 2. Work out which visit (session) is being reviewed ----
$session = null;   // the chosen session row
$choices = [];     // sessions to pick from when only spot_id was given

if ($sessionId !== null) {
    // A session was given: check it matched and that I belong to it.
    $session = review_find_session($userId, $sessionId);
    if ($session === null) {
        flash('error', 'You can only review places matched in your own swipe sessions.');
        redirect('review/index.php');
    }
    if ($spotId !== null && $spotId !== (int) $session['matched_spot_id']) {
        flash('error', 'That food spot was not the match of this session.');
        redirect('review/index.php');
    }
    if (review_already_written($userId, $sessionId)) {
        flash('info', 'You already reviewed this visit. You can edit your review here.');
        redirect('review/index.php');
    }
} else {
    // Only a spot was given: find my matched visits of this spot that I have not reviewed yet.
    $choices = review_pending_sessions($userId, $spotId);
    if (!$choices) {
        flash('error', 'You can only review a place after your group matched it in a swipe session (or you already reviewed every visit).');
        redirect('review/index.php?spot_id=' . $spotId);
    }
    $session = $choices[0]; // newest visit is chosen by default
}

$errors = [];
$values = [
    'rating'     => '',
    'comment'    => '',
    'visited_on' => date('Y-m-d'),
];

// ---- 3. Handle the submitted form ----
if (is_post()) {
    verify_csrf();

    // When choosing between several visits, the session comes from a <select>.
    if ($choices) {
        $picked = review_valid_id(post('visit_session_id'));
        $session = null;
        foreach ($choices as $choice) {
            if ((int) $choice['session_id'] === $picked) {
                $session = $choice;
            }
        }
        if ($session === null) {
            $errors['visit_session_id'] = 'Please choose which visit you are reviewing.';
            $session = $choices[0];
        }
    }

    $values['rating']     = post('rating');
    $values['comment']    = post('comment');
    $values['visited_on'] = post('visited_on');

    $matchedDate = $session['matched_at'] ? date('Y-m-d', strtotime($session['matched_at'])) : null;
    review_validate_form($errors, $values['rating'], $values['comment'], $values['visited_on'], $matchedDate);

    if (!$errors) {
        $pdo = db();
        // Transaction: if the photo is rejected, the review is not saved either.
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO visit_reviews (user_id, spot_id, session_id, rating, comment, visited_on)
                 VALUES (?, ?, ?, ?, ?, ?)
                 RETURNING review_id'
            );
            $stmt->execute([
                $userId,
                (int) $session['matched_spot_id'],
                (int) $session['session_id'],
                (int) $values['rating'],
                $values['comment'] !== '' ? $values['comment'] : null,  // empty comment -> NULL
                $values['visited_on'],
            ]);
            $reviewId = (int) $stmt->fetchColumn();

            if (review_save_photo($reviewId, $errors)) {
                $pdo->commit();
                flash('success', 'Thanks! Your review of ' . $session['spot_name'] . ' was saved.');
                redirect('review/index.php?spot_id=' . (int) $session['matched_spot_id']);
            }
            $pdo->rollBack(); // photo error -> show the form again
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if ($ex->getCode() !== '23505') {   // 23505 = unique violation (already reviewed)
                throw $ex;
            }
            flash('info', 'You already reviewed this visit.');
            redirect('review/index.php');
        }
    }
}

// ---- 4. Show the page ----
$pageTitle = 'Rate ' . $session['spot_name'];
$eyebrow   = 'Visit review';
$backUrl   = 'review/index.php';
$extraCss  = ['assets/css/review.css'];
require __DIR__ . '/../includes/header.php';
?>

<form method="post" enctype="multipart/form-data" class="stack" novalidate>
    <?= csrf_field() ?>
    <!-- Keep the ids from the URL so the POST is checked the same way -->
    <input type="hidden" name="session_id" value="<?= $sessionId !== null ? (int) $sessionId : '' ?>">
    <input type="hidden" name="spot_id" value="<?= $spotId !== null ? (int) $spotId : '' ?>">

    <?php if (count($choices) > 1): ?>
        <!-- The group matched this spot more than once: which visit is this? -->
        <div class="field">
            <label for="visit_session_id">Which visit?</label>
            <select class="input" id="visit_session_id" name="visit_session_id">
                <?php foreach ($choices as $choice): ?>
                    <option value="<?= (int) $choice['session_id'] ?>"
                        <?= (int) $choice['session_id'] === (int) $session['session_id'] ? 'selected' : '' ?>>
                        <?= e($choice['title']) ?> - <?= e($choice['group_name']) ?> (<?= e(review_date($choice['matched_at'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'visit_session_id') ?>
        </div>
    <?php else: ?>
        <?php if ($choices): ?>
            <input type="hidden" name="visit_session_id" value="<?= (int) $session['session_id'] ?>">
        <?php endif; ?>
        <!-- Peach card: which match this review is for -->
        <section class="card card--peach review-match">
            <p class="invite-card__label">It's a Match!</p>
            <p class="review-match__spot"><?= e($session['spot_name']) ?></p>
            <p class="muted"><?= e($session['title']) ?> &middot; <?= e($session['group_name']) ?>
                &middot; <?= e(review_date($session['matched_at'])) ?></p>
        </section>
    <?php endif; ?>

    <?php require __DIR__ . '/_form.php'; ?>

    <div class="button-row">
        <a class="btn btn--secondary" href="<?= e(url('review/index.php')) ?>">Cancel</a>
        <button type="submit" class="btn btn--accent">Post review</button>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>

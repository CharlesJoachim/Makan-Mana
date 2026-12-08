<?php
/*
 * review/index.php - READ visit reviews (Module C2 - Siaw)
 * --------------------------------------------------------
 * Two views in one page:
 *   review/index.php            -> "My reviews" + matched visits still waiting for my review
 *   review/index.php?spot_id=14 -> every review of one food spot + its average rating
 *                                  (from the food_spot_ratings view, so the average is never stored)
 *
 * Edit: only the author.  Delete: the author or an admin (POST + CSRF to delete.php).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/review_functions.php';
require_login();

$userId = current_user_id();
$spot   = null;

if (get('spot_id') !== '') {
    // ---------- View 2: all reviews of one food spot ----------
    $spotId = review_valid_id(get('spot_id'));
    if ($spotId !== null) {
        // LEFT JOIN: a spot with no reviews has no row in the view -> NULL average.
        $stmt = db()->prepare(
            'SELECT f.spot_id, f.name, f.address, r.avg_rating, r.review_count
             FROM food_spots f
             LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
             WHERE f.spot_id = ?'
        );
        $stmt->execute([$spotId]);
        $spot = $stmt->fetch() ?: null;
    }
    if ($spot === null) {
        flash('error', 'Food spot not found.');
        redirect('review/index.php');
    }

    $stmt = db()->prepare(
        'SELECT r.review_id, r.user_id, r.rating, r.comment, r.visited_on,
                u.full_name, u.avatar_path
         FROM visit_reviews r
         JOIN users u ON u.user_id = r.user_id
         WHERE r.spot_id = ?
         ORDER BY r.visited_on DESC, r.created_at DESC'
    );
    $stmt->execute([$spot['spot_id']]);
    $reviews = $stmt->fetchAll();

    // Can I write a review here? (a matched visit of this spot I have not reviewed yet)
    $canReview = (bool) review_pending_sessions($userId, (int) $spot['spot_id']);

    $pageTitle = $spot['name'];
    $eyebrow   = 'Reviews';
    $backUrl   = 'foodspot/view.php?id=' . (int) $spot['spot_id'];
} else {
    // ---------- View 1: my reviews ----------
    $stmt = db()->prepare(
        'SELECT r.review_id, r.user_id, r.spot_id, r.rating, r.comment, r.visited_on,
                f.name AS spot_name, s.title AS session_title
         FROM visit_reviews r
         JOIN food_spots f          ON f.spot_id = r.spot_id
         LEFT JOIN swipe_sessions s ON s.session_id = r.session_id
         WHERE r.user_id = ?
         ORDER BY r.visited_on DESC, r.created_at DESC'
    );
    $stmt->execute([$userId]);
    $reviews = $stmt->fetchAll();

    // Matched places I have not reviewed yet -> "Rate it" shortcuts.
    $pending = review_pending_sessions($userId);

    $pageTitle = 'My reviews';
    $eyebrow   = 'Visit reviews';
    $backUrl   = 'home.php';
}

$extraCss = ['assets/css/review.css'];
require __DIR__ . '/../includes/header.php';
?>

<?php if ($spot !== null): ?>
    <!-- ===== One food spot: average + all reviews ===== -->
    <section class="card card--peach review-summary">
        <?php if ($spot['review_count']): ?>
            <p class="review-summary__avg"><?= e(number_format((float) $spot['avg_rating'], 1)) ?></p>
            <div>
                <?= review_stars((int) round((float) $spot['avg_rating'])) ?>
                <p class="muted">
                    <?= (int) $spot['review_count'] ?> review<?= (int) $spot['review_count'] === 1 ? '' : 's' ?>
                </p>
            </div>
        <?php else: ?>
            <p class="muted">No reviews yet.</p>
        <?php endif; ?>
    </section>
    <p class="muted"><?= e($spot['address']) ?></p>

    <?php if ($canReview): ?>
        <a class="btn btn--accent btn--block" href="<?= e(url('review/create.php?spot_id=' . (int) $spot['spot_id'])) ?>">&#11088; Write a review</a>
    <?php endif; ?>
<?php else: ?>
    <!-- ===== My reviews ===== -->
    <?php if ($pending): ?>
        <h2>Waiting for your review</h2>
        <ul class="list">
            <?php foreach ($pending as $p): ?>
                <li>
                    <a class="list-row" href="<?= e(url('review/create.php?session_id=' . (int) $p['session_id'])) ?>">
                        <span class="avatar avatar--initials" aria-hidden="true">&#11088;</span>
                        <span class="member-row__text">
                            <strong><?= e($p['spot_name']) ?></strong>
                            <span class="muted"><?= e($p['title']) ?> &middot; <?= e($p['group_name']) ?></span>
                        </span>
                        <span class="pill pill--choosing">Rate it</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <h2>Your reviews</h2>
<?php endif; ?>

<?php if (!$reviews): ?>
    <div class="card">
        <p class="muted">
            <?= $spot !== null
                ? 'Nobody has reviewed this place yet.'
                : 'You have not written any reviews yet. After your group gets "It\'s a Match!", come back here to rate the place.' ?>
        </p>
        <?php if ($spot === null): ?>
            <a class="btn btn--primary" href="<?= e(url('session/index.php')) ?>">Start swiping</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php foreach ($reviews as $r): ?>
    <?php
    $isMine    = (int) $r['user_id'] === $userId;
    $photoPath = review_photo_path((int) $r['review_id']);
    ?>
    <article class="card review-card">
        <header class="review-card__head">
            <?php if ($spot !== null): ?>
                <!-- Spot view: show who wrote it -->
                <?php if (!empty($r['avatar_path'])): ?>
                    <img class="avatar" src="<?= e(url($r['avatar_path'])) ?>" alt="">
                <?php else: ?>
                    <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($r['full_name'])) ?></span>
                <?php endif; ?>
                <span class="member-row__text">
                    <strong><?= e($r['full_name']) ?><?= $isMine ? ' (you)' : '' ?></strong>
                    <span class="muted">Visited <?= e(review_date($r['visited_on'])) ?></span>
                </span>
            <?php else: ?>
                <!-- My reviews: show which spot -->
                <span class="member-row__text">
                    <strong><a href="<?= e(url('review/index.php?spot_id=' . (int) $r['spot_id'])) ?>"><?= e($r['spot_name']) ?></a></strong>
                    <span class="muted">
                        Visited <?= e(review_date($r['visited_on'])) ?>
                        <?= $r['session_title'] !== null ? '&middot; ' . e($r['session_title']) : '' ?>
                    </span>
                </span>
            <?php endif; ?>
        </header>

        <p class="review-card__rating">
            <?= review_stars((int) $r['rating']) ?>
            <span class="muted"><?= e(REVIEW_RATING_WORDS[(int) $r['rating']] ?? '') ?></span>
        </p>
        <?php if ($r['comment'] !== null && $r['comment'] !== ''): ?>
            <p class="review-card__comment"><?= nl2br(e($r['comment'])) ?></p>
        <?php endif; ?>
        <?php if ($photoPath): ?>
            <img class="review-photo" src="<?= e(url($photoPath)) ?>" alt="Photo from this visit" loading="lazy">
        <?php endif; ?>

        <?php if ($isMine || is_admin()): ?>
            <div class="review-card__actions">
                <?php if ($isMine): ?>
                    <a class="btn btn--secondary" href="<?= e(url('review/edit.php?id=' . (int) $r['review_id'])) ?>">Edit</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('review/delete.php')) ?>"
                      onsubmit="return confirm('Delete this review? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                    <?php if ($spot !== null): ?>
                        <input type="hidden" name="back" value="spot">
                    <?php endif; ?>
                    <button type="submit" class="btn btn--danger"><?= $isMine ? 'Delete' : 'Remove (admin)' ?></button>
                </form>
            </div>
        <?php endif; ?>
    </article>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

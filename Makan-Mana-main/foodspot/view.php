<?php
/*
 * foodspot/view.php?id=  -  Module B1 Food Spot: READ one spot
 * ------------------------------------------------------------
 * Shows: photo, cuisine / price / halal, address + map links, dietary tags,
 * opening hours (today highlighted, "Open now"), signature dishes summary
 * (Module B2) and the reviews summary (Module C2, via food_spot_ratings).
 * Admins also get Edit / Delete / Add dish buttons.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_form.php';
require_login();

// ---- 1. Validate the id and load the spot. ----
$spotId = filter_var(get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($spotId === false) {
    flash('error', 'Invalid food spot.');
    redirect('foodspot/index.php');
}

$stmt = db()->prepare(
    'SELECT f.*, c.name AS cuisine, r.avg_rating, COALESCE(r.review_count, 0) AS review_count
     FROM food_spots f
     JOIN cuisines c ON c.cuisine_id = f.cuisine_id
     LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
     WHERE f.spot_id = ?'
);
$stmt->execute([$spotId]);
$spot = $stmt->fetch();

// Hidden (soft-deleted) spots are only visible to admins.
if (!$spot || (!$spot['is_active'] && !is_admin())) {
    flash('error', 'That food spot does not exist.');
    redirect('foodspot/index.php');
}

// ---- 2. Dietary tags ----
$stmt = db()->prepare(
    'SELECT d.label FROM food_spot_dietary fd
     JOIN dietary_options d ON d.dietary_id = fd.dietary_id
     WHERE fd.spot_id = ? ORDER BY d.sort_order'
);
$stmt->execute([$spotId]);
$tagLabels = $stmt->fetchAll(PDO::FETCH_COLUMN);

// ---- 3. Opening hours ----
$stmt = db()->prepare('SELECT day_of_week, open_time, close_time FROM opening_hours WHERE spot_id = ?');
$stmt->execute([$spotId]);
$hours = foodspot_hours_by_day($stmt->fetchAll());
$isOpen = foodspot_is_open_now($hours);
$today = (int) date('w');

// ---- 4. Signature dishes (Module B2): first 3 + total count ----
$stmt = db()->prepare('SELECT dish_name, price, photo_path FROM signature_dishes WHERE spot_id = ? ORDER BY dish_name LIMIT 3');
$stmt->execute([$spotId]);
$dishes = $stmt->fetchAll();
$stmt = db()->prepare('SELECT COUNT(*) FROM signature_dishes WHERE spot_id = ?');
$stmt->execute([$spotId]);
$dishCount = (int) $stmt->fetchColumn();

// ---- 5. Latest 3 reviews (Module C2) ----
$stmt = db()->prepare(
    'SELECT v.rating, v.comment, v.visited_on, u.full_name
     FROM visit_reviews v JOIN users u ON u.user_id = v.user_id
     WHERE v.spot_id = ?
     ORDER BY v.visited_on DESC, v.review_id DESC
     LIMIT 3'
);
$stmt->execute([$spotId]);
$reviews = $stmt->fetchAll();

// Link to OpenStreetMap so users can get directions.
$osmUrl = 'https://www.openstreetmap.org/?mlat=' . rawurlencode($spot['latitude'])
        . '&mlon=' . rawurlencode($spot['longitude']) . '#map=18/'
        . rawurlencode($spot['latitude']) . '/' . rawurlencode($spot['longitude']);

$pageTitle = $spot['name'];
$eyebrow = 'Food spot';
$backUrl = 'foodspot/index.php';
$showHeading = false;                  // the heading is printed below the photo
$extraCss = ['assets/css/foodspot.css'];
require __DIR__ . '/../includes/header.php';
?>

<?php if ($spot['photo_path']): ?>
    <img class="fs-hero" src="<?= e(url($spot['photo_path'])) ?>" alt="Photo of <?= e($spot['name']) ?>">
<?php else: ?>
    <div class="fs-hero fs-hero--empty" aria-hidden="true"><?= spot_emoji($spot['name'], $spot['cuisine'] ?? '') ?></div>
<?php endif; ?>

<h1 class="page-title fs-title"><?= e($spot['name']) ?></h1>

<div class="fs-badges">
    <?php if (!$spot['is_active']): ?>
        <span class="pill pill--neutral">Hidden from users</span>
    <?php endif; ?>
    <?php if ($isOpen): ?>
        <span class="pill pill--ready">Open now</span>
    <?php else: ?>
        <span class="pill pill--choosing">Closed now</span>
    <?php endif; ?>
    <span class="pill pill--neutral"><?= e($spot['cuisine']) ?></span>
    <span class="pill pill--neutral"><?= e(price_label((int) $spot['price_range'])) ?></span>
    <span class="pill <?= in_array($spot['halal_status'], ['non_halal', 'unknown'], true) ? 'pill--neutral' : 'pill--ready' ?>"><?= e(foodspot_halal_label($spot['halal_status'])) ?></span>
</div>

<?php if ($spot['description']): ?>
    <p class="lead"><?= e($spot['description']) ?></p>
<?php endif; ?>

<!-- Address + map -->
<section class="card card--peach">
    <p class="fs-label">Address</p>
    <p class="fs-address"><?= e($spot['address']) ?></p>
    <p class="fs-links">
        <a href="<?= e(url('foodspot/map.php?spot_id=' . (int) $spot['spot_id'])) ?>">See on our map</a>
        &middot;
        <a href="<?= e($osmUrl) ?>" target="_blank" rel="noopener">Open in OpenStreetMap</a>
    </p>
</section>

<!-- Dietary tags -->
<h2>Dietary tags</h2>
<?php if ($tagLabels): ?>
    <div class="chip-group">
        <?php foreach ($tagLabels as $label): ?>
            <span class="fs-tag"><?= e($label) ?></span>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="muted">No dietary tags yet.</p>
<?php endif; ?>

<!-- Opening hours -->
<h2>Opening hours</h2>
<table class="fs-hours">
    <tbody>
    <?php foreach (foodspot_days() as $day => $dayName): ?>
        <tr class="<?= $day === $today ? 'is-today' : '' ?>">
            <th scope="row"><?= e($dayName) ?><?= $day === $today ? ' (today)' : '' ?></th>
            <td>
                <?php if (isset($hours[$day])): ?>
                    <?= e($hours[$day]['open']) ?> &ndash; <?= e($hours[$day]['close']) ?>
                    <?php if ($hours[$day]['close'] < $hours[$day]['open']): ?>
                        <span class="muted">(next day)</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="muted">Closed</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<!-- Signature dishes (Module B2) -->
<div class="section-head">
    <h2>Signature dishes</h2>
    <a href="<?= e(url('dish/index.php?spot_id=' . $spotId)) ?>">See all (<?= $dishCount ?>)</a>
</div>
<?php if ($dishes): ?>
    <ul class="list">
        <?php foreach ($dishes as $dish): ?>
            <li class="member-row">
                <?php if ($dish['photo_path']): ?>
                    <img class="avatar" src="<?= e(url($dish['photo_path'])) ?>" alt="">
                <?php else: ?>
                    <span class="avatar avatar--initials" aria-hidden="true">&#127858;</span>
                <?php endif; ?>
                <span class="member-row__text"><strong><?= e($dish['dish_name']) ?></strong></span>
                <span class="fs-price">RM <?= e(number_format((float) $dish['price'], 2)) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p class="muted">No signature dishes yet.</p>
<?php endif; ?>

<!-- Reviews summary (Module C2) -->
<div class="section-head">
    <h2>Reviews</h2>
    <a href="<?= e(url('review/index.php?spot_id=' . $spotId)) ?>">All reviews</a>
</div>
<?php if ((int) $spot['review_count'] > 0): ?>
    <p class="fs-rating fs-rating--big">
        &#9733; <?= e($spot['avg_rating']) ?> <span class="muted">/ 5 from <?= (int) $spot['review_count'] ?> review<?= (int) $spot['review_count'] === 1 ? '' : 's' ?></span>
    </p>
    <ul class="list">
        <?php foreach ($reviews as $review): ?>
            <li class="member-row fs-review">
                <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($review['full_name'])) ?></span>
                <span class="member-row__text">
                    <strong><?= e($review['full_name']) ?> <span class="fs-stars" aria-label="<?= (int) $review['rating'] ?> out of 5"><?= str_repeat('&#9733;', (int) $review['rating']) . str_repeat('&#9734;', 5 - (int) $review['rating']) ?></span></strong>
                    <?php if ($review['comment']): ?>
                        <span><?= e($review['comment']) ?></span>
                    <?php endif; ?>
                    <span class="muted"><?= e(date('j M Y', strtotime($review['visited_on']))) ?></span>
                </span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p class="muted">No reviews yet. Reviews are written after a group matches this spot.</p>
<?php endif; ?>

<!-- Admin tools -->
<?php if (is_admin()): ?>
    <h2>Admin</h2>
    <div class="button-row">
        <a class="btn btn--secondary" href="<?= e(url('dish/create.php?spot_id=' . $spotId)) ?>">+ Dish</a>
        <a class="btn btn--accent" href="<?= e(url('foodspot/edit.php?id=' . $spotId)) ?>">Edit spot</a>
    </div>
    <form method="post" action="<?= e(url('foodspot/delete.php')) ?>" class="fs-delete-form"
          onsubmit="return confirm('Delete this food spot? If it already has swipes or reviews it will be hidden instead.');">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $spotId ?>">
        <button type="submit" class="btn btn--danger btn--block">Delete food spot</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

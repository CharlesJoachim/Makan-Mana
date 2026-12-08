<?php
/*
 * dish/index.php - Module B2 (Charles): READ signature dishes.
 * ------------------------------------------------------------
 * Two ways to open it:
 *   dish/index.php?spot_id=3   -> the dishes of ONE food spot (+ its halal / dietary tags)
 *   dish/index.php?q=nasi      -> ALL dishes, optionally searched by dish or spot name
 * Everyone who is logged in can read. Admins also see Add / Edit / Delete buttons.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/functions.php';
require_login();

$isAdmin = is_admin();
$spot = null;          // set when showing one spot
$spotTags = [];        // dietary tags of that spot
$search = '';          // search text in "all dishes" mode

if (get('spot_id') !== '') {
    // ---------- Mode 1: dishes of one food spot ----------
    $spotId = dish_parse_id(get('spot_id'));
    $spot = $spotId ? dish_find_spot($spotId) : null;

    // Hidden (soft-deleted) spots are only visible to admins.
    if (!$spot || (!$spot['is_active'] && !$isAdmin)) {
        flash('error', 'Food spot not found.');
        redirect('dish/index.php');
    }

    // The spot's dietary tags, e.g. "Vegetarian", "No pork" (Halal is food_spots.halal_status).
    $stmt = db()->prepare(
        'SELECT o.label
         FROM food_spot_dietary fd
         JOIN dietary_options o ON o.dietary_id = fd.dietary_id
         WHERE fd.spot_id = ?
         ORDER BY o.sort_order'
    );
    $stmt->execute([$spot['spot_id']]);
    $spotTags = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = db()->prepare(
        'SELECT d.dish_id, d.dish_name, d.price, d.photo_path, d.description, d.spot_id
         FROM signature_dishes d
         WHERE d.spot_id = ?
         ORDER BY d.dish_name'
    );
    $stmt->execute([$spot['spot_id']]);
    $dishes = $stmt->fetchAll();
} else {
    // ---------- Mode 2: all dishes (with search) ----------
    $search = mb_substr(get('q'), 0, 60); // limit the length of the search text

    $sql = 'SELECT d.dish_id, d.dish_name, d.price, d.photo_path, d.description, d.spot_id,
                   s.name AS spot_name, s.is_active AS spot_is_active
            FROM signature_dishes d
            JOIN food_spots s ON s.spot_id = d.spot_id
            WHERE 1 = 1';
    $params = [];

    if (!$isAdmin) {
        $sql .= ' AND s.is_active = TRUE'; // normal users never see hidden spots
    }
    if ($search !== '') {
        // ILIKE = case-insensitive LIKE. Escape % and _ so they are searched as normal characters.
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
        $sql .= ' AND (d.dish_name ILIKE ? OR s.name ILIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY s.name, d.dish_name LIMIT 200';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $dishes = $stmt->fetchAll();
}

// ---------- Page ----------
$pageTitle = $spot ? $spot['name'] : 'Signature dishes';
$eyebrow = $spot ? 'Signature dishes' : 'Must-try food';
$backUrl = $spot ? 'foodspot/view.php?id=' . $spot['spot_id'] : 'foodspot/index.php';
$extraCss = ['assets/css/dish.css'];
require __DIR__ . '/../includes/header.php';
?>

<?php if ($spot): ?>
    <!-- About the spot: cuisine, halal status, dietary tags -->
    <section class="card card--peach dish-spot">
        <p class="dish-spot__cuisine"><?= e($spot['cuisine_name']) ?></p>
        <div class="dish-tags">
            <span class="pill <?= in_array($spot['halal_status'], ['non_halal', 'unknown'], true) ? 'pill--neutral' : 'pill--ready' ?>">
                <?= e(dish_halal_label($spot['halal_status'])) ?>
            </span>
            <?php foreach ($spotTags as $tag): ?>
                <span class="pill pill--choosing"><?= e($tag) ?></span>
            <?php endforeach; ?>
            <?php if (!$spot['is_active']): ?>
                <span class="pill pill--neutral">Hidden spot</span>
            <?php endif; ?>
        </div>
        <a href="<?= e(url('foodspot/view.php?id=' . $spot['spot_id'])) ?>">View food spot details &rsaquo;</a>
    </section>

    <div class="section-head">
        <h2>Dishes</h2>
        <span class="muted"><?= count($dishes) ?> <?= count($dishes) === 1 ? 'dish' : 'dishes' ?></span>
    </div>

    <?php if ($isAdmin): ?>
        <a class="btn btn--accent btn--block dish-add" href="<?= e(url('dish/create.php?spot_id=' . $spot['spot_id'])) ?>">+ Add dish</a>
    <?php endif; ?>
<?php else: ?>
    <!-- Search all dishes (GET form, so the result can be bookmarked / shared) -->
    <form method="get" class="dish-search" role="search">
        <label for="q" class="dish-search__label">Search dishes or food spots</label>
        <div class="dish-search__row">
            <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" maxlength="60" placeholder="e.g. nasi lemak">
            <button type="submit" class="btn btn--primary">Search</button>
        </div>
    </form>
    <p class="muted">
        <?= count($dishes) ?> <?= count($dishes) === 1 ? 'dish' : 'dishes' ?>
        <?= $search !== '' ? 'matching "' . e($search) . '"' : '' ?>
        <?php if ($search !== ''): ?> &middot; <a href="<?= e(url('dish/index.php')) ?>">Clear</a><?php endif; ?>
    </p>
    <?php if ($isAdmin): ?>
        <p class="muted">To add a dish, open a food spot first.</p>
    <?php endif; ?>
<?php endif; ?>

<?php if (!$dishes): ?>
    <div class="card text-center">
        <p class="dish-empty__icon" aria-hidden="true">&#127858;</p>
        <p class="muted"><?= $spot ? 'No signature dishes yet.' : 'No dishes found.' ?></p>
    </div>
<?php endif; ?>

<ul class="list dish-list">
    <?php foreach ($dishes as $dish): ?>
        <li class="card dish-card">
            <?php if ($dish['photo_path']): ?>
                <img class="dish-card__photo" src="<?= e(url($dish['photo_path'])) ?>" alt="<?= e($dish['dish_name']) ?>" loading="lazy">
            <?php else: ?>
                <span class="dish-card__photo dish-card__photo--empty" aria-hidden="true">&#127836;</span>
            <?php endif; ?>

            <div class="dish-card__body">
                <div class="dish-card__head">
                    <strong class="dish-card__name"><?= e($dish['dish_name']) ?></strong>
                    <span class="dish-card__price"><?= e(dish_price($dish['price'])) ?></span>
                </div>
                <?php if (!$spot): ?>
                    <a class="dish-card__spot" href="<?= e(url('dish/index.php?spot_id=' . $dish['spot_id'])) ?>">
                        <?= e($dish['spot_name']) ?><?= $dish['spot_is_active'] ? '' : ' (hidden)' ?>
                    </a>
                <?php endif; ?>
                <?php if ($dish['description']): ?>
                    <p class="dish-card__desc muted"><?= e($dish['description']) ?></p>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                    <div class="dish-card__actions">
                        <a class="link-button" href="<?= e(url('dish/edit.php?id=' . $dish['dish_id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('dish/delete.php')) ?>"
                              onsubmit="return confirm('Delete this dish? This cannot be undone.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="dish_id" value="<?= (int) $dish['dish_id'] ?>">
                            <button type="submit" class="link-button dish-card__delete">Delete</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ul>

<?php require __DIR__ . '/../includes/footer.php'; ?>

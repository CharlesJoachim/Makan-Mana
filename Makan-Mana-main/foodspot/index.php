<?php
/*
 * foodspot/index.php  -  Module B1 Food Spot: READ (list + search + filters)
 * -------------------------------------------------------------------------
 * Every logged-in user can browse. Filters come from the URL (GET), e.g.
 *   foodspot/index.php?q=nasi&cuisine=1&price=1&halal=halal&tags[]=2
 * so a filtered list can be bookmarked or shared.
 *
 * Each card shows the average rating from the food_spot_ratings view
 * (calculated from Module C's visit_reviews) and "Open now" / "Closed".
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/_form.php';
require_login();

$cuisines = foodspot_cuisines();
$dietaryTags = foodspot_dietary_tags();

// ---- 1. Read the filters. Invalid values are simply ignored. ----
$q = mb_substr(get('q'), 0, 100);

$cuisine = filter_var(get('cuisine'), FILTER_VALIDATE_INT);
if (!isset($cuisines[$cuisine])) {
    $cuisine = null;
}

$price = filter_var(get('price'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]);
if ($price === false) {
    $price = null;
}

// halal: '' = any, 'halal' = certified or Muslim friendly, 'certified' = JAKIM only
$halal = in_array(get('halal'), ['halal', 'certified'], true) ? get('halal') : '';

$tags = [];
if (isset($_GET['tags']) && is_array($_GET['tags'])) {
    foreach ($_GET['tags'] as $id) {
        if (is_string($id) && ctype_digit($id) && isset($dietaryTags[(int) $id])) {
            $tags[] = (int) $id;
        }
    }
    $tags = array_values(array_unique($tags));
}

$filtersUsed = $q !== '' || $cuisine !== null || $price !== null || $halal !== '' || $tags;

// ---- 2. Build the query step by step (values always go in $params). ----
$sql = "SELECT f.spot_id, f.name, f.price_range, f.halal_status, f.address, f.photo_path, f.is_active,
               c.name AS cuisine, r.avg_rating, COALESCE(r.review_count, 0) AS review_count,
               (SELECT string_agg(d.label, ', ' ORDER BY d.sort_order)
                  FROM food_spot_dietary fd JOIN dietary_options d ON d.dietary_id = fd.dietary_id
                 WHERE fd.spot_id = f.spot_id) AS tag_labels
        FROM food_spots f
        JOIN cuisines c ON c.cuisine_id = f.cuisine_id
        LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
        WHERE 1 = 1";
$params = [];

if (!is_admin()) {
    $sql .= ' AND f.is_active';        // hidden spots are only listed for admins
}
if ($q !== '') {
    // Escape % and _ so they are searched literally, then search anywhere in the name.
    $sql .= " AND f.name ILIKE ? ESCAPE '\\'";
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($cuisine !== null) {
    $sql .= ' AND f.cuisine_id = ?';
    $params[] = $cuisine;
}
if ($price !== null) {
    $sql .= ' AND f.price_range = ?';
    $params[] = $price;
}
if ($halal === 'halal') {
    $sql .= " AND f.halal_status IN ('halal_certified', 'muslim_friendly')";
} elseif ($halal === 'certified') {
    $sql .= " AND f.halal_status = 'halal_certified'";
}
if ($tags) {
    // The spot must have ALL ticked tags: count its matching tags.
    $placeholders = implode(', ', array_fill(0, count($tags), '?'));
    $sql .= " AND f.spot_id IN (SELECT spot_id FROM food_spot_dietary
                                WHERE dietary_id IN ($placeholders)
                                GROUP BY spot_id HAVING COUNT(*) = ?)";
    $params = array_merge($params, $tags, [count($tags)]);
}
$sql .= ' ORDER BY f.is_active DESC, f.name';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$spots = $stmt->fetchAll();

// ---- 3. Opening hours of the listed spots (one query) for "Open now". ----
$hoursBySpot = [];
if ($spots) {
    $ids = array_column($spots, 'spot_id');
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT spot_id, day_of_week, open_time, close_time FROM opening_hours WHERE spot_id IN ($placeholders)");
    $stmt->execute($ids);
    $rowsBySpot = [];
    foreach ($stmt->fetchAll() as $row) {
        $rowsBySpot[(int) $row['spot_id']][] = $row;
    }
    foreach ($rowsBySpot as $id => $rows) {
        $hoursBySpot[$id] = foodspot_hours_by_day($rows);
    }
}

$pageTitle = 'Food Spots';
$eyebrow = 'Where to eat';
$backUrl = 'home.php';
$extraCss = ['assets/css/foodspot.css'];
require __DIR__ . '/../includes/header.php';
?>

<div class="fs-actions">
    <a class="btn btn--secondary" href="<?= e(url('foodspot/map.php')) ?>">&#128506; Map view</a>
    <?php if (is_admin()): ?>
        <a class="btn btn--accent" href="<?= e(url('foodspot/create.php')) ?>">+ Add spot</a>
    <?php endif; ?>
</div>

<!-- Search + filters (GET form, so the URL keeps the filters) -->
<form method="get" class="card card--peach fs-filters">
    <div class="field">
        <label for="q">Search by name</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="e.g. nasi lemak" value="<?= e($q) ?>">
    </div>

    <details <?= $filtersUsed ? 'open' : '' ?>>
        <summary>More filters</summary>

        <div class="grid-2 fs-filters__selects">
            <div class="field">
                <label for="cuisine">Cuisine</label>
                <select class="input" id="cuisine" name="cuisine">
                    <option value="">Any</option>
                    <?php foreach ($cuisines as $id => $name): ?>
                        <option value="<?= $id ?>" <?= $cuisine === $id ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="price">Price</label>
                <select class="input" id="price" name="price">
                    <option value="">Any</option>
                    <?php foreach ([1, 2, 3] as $range): ?>
                        <option value="<?= $range ?>" <?= $price === $range ? 'selected' : '' ?>><?= e(price_label($range)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="field">
            <label for="halal">Halal</label>
            <select class="input" id="halal" name="halal">
                <option value="">Any</option>
                <option value="halal" <?= $halal === 'halal' ? 'selected' : '' ?>>Halal certified or Muslim friendly</option>
                <option value="certified" <?= $halal === 'certified' ? 'selected' : '' ?>>Halal certified only</option>
            </select>
        </div>

        <p class="fs-filters__label">Dietary tags (must have all)</p>
        <div class="chip-group">
            <?php foreach ($dietaryTags as $id => $label): ?>
                <label class="chip">
                    <input type="checkbox" name="tags[]" value="<?= $id ?>" <?= in_array($id, $tags, true) ? 'checked' : '' ?>>
                    <span><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </details>

    <div class="button-row">
        <a class="btn btn--secondary" href="<?= e(url('foodspot/index.php')) ?>">Clear</a>
        <button type="submit" class="btn btn--primary fs-btn-white">Search</button>
    </div>
</form>

<p class="muted"><?= count($spots) ?> spot<?= count($spots) === 1 ? '' : 's' ?> found</p>

<?php if (!$spots): ?>
    <div class="card text-center">
        <p><strong>No food spots match.</strong></p>
        <p class="muted">Try fewer filters.</p>
    </div>
<?php endif; ?>

<ul class="list fs-list">
    <?php foreach ($spots as $spot): ?>
        <?php $isOpen = foodspot_is_open_now($hoursBySpot[(int) $spot['spot_id']] ?? []); ?>
        <li>
            <a class="fs-card" href="<?= e(url('foodspot/view.php?id=' . $spot['spot_id'])) ?>">
                <?php if ($spot['photo_path']): ?>
                    <img class="fs-card__photo" src="<?= e(url($spot['photo_path'])) ?>" alt="" loading="lazy">
                <?php else: ?>
                    <span class="fs-card__photo fs-card__photo--empty" aria-hidden="true"><?= spot_emoji($spot['name'], $spot['cuisine'] ?? '') ?></span>
                <?php endif; ?>

                <span class="fs-card__body">
                    <strong class="fs-card__name"><?= e($spot['name']) ?></strong>
                    <span class="muted"><?= e($spot['cuisine']) ?> &middot; <?= e(str_repeat('$', (int) $spot['price_range'])) ?> &middot; <?= e(foodspot_halal_label($spot['halal_status'])) ?></span>
                    <span class="fs-card__meta">
                        <?php if ($spot['avg_rating'] !== null): ?>
                            <span class="fs-rating">&#9733; <?= e($spot['avg_rating']) ?> <span class="muted">(<?= (int) $spot['review_count'] ?>)</span></span>
                        <?php else: ?>
                            <span class="muted">No reviews yet</span>
                        <?php endif; ?>
                        <?php if (!$spot['is_active']): ?>
                            <span class="pill pill--neutral fs-pill-sm">Hidden</span>
                        <?php elseif ($isOpen): ?>
                            <span class="pill pill--ready fs-pill-sm">Open now</span>
                        <?php else: ?>
                            <span class="pill pill--choosing fs-pill-sm">Closed</span>
                        <?php endif; ?>
                    </span>
                    <?php if ($spot['tag_labels']): ?>
                        <span class="fs-card__tags"><?= e($spot['tag_labels']) ?></span>
                    <?php endif; ?>
                </span>
                <span class="list-row__chevron" aria-hidden="true">&#8250;</span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php require __DIR__ . '/../includes/footer.php'; ?>

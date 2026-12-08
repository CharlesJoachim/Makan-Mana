<?php
/*
 * foodspot/map.php - Module B (Charles) unique feature: MAP VIEW
 * ----------------------------------------------------------------
 * Shows every active food spot as a marker on a Leaflet + OpenStreetMap map.
 *   - Filters (GET, same idea as the list page):
 *       ?cuisine=3   only one cuisine (cuisines.cuisine_id)
 *       ?halal=1     only halal_certified / muslim_friendly spots
 *       ?price=2     price range up to 2 ($ and $$)
 *   - Click a marker -> popup with name, cuisine, price, halal badge,
 *     average rating and a link to foodspot/view.php?id=...
 *   - The map is centred on TAR UMT Johor Branch, Segamat.
 *   - "Locate me" button uses the browser's geolocation (optional).
 *   - ?spot_id=12 (from "See on our map" on foodspot/view.php) zooms in on
 *     that one spot, opens its popup and highlights its marker. It must be
 *     an active spot; otherwise it is ignored and the normal overview shows.
 *
 * Leaflet itself is stored in assets/vendor/leaflet/ so the page works
 * offline. Only the map tiles (the background picture) need internet;
 * if they fail, assets/js/map.js shows a friendly message and the
 * markers + the list under the map still work.
 *
 * CRUD: this page is a READ of food_spots (+ cuisines, food_spot_ratings).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

// TAR UMT Johor Branch campus, Jalan Segamat/Labis, 85000 Segamat.
// Source: OpenStreetMap way 369629292 (centre of the campus outline),
// https://www.openstreetmap.org/way/369629292
// The official site (johor.tarc.edu.my/about-us) says the campus is south of
// Segamat, about 20 minutes' drive from town. Most food spots are in Segamat
// town, so they are roughly 6-12 km away (each popup shows the distance).
const CAMPUS_LAT = 2.463107;
const CAMPUS_LNG = 102.900577;

// ---------------------------------------------------------------------
// 1. Read + validate the filters from the URL (?cuisine=&halal=&price=)
// ---------------------------------------------------------------------

// Cuisine list for the dropdown (also used to check the ?cuisine= value).
$cuisines = db()->query('SELECT cuisine_id, name FROM cuisines ORDER BY name')->fetchAll();
$cuisineIds = array_map('intval', array_column($cuisines, 'cuisine_id'));

$errors = [];
$filterCuisine = null; // null = all cuisines
$filterHalal = false;  // false = show halal and non-halal
$filterPrice = null;   // null = any price

// An empty value ('') means "no filter"; the validate_* helpers skip it.
// A bad value (e.g. ?price=9) shows an error and that filter is ignored.

// Cuisine: must be a whole number AND one of the cuisine ids above.
$cuisineInput = get('cuisine');
validate_int_range($errors, 'cuisine', $cuisineInput, 'Cuisine', 1, 32767);
if ($cuisineInput !== '' && !isset($errors['cuisine'])) {
    validate_in($errors, 'cuisine', (int) $cuisineInput, 'cuisine', $cuisineIds);
}
if ($cuisineInput !== '' && !isset($errors['cuisine'])) {
    $filterCuisine = (int) $cuisineInput;
}

// Halal: the checkbox sends "1" when ticked, nothing when not ticked.
validate_in($errors, 'halal', get('halal'), 'halal option', ['1']);
$filterHalal = get('halal') === '1';

// Price: 1, 2 or 3 (show spots up to this price).
validate_int_range($errors, 'price', get('price'), 'Price', 1, 3);
if (get('price') !== '' && !isset($errors['price'])) {
    $filterPrice = (int) get('price');
}

// ---------------------------------------------------------------------
// 2. Load the spots (prepared statement, filters only added when used)
// ---------------------------------------------------------------------
$sql = 'SELECT f.spot_id, f.name, f.price_range, f.halal_status,
               f.latitude, f.longitude, c.name AS cuisine,
               r.avg_rating, r.review_count
        FROM food_spots f
        JOIN cuisines c ON c.cuisine_id = f.cuisine_id
        LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
        WHERE f.is_active';
$params = [];

if ($filterCuisine !== null) {
    $sql .= ' AND f.cuisine_id = ?';
    $params[] = $filterCuisine;
}
if ($filterHalal) {
    $sql .= " AND f.halal_status IN ('halal_certified', 'muslim_friendly')";
}
if ($filterPrice !== null) {
    $sql .= ' AND f.price_range <= ?';
    $params[] = $filterPrice;
}
$sql .= ' ORDER BY f.name';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$spots = $stmt->fetchAll();

// ---------------------------------------------------------------------
// 2b. Optional ?spot_id= : focus the map on one spot
// ---------------------------------------------------------------------
$focusSpot = null;   // the spot row to zoom in on (null = normal overview)
$focusNotice = '';
$spotIdInput = get('spot_id');
if ($spotIdInput !== '') {
    $spotId = ctype_digit($spotIdInput) && strlen($spotIdInput) <= 9 ? (int) $spotIdInput : 0;
    if ($spotId > 0) {
        $focusStmt = db()->prepare(
            'SELECT f.spot_id, f.name, f.price_range, f.halal_status,
                    f.latitude, f.longitude, c.name AS cuisine,
                    r.avg_rating, r.review_count
             FROM food_spots f
             JOIN cuisines c ON c.cuisine_id = f.cuisine_id
             LEFT JOIN food_spot_ratings r ON r.spot_id = f.spot_id
             WHERE f.is_active AND f.spot_id = ?'
        );
        $focusStmt->execute([$spotId]);
        $focusSpot = $focusStmt->fetch() ?: null;
    }
    if ($focusSpot === null) {
        $focusNotice = 'That food spot could not be found, so all spots are shown instead.';
    } elseif (!in_array((int) $focusSpot['spot_id'], array_map('intval', array_column($spots, 'spot_id')), true)) {
        // The filters would hide it, but the user asked for this spot: show it anyway.
        $spots[] = $focusSpot;
    }
}

// "Show all spots" = this page with the same filters but without spot_id.
$showAllUrl = url('foodspot/map.php' . (($q = http_build_query(array_filter([
    'cuisine' => $filterCuisine,
    'halal'   => $filterHalal ? '1' : null,
    'price'   => $filterPrice,
], fn($v) => $v !== null))) !== '' ? '?' . $q : ''));

// Text shown for each halal_status value (and the pill colour class).
$halalLabels = [
    'halal_certified' => ['Halal certified', 'pill--ready'],
    'muslim_friendly' => ['Muslim friendly', 'pill--choosing'],
    'non_halal'       => ['Non-halal',       'pill--neutral'],
    'unknown'         => ['Halal: unverified', 'pill--neutral'],
];

// ---------------------------------------------------------------------
// 3. Prepare the data for JavaScript (map.js reads it as JSON)
// ---------------------------------------------------------------------
$markers = [];
foreach ($spots as $s) {
    $markers[] = [
        'id'          => (int) $s['spot_id'],
        'name'        => $s['name'],
        'cuisine'     => $s['cuisine'],
        'price'       => price_label((int) $s['price_range']),
        'halal'       => $halalLabels[$s['halal_status']][0] ?? $s['halal_status'],
        'halalClass'  => $halalLabels[$s['halal_status']][1] ?? 'pill--neutral',
        'rating'      => $s['avg_rating'] !== null ? (float) $s['avg_rating'] : null,
        'reviews'     => (int) ($s['review_count'] ?? 0),
        'lat'         => (float) $s['latitude'],
        'lng'         => (float) $s['longitude'],
        'url'         => url('foodspot/view.php?id=' . (int) $s['spot_id']),
    ];
}

$mapData = [
    'campus'  => ['lat' => CAMPUS_LAT, 'lng' => CAMPUS_LNG, 'name' => 'TAR UMT Johor Branch'],
    'spots'   => $markers,
    'focusId' => $focusSpot !== null ? (int) $focusSpot['spot_id'] : null,
];

// JSON_HEX_* makes the JSON safe to put inside a <script> tag (no "</script>" tricks).
$mapJson = json_encode($mapData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

// ---------------------------------------------------------------------
// 4. Page
// ---------------------------------------------------------------------
$pageTitle = 'Food Spot Map';
$eyebrow = 'Food spots';
$backUrl = 'foodspot/index.php';
$extraCss = ['assets/vendor/leaflet/leaflet.css', 'assets/css/map.css'];
$extraJs = ['assets/vendor/leaflet/leaflet.js', 'assets/js/map.js'];
require __DIR__ . '/../includes/header.php';
?>

<!-- Filters: a normal GET form, so it works without JavaScript too. -->
<form class="card card--peach map-filters" method="get" action="<?= e(url('foodspot/map.php')) ?>">
    <?php if ($focusSpot !== null): ?>
        <input type="hidden" name="spot_id" value="<?= (int) $focusSpot['spot_id'] ?>">
    <?php endif; ?>
    <div class="map-filters__row">
        <div class="field">
            <label for="cuisine">Cuisine</label>
            <select class="input" id="cuisine" name="cuisine">
                <option value="">All cuisines</option>
                <?php foreach ($cuisines as $c): ?>
                    <option value="<?= (int) $c['cuisine_id'] ?>"<?= $filterCuisine === (int) $c['cuisine_id'] ? ' selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'cuisine') ?>
        </div>

        <div class="field">
            <label for="price">Max price</label>
            <select class="input" id="price" name="price">
                <option value="">Any price</option>
                <?php for ($p = 1; $p <= 3; $p++): ?>
                    <option value="<?= $p ?>"<?= $filterPrice === $p ? ' selected' : '' ?>><?= e(price_label($p)) ?></option>
                <?php endfor; ?>
            </select>
            <?= field_error($errors, 'price') ?>
        </div>
    </div>

    <div class="chip-group">
        <label class="chip">
            <input type="checkbox" name="halal" value="1"<?= $filterHalal ? ' checked' : '' ?>>
            <span>Halal only</span>
        </label>
    </div>
    <?= field_error($errors, 'halal') ?>

    <div class="map-filters__actions">
        <button type="submit" class="btn btn--accent">Apply filters</button>
        <a class="link-button" href="<?= e(url('foodspot/map.php')) ?>">Clear</a>
    </div>
</form>

<div class="section-head">
    <h2><?= count($spots) ?> spot<?= count($spots) === 1 ? '' : 's' ?> on the map</h2>
    <a href="<?= e(url('foodspot/index.php')) ?>">List view</a>
</div>

<?php if ($focusNotice !== ''): ?>
    <p class="map-notice map-notice--top"><?= e($focusNotice) ?></p>
<?php elseif ($focusSpot !== null): ?>
    <p class="map-focus">
        <span>&#128205; Showing <strong><?= e($focusSpot['name']) ?></strong></span>
        <a href="<?= e($showAllUrl) ?>">Show all spots</a>
    </p>
<?php endif; ?>

<!-- The map. map.js fills this box; the JSON below holds the markers. -->
<div class="map-wrap">
    <div id="spot-map" class="map-box" role="region" aria-label="Map of food spots"></div>
    <div class="map-controls">
        <button type="button" class="map-btn" id="map-campus">&#127979; Campus</button>
        <button type="button" class="map-btn" id="map-locate">&#128205; Locate me</button>
    </div>
    <p class="map-notice" id="map-notice" hidden></p>
</div>
<script type="application/json" id="map-data"><?= $mapJson ?></script>

<?php if (!$spots): ?>
    <p class="muted text-center">No food spots match these filters. Try clearing them.</p>
<?php else: ?>
    <!-- Plain list under the map: still useful when the map tiles cannot load. -->
    <ul class="list map-list">
        <?php foreach ($spots as $s): ?>
            <?php [$halalText, $halalClass] = $halalLabels[$s['halal_status']] ?? [$s['halal_status'], 'pill--neutral']; ?>
            <li>
                <a class="list-row" href="<?= e(url('foodspot/view.php?id=' . (int) $s['spot_id'])) ?>">
                    <span class="member-row__text">
                        <strong><?= e($s['name']) ?></strong>
                        <span class="muted">
                            <?= e($s['cuisine']) ?> &middot; <?= e(price_label((int) $s['price_range'])) ?>
                            &middot; <?= $s['avg_rating'] !== null ? '&#9733; ' . e($s['avg_rating']) : 'No reviews yet' ?>
                        </span>
                    </span>
                    <span class="pill <?= e($halalClass) ?>"><?= e($halalText) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

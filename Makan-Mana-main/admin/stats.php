<?php
/*
 * admin/stats.php  -  Admin report: app statistics (admin only, READ ONLY)
 * ------------------------------------------------------------------------
 * One page that summarises how the app is being used (the "reports" part
 * of the assignment). It only runs SELECT queries - nothing is changed.
 *
 * Sections:
 *   1. KPI tiles            users, groups, sessions, matches, reviews, active spots
 *   2. Match rate           real matches / decided sessions (+ wheel picks, no match)
 *   3. Most right-swiped    top 10 food spots by number of right swipes
 *   4. Highest rated        top 10 spots from the food_spot_ratings view
 *   5. Sessions per day     new sessions in the last 14 days (Malaysia time)
 *   6. Cuisine popularity   right swipes per cuisine
 *
 * Charts are drawn by assets/js/stats.js as inline SVG (no chart library / CDN).
 * Every chart has a normal HTML table underneath with the same numbers, so the
 * data is readable without JavaScript and by screen readers.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();                         // role check: only admins see the report

// ---------- 1. KPI tiles (one query, several sub-selects) ----------
$kpi = db()->query(
    "SELECT (SELECT COUNT(*) FROM users)                          AS users,
            (SELECT COUNT(*) FROM friend_groups)                  AS groups,
            (SELECT COUNT(*) FROM swipe_sessions)                 AS sessions,
            (SELECT COUNT(*) FROM visit_reviews)                  AS reviews,
            (SELECT COUNT(*) FROM food_spots WHERE is_active)     AS spots"
)->fetch();

// ---------- 2. Match rate ----------
// status 'matched' is set by the match engine OR by Spin the Wheel.
// A REAL match = every participant swiped right on the chosen spot
// (same rule as home.php and session/match.php).
$m = db()->query(
    "SELECT COUNT(*) FILTER (WHERE s.status IN ('matched', 'no_match')) AS decided,
            COUNT(*) FILTER (WHERE s.status = 'no_match')                AS no_match,
            COUNT(*) FILTER (WHERE s.status = 'matched')                 AS matched,
            COUNT(*) FILTER (
                WHERE s.status = 'matched'
                  AND (SELECT COUNT(*) FROM swipes w
                       WHERE w.session_id = s.session_id
                         AND w.spot_id = s.matched_spot_id
                         AND w.direction = 'right')
                    = (SELECT COUNT(*) FROM session_participants p
                       WHERE p.session_id = s.session_id)
            ) AS real_matches
     FROM swipe_sessions s"
)->fetch();
$decided     = (int) $m['decided'];
$realMatches = (int) $m['real_matches'];
$wheelPicks  = (int) $m['matched'] - $realMatches;
$noMatch     = (int) $m['no_match'];
$matchRate   = $decided > 0 ? round($realMatches * 100 / $decided) : null; // null = nothing decided yet

// ---------- 3. Top 10 most right-swiped spots ----------
$topSwiped = db()->query(
    "SELECT f.spot_id, f.name,
            COUNT(*) FILTER (WHERE w.direction = 'right') AS right_swipes,
            COUNT(*)                                      AS total_swipes
     FROM swipes w
     JOIN food_spots f ON f.spot_id = w.spot_id
     GROUP BY f.spot_id, f.name
     HAVING COUNT(*) FILTER (WHERE w.direction = 'right') > 0
     ORDER BY right_swipes DESC, total_swipes ASC, f.name
     LIMIT 10"
)->fetchAll();

// ---------- 4. Highest rated spots (food_spot_ratings view = AVG per spot) ----------
$topRated = db()->query(
    'SELECT f.spot_id, f.name, r.avg_rating, r.review_count
     FROM food_spot_ratings r
     JOIN food_spots f ON f.spot_id = r.spot_id
     ORDER BY r.avg_rating DESC, r.review_count DESC, f.name
     LIMIT 10'
)->fetchAll();

// ---------- 5. Sessions per day, last 14 days ----------
// generate_series makes one row per day so days with 0 sessions still appear.
// db() sets the time zone to Asia/Kuala_Lumpur, so ::date is a Malaysian date.
$perDay = db()->query(
    "SELECT d::date AS day, COUNT(s.session_id) AS sessions
     FROM generate_series(CURRENT_DATE - 13, CURRENT_DATE, INTERVAL '1 day') AS d
     LEFT JOIN swipe_sessions s ON s.created_at::date = d::date
     GROUP BY d
     ORDER BY d"
)->fetchAll();

// ---------- 6. Cuisine popularity (right swipes per cuisine, all cuisines) ----------
$cuisines = db()->query(
    "SELECT c.name,
            COUNT(w.swipe_id)          AS right_swipes,
            COUNT(DISTINCT f.spot_id)  AS spots
     FROM cuisines c
     LEFT JOIN food_spots f ON f.cuisine_id = c.cuisine_id
     LEFT JOIN swipes w     ON w.spot_id = f.spot_id AND w.direction = 'right'
     GROUP BY c.cuisine_id, c.name
     ORDER BY right_swipes DESC, c.name"
)->fetchAll();

// ---------- Data for the charts (read by assets/js/stats.js) ----------
$chartData = [
    'swiped' => array_map(fn ($r) => ['label' => $r['name'], 'value' => (int) $r['right_swipes']], $topSwiped),
    'rated'  => array_map(fn ($r) => ['label' => $r['name'], 'value' => (float) $r['avg_rating']], $topRated),
    'perDay' => array_map(fn ($r) => [
        'label' => date('j M', strtotime($r['day'])),
        'value' => (int) $r['sessions'],
    ], $perDay),
    'cuisine' => array_map(fn ($r) => ['label' => $r['name'], 'value' => (int) $r['right_swipes']], $cuisines),
];
$chartJson = json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$kpiTiles = [
    ['Users',      (int) $kpi['users'],    '&#128100;'],
    ['Groups',     (int) $kpi['groups'],   '&#128101;'],
    ['Sessions',   (int) $kpi['sessions'], '&#128293;'],
    ['Matches',    $realMatches,           '&#10084;&#65039;'],
    ['Reviews',    (int) $kpi['reviews'],  '&#11088;'],
    ['Food spots', (int) $kpi['spots'],    '&#127836;'],
];
$totalPerDay = array_sum(array_column($chartData['perDay'], 'value'));

// ---------- Page ----------
$pageTitle = 'App statistics';
$eyebrow   = 'Admin report';
$backUrl   = 'home.php';
$extraCss  = ['assets/css/stats.css'];
$extraJs   = ['assets/js/stats.js'];
require __DIR__ . '/../includes/header.php';
?>

<p class="lead">How Makan Mana? is being used. Read-only, live from the database.</p>

<!-- 1. KPI tiles -->
<section aria-labelledby="kpi-title">
    <h2 id="kpi-title" class="stats-sr">Totals</h2>
    <ul class="kpi-grid">
        <?php foreach ($kpiTiles as [$label, $value, $icon]): ?>
            <li class="kpi">
                <span class="kpi__icon" aria-hidden="true"><?= $icon ?></span>
                <span class="kpi__value"><?= number_format($value) ?></span>
                <span class="kpi__label"><?= e($label) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="muted stats-note">Matches = sessions where everyone swiped right on the same spot.</p>
</section>

<!-- 2. Match rate -->
<section class="card stats-card" aria-labelledby="rate-title">
    <h2 id="rate-title">Match rate</h2>
    <?php if ($matchRate === null): ?>
        <p class="muted">No session has finished yet.</p>
    <?php else: ?>
        <p class="stats-hero"><strong><?= $matchRate ?>%</strong>
            <span class="muted">of decided sessions ended in a real match</span></p>
        <div class="meter" role="img" aria-label="Match rate <?= $matchRate ?> percent">
            <span class="meter__fill" style="width: <?= $matchRate ?>%"></span>
        </div>
    <?php endif; ?>
    <table class="stats-table">
        <caption class="stats-sr">Outcome of decided sessions</caption>
        <thead><tr><th scope="col">Outcome</th><th scope="col" class="num">Sessions</th></tr></thead>
        <tbody>
            <tr><th scope="row">Real match (everyone said yes)</th><td class="num"><?= $realMatches ?></td></tr>
            <tr><th scope="row">Picked by Spin the Wheel</th><td class="num"><?= $wheelPicks ?></td></tr>
            <tr><th scope="row">No match</th><td class="num"><?= $noMatch ?></td></tr>
        </tbody>
        <tfoot><tr><th scope="row">Decided sessions</th><td class="num"><?= $decided ?></td></tr></tfoot>
    </table>
</section>

<!-- 3. Most right-swiped spots -->
<section class="card stats-card" aria-labelledby="swiped-title">
    <h2 id="swiped-title">Most right-swiped spots</h2>
    <p class="muted stats-sub">Top 10 by number of &ldquo;yes&rdquo; swipes</p>
    <?php if (!$topSwiped): ?>
        <p class="muted">No right swipes yet.</p>
    <?php else: ?>
        <div class="chart" data-chart="swiped" data-kind="hbar" data-unit="right swipes" aria-hidden="true"></div>
        <table class="stats-table">
            <caption class="stats-sr">Most right-swiped spots</caption>
            <thead><tr><th scope="col">#</th><th scope="col">Spot</th><th scope="col" class="num">Right</th><th scope="col" class="num">All swipes</th></tr></thead>
            <tbody>
                <?php foreach ($topSwiped as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <th scope="row"><a href="<?= e(url('foodspot/view.php?id=' . (int) $r['spot_id'])) ?>"><?= e($r['name']) ?></a></th>
                        <td class="num"><?= (int) $r['right_swipes'] ?></td>
                        <td class="num"><?= (int) $r['total_swipes'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- 4. Highest rated spots -->
<section class="card stats-card" aria-labelledby="rated-title">
    <h2 id="rated-title">Highest rated spots</h2>
    <p class="muted stats-sub">Average visit review rating (out of 5)</p>
    <?php if (!$topRated): ?>
        <p class="muted">No reviews yet.</p>
    <?php else: ?>
        <div class="chart" data-chart="rated" data-kind="hbar" data-max="5" data-decimals="1" data-unit="stars" aria-hidden="true"></div>
        <table class="stats-table">
            <caption class="stats-sr">Highest rated spots</caption>
            <thead><tr><th scope="col">#</th><th scope="col">Spot</th><th scope="col" class="num">Avg</th><th scope="col" class="num">Reviews</th></tr></thead>
            <tbody>
                <?php foreach ($topRated as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <th scope="row"><a href="<?= e(url('foodspot/view.php?id=' . (int) $r['spot_id'])) ?>"><?= e($r['name']) ?></a></th>
                        <td class="num"><?= e(number_format((float) $r['avg_rating'], 1)) ?></td>
                        <td class="num"><?= (int) $r['review_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- 5. Sessions per day -->
<section class="card stats-card" aria-labelledby="perday-title">
    <h2 id="perday-title">Sessions per day</h2>
    <p class="muted stats-sub">New sessions in the last 14 days &middot; <?= $totalPerDay ?> in total</p>
    <div class="chart" data-chart="perDay" data-kind="column" data-unit="sessions" aria-hidden="true"></div>
    <details class="stats-details">
        <summary>Show table</summary>
        <table class="stats-table">
            <caption class="stats-sr">Sessions created per day, last 14 days</caption>
            <thead><tr><th scope="col">Day</th><th scope="col" class="num">Sessions</th></tr></thead>
            <tbody>
                <?php foreach ($perDay as $r): ?>
                    <tr>
                        <th scope="row"><?= e(date('D j M', strtotime($r['day']))) ?></th>
                        <td class="num"><?= (int) $r['sessions'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </details>
</section>

<!-- 6. Cuisine popularity -->
<section class="card stats-card" aria-labelledby="cuisine-title">
    <h2 id="cuisine-title">Cuisine popularity</h2>
    <p class="muted stats-sub">Right swipes on spots of each cuisine</p>
    <div class="chart" data-chart="cuisine" data-kind="hbar" data-unit="right swipes" aria-hidden="true"></div>
    <table class="stats-table">
        <caption class="stats-sr">Right swipes per cuisine</caption>
        <thead><tr><th scope="col">Cuisine</th><th scope="col" class="num">Right swipes</th><th scope="col" class="num">Spots</th></tr></thead>
        <tbody>
            <?php foreach ($cuisines as $r): ?>
                <tr>
                    <th scope="row"><?= e($r['name']) ?></th>
                    <td class="num"><?= (int) $r['right_swipes'] ?></td>
                    <td class="num"><?= (int) $r['spots'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<!-- Chart numbers for assets/js/stats.js (same values as the tables above) -->
<script type="application/json" id="stats-data"><?= $chartJson ?></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
/*
 * foodspot/_form.php  -  Module B1 Food Spot (Charles)
 * ----------------------------------------------------
 * Shared code for the food spot pages. It only DEFINES functions
 * (nothing is printed when it is included), so any page can do:
 *
 *     require_once __DIR__ . '/_form.php';
 *
 * What is inside:
 *   1. Lookup lists      foodspot_days(), foodspot_halal_options(), foodspot_cuisines(), foodspot_dietary_tags()
 *   2. Display helpers   foodspot_halal_label(), foodspot_is_open_now(), foodspot_hours_by_day()
 *   3. Form data         foodspot_empty_form(), foodspot_form_from_db(), foodspot_form_from_post()
 *   4. Validation        foodspot_validate()
 *   5. Saving            foodspot_save_children()  (dietary tags + opening hours)
 *   6. The HTML form     foodspot_render_form()    (used by create.php and edit.php)
 *
 * The file name starts with "_" to show it is a part, not a page.
 * Opening it directly in the browser shows nothing.
 */

// ---------------------------------------------------------------------
// 1. Lookup lists
// ---------------------------------------------------------------------

/** Day numbers used in opening_hours.day_of_week (0 = Sunday, same as PHP date('w')). */
function foodspot_days(): array
{
    return [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
            5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday']; // shown Monday first
}

/** Allowed values of food_spots.halal_status (same as the CHECK in the schema). */
function foodspot_halal_options(): array
{
    return [
        'halal_certified' => 'Halal certified (JAKIM)',
        'muslim_friendly' => 'Muslim friendly (no pork, not certified)',
        'non_halal'       => 'Non-halal',
        'unknown'         => 'Unverified (not checked yet)',
    ];
}

/** Short halal text for cards, e.g. "Halal certified". */
function foodspot_halal_label(string $status): string
{
    $labels = ['halal_certified' => 'Halal certified', 'muslim_friendly' => 'Muslim friendly', 'non_halal' => 'Non-halal', 'unknown' => 'Halal: unverified'];
    return $labels[$status] ?? '-';
}

/** All cuisines as [cuisine_id => name], sorted by name. */
function foodspot_cuisines(): array
{
    $rows = db()->query('SELECT cuisine_id, name FROM cuisines ORDER BY name')->fetchAll();
    $list = [];
    foreach ($rows as $row) {
        $list[(int) $row['cuisine_id']] = $row['name'];
    }
    return $list;
}

/**
 * Dietary tags a spot can have, as [dietary_id => label].
 * "Halal" is left out on purpose: halal is stored ONCE in food_spots.halal_status (3NF).
 */
function foodspot_dietary_tags(): array
{
    $rows = db()->query("SELECT dietary_id, label FROM dietary_options WHERE code <> 'halal' ORDER BY sort_order")->fetchAll();
    $list = [];
    foreach ($rows as $row) {
        $list[(int) $row['dietary_id']] = $row['label'];
    }
    return $list;
}

// ---------------------------------------------------------------------
// 2. Display helpers
// ---------------------------------------------------------------------

/**
 * Turn opening_hours rows into [day_of_week => ['open' => '09:00', 'close' => '22:00']].
 * Days with no row are closed.
 */
function foodspot_hours_by_day(array $rows): array
{
    $hours = [];
    foreach ($rows as $row) {
        $hours[(int) $row['day_of_week']] = [
            'open'  => substr($row['open_time'], 0, 5),  // "09:00:00" -> "09:00"
            'close' => substr($row['close_time'], 0, 5),
        ];
    }
    return $hours;
}

/**
 * Is the spot open right now?  $hours comes from foodspot_hours_by_day().
 * A close time EARLIER than the open time means "closes after midnight",
 * e.g. 18:00 - 01:00. So at 00:30 on Tuesday we also check Monday's hours.
 */
function foodspot_is_open_now(array $hours): bool
{
    $today = (int) date('w');            // 0 = Sunday
    $yesterday = ($today + 6) % 7;
    $now = date('H:i');

    if (isset($hours[$today])) {
        $open = $hours[$today]['open'];
        $close = $hours[$today]['close'];
        if ($open < $close && $now >= $open && $now < $close) {
            return true;                 // normal day, e.g. 09:00 - 22:00
        }
        if ($open > $close && $now >= $open) {
            return true;                 // overnight, before midnight part
        }
    }
    // Overnight hours that started yesterday, after midnight part.
    if (isset($hours[$yesterday])) {
        $open = $hours[$yesterday]['open'];
        $close = $hours[$yesterday]['close'];
        if ($open > $close && $now < $close) {
            return true;
        }
    }
    return false;
}

// ---------------------------------------------------------------------
// 3. Form data
// ---------------------------------------------------------------------
// The form works with one array ($form) that has the same keys for
// "new spot", "spot loaded from the database" and "values the admin posted".

/** Blank form for create.php. Every day starts as 10:00 - 22:00. */
function foodspot_empty_form(): array
{
    $hours = [];
    foreach (foodspot_days() as $day => $name) {
        $hours[$day] = ['closed' => false, 'open' => '10:00', 'close' => '22:00', 'overnight' => false];
    }
    return [
        'name' => '', 'cuisine_id' => '', 'price_range' => '', 'halal_status' => '',
        'description' => '', 'address' => '', 'latitude' => '', 'longitude' => '',
        'is_active' => true, 'dietary' => [], 'hours' => $hours,
    ];
}

/** Fill the form from an existing spot (edit.php, first visit). */
function foodspot_form_from_db(array $spot, array $dietaryIds, array $hoursByDay): array
{
    $form = foodspot_empty_form();
    foreach (['name', 'cuisine_id', 'price_range', 'halal_status', 'description', 'address', 'latitude', 'longitude'] as $key) {
        $form[$key] = (string) $spot[$key];
    }
    // NUMERIC(9,6) comes back as "2.507800" - remove the extra zeros for a tidy form.
    $form['latitude'] = rtrim(rtrim($form['latitude'], '0'), '.');
    $form['longitude'] = rtrim(rtrim($form['longitude'], '0'), '.');
    $form['is_active'] = (bool) $spot['is_active'];
    $form['dietary'] = array_map('intval', $dietaryIds);

    foreach (foodspot_days() as $day => $name) {
        if (isset($hoursByDay[$day])) {
            $open = $hoursByDay[$day]['open'];
            $close = $hoursByDay[$day]['close'];
            $form['hours'][$day] = ['closed' => false, 'open' => $open, 'close' => $close, 'overnight' => $close < $open];
        } else {
            $form['hours'][$day]['closed'] = true; // no row = closed that day
        }
    }
    return $form;
}

/** Read the submitted form ($_POST) into the same array shape. */
function foodspot_form_from_post(): array
{
    $form = [
        'name'         => post('name'),
        'cuisine_id'   => post('cuisine_id'),
        'price_range'  => post('price_range'),
        'halal_status' => post('halal_status'),
        'description'  => post('description'),
        'address'      => post('address'),
        'latitude'     => post('latitude'),
        'longitude'    => post('longitude'),
        'is_active'    => isset($_POST['is_active']),
        'dietary'      => [],
        'hours'        => [],
    ];

    // dietary[] = list of ticked tag ids. Keep only whole numbers.
    $dietary = $_POST['dietary'] ?? [];
    if (is_array($dietary)) {
        foreach ($dietary as $id) {
            if (is_string($id) && ctype_digit($id)) {
                $form['dietary'][] = (int) $id;
            }
        }
    }
    $form['dietary'] = array_values(array_unique($form['dietary']));

    // hours[3][open], hours[3][close], hours[3][closed], hours[3][overnight]
    $posted = isset($_POST['hours']) && is_array($_POST['hours']) ? $_POST['hours'] : [];
    foreach (foodspot_days() as $day => $name) {
        $row = isset($posted[$day]) && is_array($posted[$day]) ? $posted[$day] : [];
        $form['hours'][$day] = [
            'closed'    => isset($row['closed']),
            'open'      => isset($row['open']) && is_string($row['open']) ? trim($row['open']) : '',
            'close'     => isset($row['close']) && is_string($row['close']) ? trim($row['close']) : '',
            'overnight' => isset($row['overnight']),
        ];
    }
    return $form;
}

// ---------------------------------------------------------------------
// 4. Validation (server side - never trust the browser)
// ---------------------------------------------------------------------

/**
 * Check every field. Adds messages to $errors (field name => message).
 * $spotId = the spot being edited (null when creating), used for the
 * duplicate name check so a spot does not clash with itself.
 */
function foodspot_validate(array $form, array &$errors, array $cuisines, array $dietaryTags, ?int $spotId = null): void
{
    // Name: required, 2-100 characters (VARCHAR(100)), not used by another spot.
    validate_required($errors, 'name', $form['name'], 'Name');
    validate_length($errors, 'name', $form['name'], 'Name', 2, 100);
    if (!isset($errors['name'])) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM food_spots WHERE LOWER(name) = LOWER(?) AND spot_id <> ?');
        $stmt->execute([$form['name'], $spotId ?? 0]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['name'] = 'Another food spot already has this name.';
        }
    }

    // Cuisine: must be one of the ids in the cuisines table.
    validate_required($errors, 'cuisine_id', $form['cuisine_id'], 'Cuisine');
    validate_in($errors, 'cuisine_id', $form['cuisine_id'], 'cuisine', array_map('strval', array_keys($cuisines)));

    // Price range: whole number 1, 2 or 3.
    validate_required($errors, 'price_range', $form['price_range'], 'Price range');
    validate_int_range($errors, 'price_range', $form['price_range'], 'Price range', 1, 3);

    // Halal status: one of the 3 allowed values.
    validate_required($errors, 'halal_status', $form['halal_status'], 'Halal status');
    validate_in($errors, 'halal_status', $form['halal_status'], 'halal status', array_keys(foodspot_halal_options()));

    // Description: optional, max 300 characters (VARCHAR(300)).
    validate_length($errors, 'description', $form['description'], 'Description', 1, 300);

    // Address: required, 5-200 characters (VARCHAR(200)).
    validate_required($errors, 'address', $form['address'], 'Address');
    validate_length($errors, 'address', $form['address'], 'Address', 5, 200);

    // Latitude / longitude: required numbers in range with at most 6 decimals (NUMERIC(9,6)).
    $coords = ['latitude' => ['Latitude', 90], 'longitude' => ['Longitude', 180]];
    foreach ($coords as $field => [$label, $limit]) {
        validate_required($errors, $field, $form[$field], $label);
        if (!isset($errors[$field]) && !preg_match('/^-?\d{1,3}(\.\d{1,6})?$/', $form[$field])) {
            $errors[$field] = "$label must be a decimal number like 2.507800 (max 6 decimals).";
        }
        validate_decimal($errors, $field, $form[$field], $label, -$limit, $limit);
    }
    // 0, 0 is in the ocean - almost always means the admin forgot to fill it in.
    if (!isset($errors['latitude']) && !isset($errors['longitude'])
        && (float) $form['latitude'] == 0.0 && (float) $form['longitude'] == 0.0) {
        $errors['latitude'] = 'Latitude 0, longitude 0 is in the ocean. Please enter the real location.';
    }

    // Dietary tags: every ticked id must be a real tag (Halal is not allowed here).
    foreach ($form['dietary'] as $id) {
        if (!isset($dietaryTags[$id])) {
            $errors['dietary'] = 'Please choose valid dietary tags only.';
            break;
        }
    }

    // Opening hours: for each open day, both times are needed and must be in order.
    $openDays = 0;
    foreach (foodspot_days() as $day => $dayName) {
        $h = $form['hours'][$day];
        if ($h['closed']) {
            continue; // closed days need no times
        }
        $openDays++;
        $key = "hours_$day";
        if ($h['open'] === '' || $h['close'] === '') {
            $errors[$key] = "$dayName: enter both opening and closing time, or tick Closed.";
            continue;
        }
        validate_time($errors, $key, $h['open'], "$dayName opening time");
        validate_time($errors, $key, $h['close'], "$dayName closing time");
        if (isset($errors[$key])) {
            continue;
        }
        // "HH:MM" strings can be compared directly ("09:00" < "22:00").
        if ($h['open'] === $h['close']) {
            $errors[$key] = "$dayName: opening and closing time cannot be the same.";
        } elseif (!$h['overnight'] && $h['close'] < $h['open']) {
            $errors[$key] = "$dayName: closing time must be after opening time (tick \"Closes after midnight\" for late-night spots).";
        } elseif ($h['overnight'] && $h['close'] > $h['open']) {
            $errors[$key] = "$dayName: \"Closes after midnight\" is ticked, so the closing time must be earlier than the opening time (e.g. 18:00 - 01:00).";
        }
    }
    if ($openDays === 0) {
        $errors['hours'] = 'The spot must be open on at least one day.';
    }
}

// ---------------------------------------------------------------------
// 5. Saving the child tables
// ---------------------------------------------------------------------

/**
 * Replace a spot's dietary tags and opening hours with the form values.
 * Simple approach: delete the old rows, insert the new ones.
 * Call it INSIDE a transaction (create.php / edit.php do that) so a
 * failure never leaves half-saved data.
 */
function foodspot_save_children(int $spotId, array $form): void
{
    $pdo = db();

    $pdo->prepare('DELETE FROM food_spot_dietary WHERE spot_id = ?')->execute([$spotId]);
    $insertTag = $pdo->prepare('INSERT INTO food_spot_dietary (spot_id, dietary_id) VALUES (?, ?)');
    foreach ($form['dietary'] as $dietaryId) {
        $insertTag->execute([$spotId, $dietaryId]);
    }

    $pdo->prepare('DELETE FROM opening_hours WHERE spot_id = ?')->execute([$spotId]);
    $insertHour = $pdo->prepare('INSERT INTO opening_hours (spot_id, day_of_week, open_time, close_time) VALUES (?, ?, ?, ?)');
    foreach ($form['hours'] as $day => $h) {
        if (!$h['closed']) {                 // closed day = no row
            $insertHour->execute([$spotId, $day, $h['open'], $h['close']]);
        }
    }
}

// ---------------------------------------------------------------------
// 6. The HTML form (shared by create.php and edit.php)
// ---------------------------------------------------------------------

/**
 * Print the food spot form.
 *   $form        values to show (see section 3)
 *   $errors      validation messages
 *   $photoPath   current photo (edit only) or null
 *   $submitLabel text on the button
 *   $cancelUrl   where "Cancel" goes
 *   $isEdit      true shows the "Active" switch and "Remove photo"
 */
function foodspot_render_form(array $form, array $errors, array $cuisines, array $dietaryTags,
                              ?string $photoPath, string $submitLabel, string $cancelUrl, bool $isEdit): void
{
    ?>
    <?php if ($errors): ?>
        <div class="flash flash--error" role="alert">Please fix the <?= count($errors) ?> problem(s) below.</div>
    <?php endif; ?>

    <!-- enctype is needed for the photo upload -->
    <form method="post" enctype="multipart/form-data" class="stack" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Name</label>
            <input class="input" id="name" name="name" maxlength="100" required value="<?= e($form['name']) ?>">
            <?= field_error($errors, 'name') ?>
        </div>

        <div class="field">
            <label for="cuisine_id">Cuisine</label>
            <select class="input" id="cuisine_id" name="cuisine_id" required>
                <option value="">Choose a cuisine</option>
                <?php foreach ($cuisines as $id => $cuisineName): ?>
                    <option value="<?= $id ?>" <?= (string) $id === (string) $form['cuisine_id'] ? 'selected' : '' ?>><?= e($cuisineName) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'cuisine_id') ?>
        </div>

        <fieldset class="field fs-fieldset">
            <legend>Price range (per person)</legend>
            <div class="chip-group">
                <?php foreach ([1, 2, 3] as $range): ?>
                    <label class="chip">
                        <input type="radio" name="price_range" value="<?= $range ?>" <?= (string) $range === (string) $form['price_range'] ? 'checked' : '' ?>>
                        <span><?= e(price_label($range)) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?= field_error($errors, 'price_range') ?>
        </fieldset>

        <fieldset class="field fs-fieldset">
            <legend>Halal status</legend>
            <div class="chip-group">
                <?php foreach (foodspot_halal_options() as $value => $label): ?>
                    <label class="chip">
                        <input type="radio" name="halal_status" value="<?= e($value) ?>" <?= $value === $form['halal_status'] ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?= field_error($errors, 'halal_status') ?>
        </fieldset>

        <fieldset class="field fs-fieldset">
            <legend>Dietary tags <span class="muted">(what this spot can cater for)</span></legend>
            <div class="chip-group">
                <?php foreach ($dietaryTags as $id => $label): ?>
                    <label class="chip">
                        <input type="checkbox" name="dietary[]" value="<?= $id ?>" <?= in_array($id, $form['dietary'], true) ? 'checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="muted fs-hint">Halal is set above with Halal status, not as a tag.</p>
            <?= field_error($errors, 'dietary') ?>
        </fieldset>

        <div class="field">
            <label for="description">Short description <span class="muted">(optional)</span></label>
            <textarea class="input" id="description" name="description" maxlength="300"><?= e($form['description']) ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>

        <div class="field">
            <label for="address">Address</label>
            <input class="input" id="address" name="address" maxlength="200" required value="<?= e($form['address']) ?>">
            <?= field_error($errors, 'address') ?>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="latitude">Latitude</label>
                <input class="input" id="latitude" name="latitude" inputmode="decimal" placeholder="2.507800" value="<?= e($form['latitude']) ?>">
                <?= field_error($errors, 'latitude') ?>
            </div>
            <div class="field">
                <label for="longitude">Longitude</label>
                <input class="input" id="longitude" name="longitude" inputmode="decimal" placeholder="102.823500" value="<?= e($form['longitude']) ?>">
                <?= field_error($errors, 'longitude') ?>
            </div>
        </div>
        <p class="muted fs-hint">Tip: in Google Maps, right-click the place and click the numbers to copy them.</p>

        <div class="field">
            <label for="photo">Photo <span class="muted">(optional, JPG / PNG / WEBP, max 2 MB)</span></label>
            <?php if ($photoPath): ?>
                <img class="fs-form-photo" src="<?= e(url($photoPath)) ?>" alt="Current photo">
                <label class="fs-check"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
            <?php endif; ?>
            <input class="input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
            <?= field_error($errors, 'photo') ?>
        </div>

        <fieldset class="field fs-fieldset">
            <legend>Opening hours</legend>
            <?= field_error($errors, 'hours') ?>
            <?php foreach (foodspot_days() as $day => $dayName): $h = $form['hours'][$day]; ?>
                <div class="fs-hours-row">
                    <strong class="fs-hours-row__day"><?= e($dayName) ?></strong>
                    <label class="fs-check"><input type="checkbox" name="hours[<?= $day ?>][closed]" value="1" <?= $h['closed'] ? 'checked' : '' ?>> Closed</label>
                    <div class="fs-hours-row__times">
                        <input class="input" type="time" name="hours[<?= $day ?>][open]" aria-label="<?= e($dayName) ?> opening time" value="<?= e($h['open']) ?>">
                        <span>to</span>
                        <input class="input" type="time" name="hours[<?= $day ?>][close]" aria-label="<?= e($dayName) ?> closing time" value="<?= e($h['close']) ?>">
                    </div>
                    <label class="fs-check"><input type="checkbox" name="hours[<?= $day ?>][overnight]" value="1" <?= $h['overnight'] ? 'checked' : '' ?>> Closes after midnight</label>
                    <?= field_error($errors, "hours_$day") ?>
                </div>
            <?php endforeach; ?>
        </fieldset>

        <?php if ($isEdit): ?>
            <label class="fs-check">
                <input type="checkbox" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>>
                Active (shown in the list, map, wheel and swipe deck)
            </label>
        <?php endif; ?>

        <div class="button-row">
            <a class="btn btn--secondary" href="<?= e(url($cancelUrl)) ?>">Cancel</a>
            <button type="submit" class="btn btn--accent"><?= e($submitLabel) ?></button>
        </div>
    </form>
    <?php
}

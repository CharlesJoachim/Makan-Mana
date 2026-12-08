<?php
/*
 * dish/functions.php - Module B2 (Charles): helpers shared by the dish pages.
 * ---------------------------------------------------------------------------
 * Included by index.php, create.php, edit.php and delete.php AFTER bootstrap.php.
 * Keeping these here means the same rules are used when creating and editing.
 */

// Limits taken from the signature_dishes table (database/migrations/001_schema.sql).
const DISH_NAME_MIN  = 2;
const DISH_NAME_MAX  = 80;        // dish_name VARCHAR(80)
const DISH_DESC_MAX  = 200;       // description VARCHAR(200)
const DISH_PRICE_MAX = 9999.99;   // price NUMERIC(6,2) -> at most 4 digits before the dot

/** Read a whole-number id (e.g. ?id=5) from a string. Returns null when it is not a positive integer. */
function dish_parse_id(string $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/** One food spot (only the columns the dish pages need), or null if it does not exist. */
function dish_find_spot(int $spotId): ?array
{
    $stmt = db()->prepare(
        'SELECT s.spot_id, s.name, s.halal_status, s.is_active, c.name AS cuisine_name
         FROM food_spots s
         JOIN cuisines c ON c.cuisine_id = s.cuisine_id
         WHERE s.spot_id = ?'
    );
    $stmt->execute([$spotId]);
    return $stmt->fetch() ?: null;
}

/** One dish together with the name of its food spot, or null if it does not exist. */
function dish_find(int $dishId): ?array
{
    $stmt = db()->prepare(
        'SELECT d.*, s.name AS spot_name, s.is_active AS spot_is_active
         FROM signature_dishes d
         JOIN food_spots s ON s.spot_id = d.spot_id
         WHERE d.dish_id = ?'
    );
    $stmt->execute([$dishId]);
    return $stmt->fetch() ?: null;
}

/** Show a price stored as NUMERIC(6,2) as text, e.g. 8.5 -> "RM 8.50". */
function dish_price(string $price): string
{
    return 'RM ' . number_format((float) $price, 2);
}

/** Show the halal_status code as a readable label. */
function dish_halal_label(string $status): string
{
    $labels = [
        'halal_certified' => 'Halal certified',
        'muslim_friendly' => 'Muslim friendly',
        'non_halal'       => 'Non-halal',
        'unknown'         => 'Halal: unverified',
    ];
    return $labels[$status] ?? $status;
}

/**
 * Check the dish form fields (shared by create.php and edit.php).
 * Fills $errors (field => message) and returns the cleaned values.
 */
function dish_validate_form(array &$errors): array
{
    $name        = post('dish_name');
    $price       = post('price');
    $description = post('description');

    // Name: required, 2-80 characters.
    validate_required($errors, 'dish_name', $name, 'Dish name');
    validate_length($errors, 'dish_name', $name, 'Dish name', DISH_NAME_MIN, DISH_NAME_MAX);

    // Price: required, 1-4 digits + at most 2 decimals (e.g. 12 or 12.50), more than 0.
    // The regex already limits it to 9999.99, the biggest value NUMERIC(6,2) can store.
    validate_required($errors, 'price', $price, 'Price');
    if (!isset($errors['price'])) {
        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $price)) {
            $errors['price'] = 'Price must be a number up to ' . DISH_PRICE_MAX . ' with at most 2 decimals, e.g. 8.50.';
        } elseif ((float) $price <= 0) {
            $errors['price'] = 'Price must be more than RM 0.00.';
        }
    }

    // Description: optional, at most 200 characters.
    if (mb_strlen($description) > DISH_DESC_MAX) {
        $errors['description'] = 'Description must be ' . DISH_DESC_MAX . ' characters or less.';
    }

    return [
        'dish_name'   => $name,
        'price'       => $price,
        'description' => $description === '' ? null : $description, // store NULL instead of ''
    ];
}

/** True when a PDOException is PostgreSQL's "unique value already exists" error. */
function dish_is_duplicate_error(PDOException $e): bool
{
    return $e->getCode() === '23505'; // SQLSTATE unique_violation -> UNIQUE (spot_id, dish_name)
}

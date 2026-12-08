<?php
/*
 * includes/validation.php
 * -----------------------
 * Simple form validation. Each rule adds a message to $errors when it fails.
 *
 * Example:
 *     $errors = [];
 *     $name  = post('group_name');
 *     validate_required($errors, 'group_name', $name, 'Group name');
 *     validate_length($errors, 'group_name', $name, 'Group name', 3, 60);
 *     if (!$errors) { ...save to database... }
 *
 * In the form, show one field's error with:  <?= field_error($errors, 'group_name') ?>
 */

function validate_required(array &$errors, string $field, $value, string $label): void
{
    if (trim((string) $value) === '') {
        $errors[$field] = "$label is required.";
    }
}

function validate_length(array &$errors, string $field, string $value, string $label, int $min, int $max): void
{
    if (isset($errors[$field]) || $value === '') {
        return; // already has an error, or empty (let validate_required handle it)
    }
    $len = mb_strlen($value);
    if ($len < $min || $len > $max) {
        $errors[$field] = "$label must be between $min and $max characters.";
    }
}

function validate_email(array &$errors, string $field, string $value, string $label = 'Email'): void
{
    if (!isset($errors[$field]) && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        $errors[$field] = "$label is not a valid email address.";
    }
}

/** Whole number between $min and $max (e.g. rating 1-5, price range 1-3). */
function validate_int_range(array &$errors, string $field, $value, string $label, int $min, int $max): void
{
    if (isset($errors[$field]) || $value === '') {
        return;
    }
    if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) === false) {
        $errors[$field] = "$label must be a whole number from $min to $max.";
    }
}

/** Decimal number such as a price (e.g. 12.50) or a latitude. */
function validate_decimal(array &$errors, string $field, $value, string $label, float $min, float $max): void
{
    if (isset($errors[$field]) || $value === '') {
        return;
    }
    if (!is_numeric($value) || (float) $value < $min || (float) $value > $max) {
        $errors[$field] = "$label must be a number from $min to $max.";
    }
}

/** Value must be one of an allowed list (e.g. halal status options). */
function validate_in(array &$errors, string $field, $value, string $label, array $allowed): void
{
    if (!isset($errors[$field]) && $value !== '' && !in_array($value, $allowed, true)) {
        $errors[$field] = "Please choose a valid $label.";
    }
}

/** Time in HH:MM format (opening hours). */
function validate_time(array &$errors, string $field, string $value, string $label): void
{
    if (!isset($errors[$field]) && $value !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
        $errors[$field] = "$label must be a time like 09:30.";
    }
}

/** HTML for one field's error message (empty string if no error). */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error">' . e($errors[$field]) . '</p>' : '';
}

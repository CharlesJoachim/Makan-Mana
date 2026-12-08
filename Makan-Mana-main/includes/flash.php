<?php
/*
 * includes/flash.php
 * ------------------
 * "Flash" messages are shown once on the NEXT page, e.g. after saving:
 *     flash('success', 'Group created!');
 *     redirect('group/index.php');
 * The header layout prints them automatically.
 * Types: success, error, info
 */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Return all waiting messages and clear them. */
function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

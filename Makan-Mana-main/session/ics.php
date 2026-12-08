<?php
/*
 * session/ics.php?id=SESSION_ID&day=today|tomorrow&time=HH:MM  (Module C - Siaw)
 * -----------------------------------------------------------------------------
 * "Add to calendar" on the match result page: downloads an .ics file (works with
 * Google Calendar, Apple Calendar and Outlook) for eating at the matched spot.
 *   - Only members of the session can download it (find_member_session()).
 *   - Only a 'matched' session with a spot that still exists.
 *   - The event lasts 90 minutes, starting today or tomorrow at the chosen time
 *     (Malaysia time, written in UTC so every calendar app shows it correctly).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

define('DECK_LIBRARY_ONLY', true);
require __DIR__ . '/api/deck.php';   // find_member_session(), session_id_from()

$userId = current_user_id();

// ---------- 1. Which session? Am I in it? ----------
$sessionId = session_id_from(get('id'));
$session = $sessionId ? find_member_session($sessionId, $userId) : null;
if ($session === null) {
    flash('error', 'That swipe session was not found, or you are not part of it.');
    redirect('session/index.php');
}
if ($session['status'] !== 'matched' || $session['matched_spot_id'] === null) {
    flash('error', 'You can only add a matched spot to your calendar.');
    redirect('session/match.php?id=' . $sessionId);
}

// ---------- 2. Validate the day + time ----------
$day  = get('day') !== '' ? get('day') : 'today';
$time = get('time') !== '' ? get('time') : '19:00';
$errors = [];
validate_in($errors, 'day', $day, 'Day', ['today', 'tomorrow']);
validate_time($errors, 'time', $time, 'Time');
if ($errors) {
    flash('error', reset($errors));
    redirect('session/match.php?id=' . $sessionId);
}

// ---------- 3. Load the spot ----------
$stmt = db()->prepare('SELECT spot_id, name, address, latitude, longitude FROM food_spots WHERE spot_id = ?');
$stmt->execute([$session['matched_spot_id']]);
$spot = $stmt->fetch();
if (!$spot) {
    flash('error', 'That food spot no longer exists.');
    redirect('session/match.php?id=' . $sessionId);
}

// ---------- 4. Build the event ----------
$tz    = new DateTimeZone('Asia/Kuala_Lumpur');
$start = new DateTimeImmutable($day . ' ' . $time, $tz);
$end   = $start->modify('+90 minutes');
$utc   = new DateTimeZone('UTC');
$fmt   = 'Ymd\THis\Z';

$mapsUrl = 'https://www.google.com/maps/dir/?api=1&destination='
    . rawurlencode($spot['latitude'] . ',' . $spot['longitude']);

/** Escape text for an iCalendar TEXT value (RFC 5545 section 3.3.11). */
function ics_text(string $value): string
{
    return str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], $value);
}

/** Fold a content line to max 75 bytes (continuation lines start with a space). */
function ics_fold(string $line): string
{
    $out = '';
    while (strlen($line) > 75) {
        $cut = 75;
        // Do not split a multi-byte UTF-8 character.
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
            $cut--;
        }
        $out .= substr($line, 0, $cut) . "\r\n ";
        $line = substr($line, $cut);
    }
    return $out . $line;
}

$lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//Makan Mana//Swipe Session//EN',
    'CALSCALE:GREGORIAN',
    'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:makanmana-session-' . $sessionId . '-' . $start->format('YmdHi') . '@makanmana',
    'DTSTAMP:' . (new DateTimeImmutable('now', $utc))->format($fmt),
    'DTSTART:' . $start->setTimezone($utc)->format($fmt),
    'DTEND:' . $end->setTimezone($utc)->format($fmt),
    'SUMMARY:' . ics_text('Makan at ' . $spot['name']),
    'LOCATION:' . ics_text($spot['name'] . ', ' . $spot['address']),
    'GEO:' . $spot['latitude'] . ';' . $spot['longitude'],
    'DESCRIPTION:' . ics_text(
        $session['group_name'] . ' - ' . $session['title'] . "\nDirections: " . $mapsUrl
    ),
    'URL:' . $mapsUrl,
    'BEGIN:VALARM',
    'ACTION:DISPLAY',
    'DESCRIPTION:' . ics_text('Makan at ' . $spot['name'] . ' soon'),
    'TRIGGER:-PT30M',
    'END:VALARM',
    'END:VEVENT',
    'END:VCALENDAR',
];

// ---------- 5. Download ----------
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="makan-mana-session-' . $sessionId . '.ics"');
header('Cache-Control: private, no-store');
echo implode("\r\n", array_map('ics_fold', $lines)) . "\r\n";

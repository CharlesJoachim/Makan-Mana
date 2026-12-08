<?php
/*
 * review/review_functions.php
 * ---------------------------
 * Helper functions shared by the Visit Review pages (Module C2 - Siaw).
 * Included at the top of review/index.php, create.php, edit.php, delete.php.
 *
 * Rule of this module: you can only review a food spot that one of YOUR
 * swipe sessions matched ("It's a Match!"). Every new review is linked to
 * that session, and the database rule UNIQUE (user_id, session_id) makes
 * sure each person writes only ONE review per visit.
 */

/** Rating words shown next to the stars (index = number of stars). */
const REVIEW_RATING_WORDS = [1 => 'Bad', 2 => 'Okay', 3 => 'Good', 4 => 'Great', 5 => 'Amazing'];

/** Folder (inside uploads/) where review photos are kept. */
const REVIEW_PHOTO_FOLDER = 'reviews';

/**
 * Turn a value from the URL/form into a positive whole number id.
 * Returns null if it is missing or not a valid id (e.g. "abc", "-3", "0").
 */
function review_valid_id(string $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/**
 * Load one matched session IF the user belongs to it.
 * "Belongs" = took part in the session (session_participants)
 *             OR is a member of the group that ran it (group_members).
 * Returns the session row (with the matched spot's name) or null.
 */
function review_find_session(int $userId, int $sessionId): ?array
{
    $stmt = db()->prepare(
        "SELECT s.session_id, s.title, s.group_id, s.matched_spot_id, s.matched_at,
                g.group_name, f.name AS spot_name
         FROM swipe_sessions s
         JOIN friend_groups g ON g.group_id = s.group_id
         JOIN food_spots f    ON f.spot_id  = s.matched_spot_id
         WHERE s.session_id = ?
           AND s.status = 'matched'
           AND (EXISTS (SELECT 1 FROM session_participants p WHERE p.session_id = s.session_id AND p.user_id = ?)
                OR EXISTS (SELECT 1 FROM group_members m WHERE m.group_id = s.group_id AND m.user_id = ?))"
    );
    $stmt->execute([$sessionId, $userId, $userId]);
    return $stmt->fetch() ?: null;
}

/**
 * All matched sessions of this user that are still waiting for the user's review.
 * Pass a $spotId to only get the sessions that matched that one spot.
 * Used by create.php (choose which visit) and index.php ("Waiting for your review").
 */
function review_pending_sessions(int $userId, ?int $spotId = null): array
{
    $sql = "SELECT s.session_id, s.title, s.matched_spot_id, s.matched_at,
                   g.group_name, f.name AS spot_name
            FROM swipe_sessions s
            JOIN friend_groups g ON g.group_id = s.group_id
            JOIN food_spots f    ON f.spot_id  = s.matched_spot_id
            WHERE s.status = 'matched'
              AND (EXISTS (SELECT 1 FROM session_participants p WHERE p.session_id = s.session_id AND p.user_id = ?)
                   OR EXISTS (SELECT 1 FROM group_members m WHERE m.group_id = s.group_id AND m.user_id = ?))
              AND NOT EXISTS (SELECT 1 FROM visit_reviews r WHERE r.session_id = s.session_id AND r.user_id = ?)";
    $params = [$userId, $userId, $userId];
    if ($spotId !== null) {
        $sql .= ' AND s.matched_spot_id = ?';
        $params[] = $spotId;
    }
    $sql .= ' ORDER BY s.matched_at DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** True if this user already reviewed this session (one review per visit). */
function review_already_written(int $userId, int $sessionId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM visit_reviews WHERE user_id = ? AND session_id = ?');
    $stmt->execute([$userId, $sessionId]);
    return (bool) $stmt->fetchColumn();
}

/** Load one review with its food spot name (or null if the id does not exist). */
function review_find(int $reviewId): ?array
{
    $stmt = db()->prepare(
        'SELECT r.*, f.name AS spot_name, s.title AS session_title
         FROM visit_reviews r
         JOIN food_spots f          ON f.spot_id = r.spot_id
         LEFT JOIN swipe_sessions s ON s.session_id = r.session_id
         WHERE r.review_id = ?'
    );
    $stmt->execute([$reviewId]);
    return $stmt->fetch() ?: null;
}

/**
 * Validate the fields shared by create.php and edit.php.
 * Adds messages to $errors. $earliestDate = the day the session matched
 * (you cannot have visited before you decided to go), or null.
 */
function review_validate_form(array &$errors, string $rating, string $comment, string $visitedOn, ?string $earliestDate): void
{
    // Rating: required, whole number 1-5 (the tapped star).
    validate_required($errors, 'rating', $rating, 'Rating');
    validate_int_range($errors, 'rating', $rating, 'Rating', 1, 5);
    if (isset($errors['rating']) && $rating === '') {
        $errors['rating'] = 'Please tap a star to rate this place.';
    }

    // Comment: optional, at most 500 characters (column is VARCHAR(500)).
    if (mb_strlen($comment) > 500) {
        $errors['comment'] = 'Comment must be 500 characters or fewer.';
    }

    // Visit date: required, real date in YYYY-MM-DD format, not in the future.
    validate_required($errors, 'visited_on', $visitedOn, 'Visit date');
    if (!isset($errors['visited_on'])) {
        $date = DateTime::createFromFormat('!Y-m-d', $visitedOn);
        if ($date === false || $date->format('Y-m-d') !== $visitedOn) {
            $errors['visited_on'] = 'Visit date must be a valid date.';
        } elseif ($visitedOn > date('Y-m-d')) {
            $errors['visited_on'] = 'Visit date cannot be in the future.';
        } elseif ($earliestDate !== null && $visitedOn < $earliestDate) {
            $errors['visited_on'] = 'Visit date cannot be before the match (' . $earliestDate . ').';
        }
    }
}

/* ---------------------------------------------------------------------
 * Review photos
 * The visit_reviews table has no photo column, so the photo file is simply
 * named after the review: uploads/reviews/review_<id>.jpg (or .png/.webp).
 * ------------------------------------------------------------------- */

/** Path of the review's photo (e.g. "uploads/reviews/review_7.jpg") or null. */
function review_photo_path(int $reviewId): ?string
{
    foreach (['jpg', 'png', 'webp'] as $ext) {
        $path = 'uploads/' . REVIEW_PHOTO_FOLDER . '/review_' . $reviewId . '.' . $ext;
        if (is_file(APP_ROOT . '/' . $path)) {
            return $path;
        }
    }
    return null;
}

/** Delete the review's photo file (if it has one). */
function review_delete_photo(int $reviewId): void
{
    delete_uploaded_image(review_photo_path($reviewId));
}

/**
 * Check + save the uploaded "photo" field with the shared upload helper,
 * then rename it to review_<id>.<ext>. Replaces any older photo.
 * Returns false (and sets $errors['photo']) if the file was not accepted.
 */
function review_save_photo(int $reviewId, array &$errors): bool
{
    $tempPath = save_uploaded_image('photo', REVIEW_PHOTO_FOLDER, $errors);
    if ($tempPath === null) {
        return !isset($errors['photo']); // no file chosen = fine
    }
    review_delete_photo($reviewId); // only keep one photo per review
    $ext = pathinfo($tempPath, PATHINFO_EXTENSION);
    $finalPath = 'uploads/' . REVIEW_PHOTO_FOLDER . '/review_' . $reviewId . '.' . $ext;
    if (!rename(APP_ROOT . '/' . $tempPath, APP_ROOT . '/' . $finalPath)) {
        delete_uploaded_image($tempPath);
        $errors['photo'] = 'Could not save the photo.';
        return false;
    }
    return true;
}

/* ---------------------------------------------------------------------
 * Display helpers
 * ------------------------------------------------------------------- */

/** Read-only stars, e.g. 4 -> "★★★★☆" with a screen-reader label. */
function review_stars(int $rating): string
{
    $rating = max(0, min(5, $rating));
    return '<span class="stars" role="img" aria-label="' . $rating . ' out of 5 stars">'
        . '<span class="stars__on">' . str_repeat('&#9733;', $rating) . '</span>'
        . '<span class="stars__off">' . str_repeat('&#9733;', 5 - $rating) . '</span>'
        . '</span>';
}

/** Show a date like "28 Nov 2026". */
function review_date(?string $date): string
{
    return $date ? date('j M Y', strtotime($date)) : '-';
}

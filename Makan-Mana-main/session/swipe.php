<?php
/*
 * session/swipe.php?id=SESSION_ID  (Module C - Siaw)
 * --------------------------------------------------
 * The swipe deck. Each card is a food spot; drag it right (♥ = yes) or
 * left (✖ = no), or use the buttons / arrow keys.
 *
 * The page itself is only the "frame". assets/js/swipe.js does the work:
 *   - loads the cards from      session/api/deck.php?id=
 *   - saves every swipe with    session/api/swipe.php        (POST + CSRF)
 *   - every 2 seconds asks      session/api/match_status.php?id=
 *     and shows the full-screen "It's a Match!" overlay when everyone
 *     swiped right on the same spot, then opens session/match.php?id=
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

define('DECK_LIBRARY_ONLY', true);
require __DIR__ . '/api/deck.php';   // find_member_session(), session_id_from()

// ---------- 1. Which session? Am I in it? ----------
$sessionId = session_id_from(get('id'));
$session = $sessionId ? find_member_session($sessionId, current_user_id()) : null;
if ($session === null) {
    flash('error', 'That swipe session was not found, or you are not part of it.');
    redirect('session/index.php');
}

// ---------- 2. Send people to the right page for the session status ----------
if ($session['status'] === 'cancelled') {
    flash('info', 'This session was cancelled.');
    redirect('session/index.php');
}
if ($session['status'] === 'matched' || $session['status'] === 'no_match') {
    redirect('session/match.php?id=' . $sessionId);   // already decided
}
if ($session['status'] === 'lobby') {
    // The first member who opens the deck starts swiping for the whole group
    // (life cycle: lobby -> swiping). WHERE status = 'lobby' makes it safe
    // if two phones open the page at the same time.
    $stmt = db()->prepare(
        "UPDATE swipe_sessions SET status = 'swiping' WHERE session_id = ? AND status = 'lobby'"
    );
    $stmt->execute([$sessionId]);
}

// Number of people in this session (shown under the title).
$stmt = db()->prepare('SELECT COUNT(*) FROM session_participants WHERE session_id = ?');
$stmt->execute([$sessionId]);
$participantCount = (int) $stmt->fetchColumn();

// The leader may end voting early (session/api/end_voting.php).
$isLeader = is_session_leader($session, current_user_id());

// ---------- 3. Page ----------
$pageTitle   = $session['title'];
$eyebrow     = $session['group_name'];
$backUrl     = 'session/lobby.php?id=' . $sessionId;
$showHeading = false;
$extraCss    = ['assets/css/swipe.css'];
$extraJs     = ['assets/js/swipe.js'];
require __DIR__ . '/../includes/header.php';
?>

<!-- Everything swipe.js needs is passed in data-* attributes. -->
<div class="swipe" id="swipe-app"
     data-session-id="<?= e($sessionId) ?>"
     data-csrf="<?= e(csrf_token()) ?>"
     data-deck-url="<?= e(url('session/api/deck.php?id=' . $sessionId)) ?>"
     data-swipe-url="<?= e(url('session/api/swipe.php')) ?>"
     data-status-url="<?= e(url('session/api/match_status.php?id=' . $sessionId)) ?>"
     data-result-url="<?= e(url('session/match.php?id=' . $sessionId)) ?>">

    <div class="swipe__head">
        <h1 class="swipe__title"><?= e($session['title']) ?></h1>
        <p class="muted swipe__progress" id="swipe-progress" aria-live="polite">Loading cards&hellip;</p>
    </div>
    <p class="muted swipe__sub"><?= $participantCount ?> people swiping &middot; <?= DECK_SIZE ?> cards &middot; most votes wins</p>

    <!-- The cards are added here by swipe.js (top card = last child). -->
    <div class="deck" id="deck"></div>

    <!-- Shown when I have swiped every card. -->
    <div class="card card--peach swipe-empty" id="swipe-empty" hidden>
        <p class="swipe-empty__emoji" aria-hidden="true">&#128064;</p>
        <h2>You've swiped every card</h2>
        <p class="muted" id="swipe-waiting">Waiting for the others to finish&hellip;</p>
        <?php if ($isLeader): ?>
            <p class="muted" id="swipe-nomatch">When everyone has finished, the spot with the most votes wins. A tie goes to the wheel, or spin it now:</p>
            <a class="btn btn--secondary btn--block" href="<?= e(url('wheel/index.php?session_id=' . $sessionId)) ?>">Spin the wheel</a>
        <?php else: ?>
            <p class="muted" id="swipe-nomatch">When everyone has finished, the spot with the most votes wins. On a tie, the leader spins the wheel.</p>
        <?php endif; ?>
    </div>

    <!-- Message line for errors (e.g. "Could not save, try again"). -->
    <p class="swipe__message" id="swipe-message" role="status" hidden></p>

    <!-- Button fallback for people who don't drag. -->
    <div class="swipe-actions" id="swipe-actions">
        <button type="button" class="swipe-btn swipe-btn--no" id="btn-no" aria-label="Nope, not this one" disabled>&#10006;</button>
        <button type="button" class="swipe-btn swipe-btn--yes" id="btn-yes" aria-label="Yes, I'd eat here" disabled>&#9829;</button>
    </div>
    <p class="muted text-center swipe__hint">Drag the card, tap the buttons or use the &larr; &rarr; keys.</p>

    <?php if ($isLeader): ?>
        <!-- Leader only: count the votes now instead of waiting for everyone. -->
        <form class="swipe-end" method="post" action="<?= e(url('session/api/end_voting.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($sessionId) ?>">
            <button type="submit" class="link-button">&#9201;&#65039; End voting &amp; count votes now</button>
            <span class="muted">Leader only. Votes so far are counted; a tie goes to the wheel.</span>
        </form>
    <?php endif; ?>

    <noscript>
        <p class="flash flash--error">Swiping needs JavaScript. Please turn it on and reload.</p>
    </noscript>
</div>

<!-- Full-screen "It's a Match!" overlay (shown by swipe.js). -->
<div class="match-overlay" id="match-overlay" role="dialog" aria-modal="true" aria-labelledby="match-title" hidden>
    <div class="match-overlay__confetti" aria-hidden="true">
        <span>&#127881;</span><span>&#127836;</span><span>&#10024;</span><span>&#127829;</span>
        <span>&#127881;</span><span>&#129361;</span><span>&#10024;</span><span>&#127835;</span>
    </div>
    <div class="match-overlay__box">
        <h2 class="match-overlay__title" id="match-title">It's a Match! &#127881;</h2>
        <div class="match-overlay__photo" id="match-photo"></div>
        <p class="match-overlay__text"><span id="match-lead">Everyone swiped right on</span><br><strong id="match-name">this spot</strong></p>
        <a class="btn btn--accent btn--block" id="match-go" href="<?= e(url('session/match.php?id=' . $sessionId)) ?>">See where we're eating</a>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

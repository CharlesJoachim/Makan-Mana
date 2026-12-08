<?php
/*
 * group/join.php - join a friend group with an invite code (Module A, Jasper).
 * ---------------------------------------------------------------------------
 * Two ways to arrive here:
 *   1. Type the 6-character code into the form          -> group/join.php
 *   2. Scan the QR / open the invite link               -> group/join.php?code=CNM225
 *
 * Flow:
 *   - Not logged in? Remember the code in the session, send the user to the
 *     login page, and come back here afterwards (the code is still filled in).
 *   - GET with a code  -> show the group's name and a "Join" button (confirm step).
 *   - POST (the form)  -> validate, add a row to group_members, go to the group.
 *
 * Why not join straight away on GET? Joining changes the database, so it must be
 * a POST with a CSRF token. Otherwise another website could hide a link like
 * <img src=".../join.php?code=XXXXXX"> and make you join a group without asking.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

/** Clean up a typed code: remove spaces/dashes, make it uppercase ("cnm 225" -> "CNM225"). */
function clean_invite_code(string $code): string
{
    return strtoupper(preg_replace('/[\s-]+/', '', $code));
}

/** Find a group by its invite code (with its member count), or null if no match. */
function find_group_by_code(string $code): ?array
{
    $stmt = db()->prepare(
        'SELECT g.group_id, g.group_name, u.full_name AS owner_name,
                (SELECT COUNT(*) FROM group_members m WHERE m.group_id = g.group_id) AS member_count
           FROM friend_groups g
           JOIN users u ON u.user_id = g.owner_id
          WHERE g.invite_code = ?'
    );
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

/** True if the user is already in the group. */
/**
 * Where to go after joining: straight into the group's session lobby if one
 * is waiting (e.g. friends scanned the QR in the lobby), else the group page.
 */
function after_join_path(int $groupId): string
{
    $stmt = db()->prepare(
        "SELECT session_id FROM swipe_sessions
         WHERE group_id = ? AND status = 'lobby'
         ORDER BY session_id DESC LIMIT 1"
    );
    $stmt->execute([$groupId]);
    $sessionId = $stmt->fetchColumn();
    return $sessionId ? 'session/lobby.php?id=' . (int) $sessionId : 'group/view.php?id=' . $groupId;
}

function is_group_member(int $groupId, int $userId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?');
    $stmt->execute([$groupId, $userId]);
    return (bool) $stmt->fetchColumn();
}

// The code can come from the link (?code=) or from a code remembered before login.
$code = clean_invite_code(get('code'));
if ($code === '' && isset($_SESSION['pending_invite_code'])) {
    $code = $_SESSION['pending_invite_code'];
}

// ---- 1. Guests: remember the code, log in, then come back here ----
if (!is_logged_in()) {
    if (preg_match('/^[A-Z0-9]{6}$/', $code)) {
        $_SESSION['pending_invite_code'] = $code; // only remember codes that look valid
    }
    // auth/login.php sends the user back to this address after a successful login.
    $_SESSION['after_login'] = url('group/join.php');
    flash('info', 'Please log in (or create an account) to join the group.');
    redirect('auth/login.php');
}

$userId = current_user_id();
$errors = [];
$group = null; // the group to show in the "confirm" card

// ---- 2. Form submitted: validate and join ----
if (is_post()) {
    verify_csrf();

    $code = clean_invite_code(post('code'));
    validate_required($errors, 'code', $code, 'Invite code');
    if (!isset($errors['code']) && !preg_match('/^[A-Z0-9]{6}$/', $code)) {
        $errors['code'] = 'Invite code must be exactly 6 letters or numbers (e.g. CNM225).';
    }

    if (!$errors) {
        $found = find_group_by_code($code);
        if ($found === null) {
            $errors['code'] = 'No group uses that invite code. Check it and try again.';
        } else {
            $groupId = (int) $found['group_id'];
            unset($_SESSION['pending_invite_code']); // the code has been used

            if (is_group_member($groupId, $userId)) {
                flash('info', 'You are already in ' . $found['group_name'] . '.');
            } else {
                // ON CONFLICT DO NOTHING: if you double-tap "Join", the primary key
                // (group_id, user_id) stops a duplicate row instead of crashing.
                $stmt = db()->prepare(
                    'INSERT INTO group_members (group_id, user_id) VALUES (?, ?)
                     ON CONFLICT (group_id, user_id) DO NOTHING'
                );
                $stmt->execute([$groupId, $userId]);
                flash('success', 'You joined ' . $found['group_name'] . '!');
            }
            redirect(after_join_path($groupId));
        }
    }
}

// ---- 3. Opened with a code (QR / link / after login): look up the group ----
if (!is_post() && $code !== '') {
    unset($_SESSION['pending_invite_code']); // it is now in the form, no need to keep it

    if (!preg_match('/^[A-Z0-9]{6}$/', $code)) {
        $errors['code'] = 'That invite code does not look right. It should be 6 letters or numbers.';
    } else {
        $group = find_group_by_code($code);
        if ($group === null) {
            $errors['code'] = 'No group uses that invite code. Check it and try again.';
        } elseif (is_group_member((int) $group['group_id'], $userId)) {
            flash('info', 'You are already in ' . $group['group_name'] . '.');
            redirect(after_join_path((int) $group['group_id']));
        }
    }
}

// ---- Page ----
$pageTitle = 'Join a group';
$eyebrow = 'Friend groups';
$backUrl = 'group/index.php';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($group !== null): ?>
    <!-- Confirm step: you scanned a QR / opened a link -->
    <section class="card card--peach">
        <p class="invite-card__label">You're invited to</p>
        <h2 style="margin: 0;"><?= e($group['group_name']) ?></h2>
        <p class="muted">
            Created by <?= e($group['owner_name']) ?> &middot;
            <?= (int) $group['member_count'] ?> member<?= (int) $group['member_count'] === 1 ? '' : 's' ?>
        </p>
    </section>

    <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="code" value="<?= e($code) ?>">
        <button type="submit" class="btn btn--accent btn--block">Join <?= e($group['group_name']) ?></button>
        <a class="btn btn--secondary btn--block" href="<?= e(url('group/index.php')) ?>">Not now</a>
    </form>

<?php else: ?>
    <!-- Type the code -->
    <p class="lead">Ask a friend for their group's 6-character invite code, or scan their QR code.</p>

    <form method="post" class="stack" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="code">Invite code</label>
            <!-- autocapitalize + text-transform only help on the phone; the server
                 still makes the code uppercase and checks it (never trust the browser). -->
            <input class="input" id="code" name="code" value="<?= e($code) ?>"
                   maxlength="6" placeholder="e.g. CNM225" autocomplete="off"
                   autocapitalize="characters" spellcheck="false"
                   pattern="[A-Za-z0-9]{6}" required
                   style="text-transform: uppercase; letter-spacing: 0.2em; font-weight: 700;">
            <?= field_error($errors, 'code') ?>
        </div>
        <button type="submit" class="btn btn--primary btn--block">Join group</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

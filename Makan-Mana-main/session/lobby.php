<?php
/*
 * session/lobby.php?id=  - Module C1 (Siaw): the group LOBBY (Figma screen).
 * --------------------------------------------------------------------------
 * Everybody waits here before swiping:
 *   - invite code card (so more friends can still join the group)
 *   - "The gang - X of N ready" with a Ready / Choosing... pill per member
 *   - "Your dietary needs" chips: saved to user_dietary (shared with Module A)
 *   - "I'm ready" button  -> POST session/api/ready.php
 *   - "Continue" button   -> session/swipe.php?id= (only when ALL are ready)
 * assets/js/lobby.js asks session/api/lobby_status.php every 2 seconds and
 * redraws the pills, so every phone sees changes live.
 *
 * This page also handles one POST: saving my dietary chips
 * (normal form submit, or AJAX from lobby.js with ajax=1 -> JSON answer).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$me = current_user_id();
$pdo = db();

// ---- 1. Load the session + its group ----
$id = filter_var(get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    flash('error', 'That session does not exist.');
    redirect('session/index.php');
}

$stmt = $pdo->prepare(
    'SELECT s.*, g.group_name, g.invite_code, g.owner_id,
            c.name AS cuisine_name,
            EXISTS (SELECT 1 FROM group_members gm WHERE gm.group_id = s.group_id AND gm.user_id = ?) AS is_member,
            EXISTS (SELECT 1 FROM session_participants p WHERE p.session_id = s.session_id AND p.user_id = ?) AS is_participant
     FROM swipe_sessions s
     JOIN friend_groups g ON g.group_id = s.group_id
     LEFT JOIN cuisines c ON c.cuisine_id = s.filter_cuisine_id
     WHERE s.session_id = ?'
);
$stmt->execute([$me, $me, $id]);
$session = $stmt->fetch();

// ---- 2. Only group members (or past participants) may look ----
if (!$session || (!$session['is_member'] && !$session['is_participant'])) {
    flash('error', 'You are not in this group.');
    redirect('session/index.php');
}

// A friend who joined the group AFTER the session was created joins it now
// (only while still in the lobby). ON CONFLICT = do nothing if already in.
if ($session['is_member'] && !$session['is_participant'] && $session['status'] === 'lobby') {
    $stmt = $pdo->prepare(
        'INSERT INTO session_participants (session_id, user_id) VALUES (?, ?) ON CONFLICT DO NOTHING'
    );
    $stmt->execute([$id, $me]);
    $session['is_participant'] = true;
}

// All dietary options (the chips), e.g. [1 => 'Halal', 2 => 'Vegetarian', ...]
$dietaryOptions = $pdo->query('SELECT dietary_id, label FROM dietary_options ORDER BY sort_order')
    ->fetchAll(PDO::FETCH_KEY_PAIR);

// ---- 3. POST: save my dietary needs ----
if (is_post()) {
    verify_csrf();
    $isAjax = post('ajax') === '1';

    // dietary[] is a list of ids. Keep only ids that really exist.
    $chosen = $_POST['dietary'] ?? [];
    $chosen = is_array($chosen) ? $chosen : [];
    $valid = [];
    foreach ($chosen as $value) {
        $dietaryId = filter_var($value, FILTER_VALIDATE_INT);
        if ($dietaryId !== false && isset($dietaryOptions[$dietaryId])) {
            $valid[$dietaryId] = $dietaryId; // the key removes duplicates
        }
    }
    if (count($valid) !== count($chosen)) {
        if ($isAjax) {
            json_response(['ok' => false, 'error' => 'Please choose valid dietary needs.'], 422);
        }
        flash('error', 'Please choose valid dietary needs.');
        redirect('session/lobby.php?id=' . $id);
    }

    // Replace my old choices with the new ones (both steps or neither).
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM user_dietary WHERE user_id = ?')->execute([$me]);
        $insert = $pdo->prepare('INSERT INTO user_dietary (user_id, dietary_id) VALUES (?, ?)');
        foreach ($valid as $dietaryId) {
            $insert->execute([$me, $dietaryId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    if ($isAjax) {
        json_response(['ok' => true]);
    }
    flash('success', 'Dietary needs saved.');
    redirect('session/lobby.php?id=' . $id);
}

// ---- 4. Members of this session + their dietary needs ----
// string_agg joins the labels: 'No beef, Halal'. Me first, like the Figma.
$stmt = $pdo->prepare(
    "SELECT u.user_id, u.full_name, u.avatar_path, p.status,
            COALESCE(string_agg(d.label, ', ' ORDER BY d.sort_order), '') AS needs
     FROM session_participants p
     JOIN users u ON u.user_id = p.user_id
     LEFT JOIN user_dietary ud ON ud.user_id = u.user_id
     LEFT JOIN dietary_options d ON d.dietary_id = ud.dietary_id
     WHERE p.session_id = ?
     GROUP BY u.user_id, u.full_name, u.avatar_path, p.status, p.joined_at
     ORDER BY (u.user_id = ?) DESC, p.joined_at, u.full_name"
);
$stmt->execute([$id, $me]);
$members = $stmt->fetchAll();

// 'ready' and 'done' (finished swiping) both count as ready.
$readyCount = 0;
$meReady = false;
foreach ($members as $m) {
    if ($m['status'] !== 'choosing') {
        $readyCount++;
        if ((int) $m['user_id'] === $me) {
            $meReady = true;
        }
    }
}
$allReady = $members && $readyCount === count($members);

// My current dietary ids (pre-ticks my chips).
$stmt = $pdo->prepare('SELECT dietary_id FROM user_dietary WHERE user_id = ?');
$stmt->execute([$me]);
$myNeeds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

// Where "Continue" goes (null = still disabled).
$continueUrl = null;
if ($session['is_participant'] && $session['status'] === 'swiping') {
    $continueUrl = url('session/swipe.php?id=' . $id);
} elseif ($session['is_participant'] && $session['status'] === 'matched') {
    $continueUrl = url('session/match.php?id=' . $id);
}

$canManage = (int) $session['created_by'] === $me || (int) $session['owner_id'] === $me;
$inLobby = $session['status'] === 'lobby';

// Short text of the filters, e.g. "Up to $$ (RM10-25) · Malay · Halal only".
$filters = [];
if ($session['filter_max_price']) {
    $filters[] = 'Up to ' . price_label((int) $session['filter_max_price']);
}
if ($session['cuisine_name']) {
    $filters[] = $session['cuisine_name'];
}
if ($session['filter_halal_only']) {
    $filters[] = 'Halal only';
}
if ($session['filter_open_now']) {
    $filters[] = 'Open now';
}

// ---- 5. Page ----
$pageTitle = $session['group_name'];
$eyebrow = 'Your group';
$backUrl = 'session/index.php';
$extraCss = ['assets/css/session.css'];
$extraJs = ['assets/vendor/qrcode-generator/qrcode.js', 'assets/js/qr-invite.js', 'assets/js/lobby.js'];
require __DIR__ . '/../includes/header.php';
?>

<!-- Session title + filters (under the group name) -->
<p class="session-meta">
    <strong><?= e($session['title']) ?></strong>
    <span class="muted"> &middot; <?= e($filters ? implode(' · ', $filters) : 'No filters') ?></span>
</p>

<?php if ($session['status'] === 'cancelled'): ?>
    <div class="flash flash--info">This session was cancelled.</div>
<?php elseif ($session['status'] === 'no_match'): ?>
    <div class="flash flash--info">No match this time &ndash; try again with other filters!</div>
<?php elseif (!$session['is_participant']): ?>
    <div class="flash flash--info">This session started before you joined the group.</div>
<?php endif; ?>

<!-- Invite code card -->
<section class="card card--peach invite-card">
    <div>
        <p class="invite-card__label">Invite code</p>
        <p class="invite-card__code"><?= e($session['invite_code']) ?></p>
    </div>
    <button type="button" class="icon-button" data-copy="<?= e($session['invite_code']) ?>" aria-label="Copy invite code">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>
        </svg>
    </button>
</section>

<?php if ($inLobby): ?>
    <!-- Scan to join: the QR opens group/join.php, which brings new members
         straight into this lobby. Drawn by assets/js/qr-invite.js (works offline). -->
    <details class="card lobby-qr"<?= count($members) < 2 ? " open" : "" ?>>
        <summary><strong>&#128241; Scan to join this session</strong></summary>
        <div id="qr-code" class="lobby-qr__code" data-qr-text="<?= e(absolute_url('group/join.php?code=' . rawurlencode($session['invite_code']))) ?>"></div>
        <p class="muted text-center">Friends scan this, log in or sign up, tap Join, and land right here.</p>
        <a id="qr-save" href="#" hidden></a>
    </details>
<?php endif; ?>

<!-- Members + ready status (lobby.js redraws this list every 2 s) -->
<div class="section-head">
    <h2>The gang</h2>
    <span class="muted" id="ready-count" aria-live="polite"><?= $readyCount ?> of <?= count($members) ?> ready</span>
</div>

<ul class="list" id="member-list">
    <?php foreach ($members as $m): ?>
        <?php $isMe = (int) $m['user_id'] === $me; ?>
        <li class="member-row">
            <?php if ($m['avatar_path']): ?>
                <img class="avatar" src="<?= e(url($m['avatar_path'])) ?>" alt="">
            <?php else: ?>
                <span class="avatar avatar--initials" aria-hidden="true"><?= e(initials($m['full_name'])) ?></span>
            <?php endif; ?>
            <span class="member-row__text">
                <strong><?= e($m['full_name']) ?></strong>
                <span class="muted">
                    <?php if ($isMe): ?>
                        You<?= $m['needs'] !== '' ? ' · ' . e($m['needs']) : '' ?>
                    <?php else: ?>
                        <?= e($m['needs'] !== '' ? $m['needs'] : 'No dietary needs') ?>
                    <?php endif; ?>
                </span>
            </span>
            <?php if ($m['status'] !== 'choosing'): ?>
                <span class="pill pill--ready">Ready</span>
            <?php else: ?>
                <span class="pill pill--choosing">Choosing&hellip;</span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<!--
  My dietary needs. lobby.js saves each chip change straight away (AJAX).
  Without JavaScript the "Save" button below posts the same form.
-->
<form method="post" action="<?= e(url('session/lobby.php?id=' . $id)) ?>" id="lobby-form"
      data-session-id="<?= (int) $id ?>"
      data-status-url="<?= e(url('session/api/lobby_status.php?id=' . $id)) ?>"
      data-ready-url="<?= e(url('session/api/ready.php')) ?>"
      data-status="<?= e($session['status']) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <h2>Your dietary needs</h2>
    <div class="chip-group">
        <?php foreach ($dietaryOptions as $dietaryId => $label): ?>
            <label class="chip">
                <input type="checkbox" name="dietary[]" value="<?= (int) $dietaryId ?>" <?= in_array((int) $dietaryId, $myNeeds, true) ? 'checked' : '' ?>>
                <span><?= e($label) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <p class="muted" id="dietary-note">Your choices are shared with the group.</p>
    <noscript><button type="submit" class="btn btn--secondary btn--block">Save dietary needs</button></noscript>

    <div class="button-row">
        <!-- Without JS this submits the form to api/ready.php (formaction). -->
        <button type="submit" class="btn btn--primary" id="ready-button"
                formaction="<?= e(url('session/api/ready.php')) ?>"
                name="ready" value="<?= $meReady ? '0' : '1' ?>"
                <?= ($inLobby && $session['is_participant']) ? '' : 'disabled' ?>>
            <?= $meReady ? 'Not ready' : "I'm ready" ?>
        </button>
        <!-- A link with no href cannot be clicked: lobby.js adds the href when all are ready. -->
        <a class="btn btn--secondary<?= $continueUrl ? '' : ' is-disabled' ?>" id="continue-button"
           <?= $continueUrl ? 'href="' . e($continueUrl) . '"' : 'aria-disabled="true"' ?>>Continue</a>
    </div>
    <p class="muted text-center lobby-hint" id="lobby-hint">
        <?php if ($inLobby): ?>
            <?= $allReady ? 'Everyone is ready!' : 'Continue unlocks when everyone is ready.' ?>
        <?php endif; ?>
    </p>
</form>

<?php if ($canManage && in_array($session['status'], ['lobby', 'swiping'], true)): ?>
    <!-- Creator tools: UPDATE filters (lobby only) / DELETE (cancel) -->
    <div class="lobby-tools">
        <?php if ($inLobby): ?>
            <!-- lobby.js removes this link once swiping starts (filters are then locked). -->
            <a href="<?= e(url('session/edit.php?id=' . $id)) ?>" id="edit-filters-link">Edit filters</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('session/cancel.php')) ?>"
              onsubmit="return confirm('Cancel this session for the whole group?');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <button type="submit" class="link-button link-button--danger">Cancel session</button>
        </form>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

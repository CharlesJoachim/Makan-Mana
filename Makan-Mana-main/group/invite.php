<?php
/*
 * group/invite.php?id=3 - Module A unique feature: QR / link invite (Jasper).
 * --------------------------------------------------------------------------
 * Shows the group's invite code in big letters, a QR code and share buttons.
 * Friends scan the QR (or open the link) -> group/join.php?code=XXXXXX -> they join.
 *
 * Only members of the group may see this page.
 *
 * The QR code is drawn in the browser by assets/js/qr-invite.js using the
 * vendored MIT library assets/vendor/qrcode-generator/qrcode.js (works offline).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

// 1. Validate the id from the URL: must be a whole number >= 1.
$groupId = filter_var(get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($groupId === false) {
    flash('error', 'That group link is not valid.');
    redirect('group/index.php');
}

// 2. Load the group, but only if the logged-in user is a member of it.
//    (JOIN on group_members with our user_id = the membership check.)
$stmt = db()->prepare(
    'SELECT g.group_id, g.group_name, g.invite_code
       FROM friend_groups g
       JOIN group_members m ON m.group_id = g.group_id
      WHERE g.group_id = ? AND m.user_id = ?'
);
$stmt->execute([$groupId, current_user_id()]);
$group = $stmt->fetch();

if (!$group) {
    // Either the group does not exist or you are not in it - same message for both.
    flash('error', 'Group not found, or you are not a member of it.');
    redirect('group/index.php');
}

$code = $group['invite_code'];

// 3. Build the full join link. absolute_url() uses the host this page was opened
//    with (e.g. http://192.168.1.23:8000), so phones on the same hotspot can open it.
$joinUrl = absolute_url('group/join.php?code=' . rawurlencode($code));

// 4. WhatsApp share link: wa.me/?text=... opens WhatsApp with the message ready to send.
$shareText = 'Join my group "' . $group['group_name'] . '" on Makan Mana? '
           . 'Invite code: ' . $code . "\n" . $joinUrl;
$whatsAppUrl = 'https://wa.me/?text=' . rawurlencode($shareText);

// 5. If the page was opened as "localhost", the link only works on THIS computer.
//    Show a tip so the presenter opens the site via the laptop's IP address instead.
$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
$isLocalOnly = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);

// ---- Page ----
$pageTitle = 'Invite friends';
$eyebrow = $group['group_name'];
$backUrl = 'group/view.php?id=' . $group['group_id'];
// The library must load before our script (footer prints them in this order).
$extraJs = ['assets/vendor/qrcode-generator/qrcode.js', 'assets/js/qr-invite.js'];
require __DIR__ . '/../includes/header.php';
?>

<p class="lead">Friends can scan the QR code, open the link, or type the code on the <strong>Join group</strong> page.</p>

<!-- Big invite code (same card style as the lobby) -->
<section class="card card--peach invite-card">
    <div>
        <p class="invite-card__label">Invite code</p>
        <p class="invite-card__code"><?= e($code) ?></p>
    </div>
    <!-- data-copy is handled by assets/js/app.js (copies the text) -->
    <button type="button" class="icon-button" data-copy="<?= e($code) ?>" aria-label="Copy invite code">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>
        </svg>
    </button>
</section>

<!-- QR code: qr-invite.js fills this box with an SVG picture of $joinUrl -->
<section class="card text-center">
    <div id="qr-code" data-qr-text="<?= e($joinUrl) ?>"
         style="max-width: 260px; margin: 0 auto; background: #fff;">
        <noscript><p class="muted">Turn on JavaScript to see the QR code. You can still share the link below.</p></noscript>
    </div>
    <p class="muted" style="word-break: break-all;"><?= e($joinUrl) ?></p>
    <!-- Hidden until the QR is drawn; qr-invite.js sets its href to the picture -->
    <a id="qr-save" class="link-button" href="#" download="makan-mana-invite-<?= e($code) ?>.gif" hidden>Save QR picture</a>
</section>

<?php if ($isLocalOnly): ?>
    <div class="flash flash--info" role="note">
        Tip: this link uses <strong><?= e($host) ?></strong>, which only works on this computer.
        To invite phones on the same Wi-Fi / hotspot, open the site with the laptop's IP address
        (e.g. http://192.168.1.23:8000) and come back to this page.
    </div>
<?php endif; ?>

<!-- Share buttons -->
<div class="stack">
    <button type="button" class="btn btn--primary btn--block" data-copy="<?= e($joinUrl) ?>" aria-label="Copy invite link">
        Copy invite link
    </button>
    <a class="btn btn--accent btn--block" href="<?= e($whatsAppUrl) ?>" target="_blank" rel="noopener">
        Share on WhatsApp
    </a>
    <a class="btn btn--secondary btn--block" href="<?= e(url('group/view.php?id=' . $group['group_id'])) ?>">
        Back to group
    </a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

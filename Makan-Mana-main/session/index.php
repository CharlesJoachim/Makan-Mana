<?php
/*
 * session/index.php - Module C1 (Siaw): READ (list) my swipe sessions.
 * --------------------------------------------------------------------
 * Shows every session of every group I am in (plus old sessions I took part
 * in), split into "Active" (lobby / swiping) and "Past" (matched, no match,
 * cancelled). Each row links to the right page for its status.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$me = current_user_id();

// ready_count and total are calculated here (never stored = 3NF).
$stmt = db()->prepare(
    "SELECT s.session_id, s.title, s.status, s.created_at,
            g.group_name,
            f.name AS matched_name,
            (SELECT COUNT(*) FROM session_participants p WHERE p.session_id = s.session_id) AS total,
            (SELECT COUNT(*) FROM session_participants p
              WHERE p.session_id = s.session_id AND p.status <> 'choosing') AS ready_count
     FROM swipe_sessions s
     JOIN friend_groups g ON g.group_id = s.group_id
     LEFT JOIN food_spots f ON f.spot_id = s.matched_spot_id
     WHERE EXISTS (SELECT 1 FROM group_members gm WHERE gm.group_id = s.group_id AND gm.user_id = ?)
        OR EXISTS (SELECT 1 FROM session_participants p WHERE p.session_id = s.session_id AND p.user_id = ?)
     ORDER BY s.created_at DESC"
);
$stmt->execute([$me, $me]);
$sessions = $stmt->fetchAll();

// Split into the two lists.
$active = array_filter($sessions, fn($s) => in_array($s['status'], ['lobby', 'swiping'], true));
$past   = array_filter($sessions, fn($s) => !in_array($s['status'], ['lobby', 'swiping'], true));

/** Pill text + colour class for each status. */
function session_status_pill(string $status): array
{
    $pills = [
        'lobby'     => ['In lobby', 'pill--choosing'],
        'swiping'   => ['Swiping', 'pill--ready'],
        'matched'   => ['Matched', 'pill--ready'],
        'no_match'  => ['No match', 'pill--neutral'],
        'cancelled' => ['Cancelled', 'pill--neutral'],
    ];
    return $pills[$status] ?? [$status, 'pill--neutral'];
}

/** Which page a row opens: lobby, swipe deck or the match screen. */
function session_link(array $s): string
{
    $id = (int) $s['session_id'];
    switch ($s['status']) {
        case 'swiping':
            return 'session/swipe.php?id=' . $id;
        case 'matched':
            return 'session/match.php?id=' . $id;
        default:
            return 'session/lobby.php?id=' . $id; // lobby, no_match, cancelled
    }
}

$pageTitle = 'Swipe sessions';
$eyebrow = 'Where shall we eat?';
$backUrl = 'home.php';
$extraCss = ['assets/css/session.css'];
// Live banner when someone starts a session (assets/js/live-sessions.js).
$extraJs = array_merge($extraJs ?? [], ['assets/js/live-sessions.js']);
require __DIR__ . '/../includes/header.php';
?>
<div id="live-sessions" data-url="<?= e(url('session/api/live.php')) ?>"></div>
<?php
?>

<a class="btn btn--accent btn--block" href="<?= e(url('session/create.php')) ?>">+ Start a new session</a>

<?php foreach (['Active' => $active, 'Past' => $past] as $heading => $list): ?>
    <div class="section-head">
        <h2><?= e($heading) ?></h2>
        <span class="muted"><?= count($list) ?></span>
    </div>

    <?php if (!$list): ?>
        <p class="muted">
            <?= $heading === 'Active' ? 'No session running. Start one for your group!' : 'Nothing here yet.' ?>
        </p>
    <?php else: ?>
        <ul class="list session-list">
            <?php foreach ($list as $s): ?>
                <?php [$pillText, $pillClass] = session_status_pill($s['status']); ?>
                <li>
                    <a class="list-row session-row" href="<?= e(url(session_link($s))) ?>">
                        <span class="member-row__text">
                            <strong><?= e($s['title']) ?></strong>
                            <span class="muted">
                                <?= e($s['group_name']) ?> &middot;
                                <?php if ($s['status'] === 'lobby'): ?>
                                    <?= (int) $s['ready_count'] ?> of <?= (int) $s['total'] ?> ready
                                <?php elseif ($s['status'] === 'matched' && $s['matched_name']): ?>
                                    <?= e($s['matched_name']) ?>
                                <?php else: ?>
                                    <?= e(date('j M Y', strtotime($s['created_at']))) ?>
                                <?php endif; ?>
                            </span>
                        </span>
                        <span class="pill <?= e($pillClass) ?>"><?= e($pillText) ?></span>
                        <span class="list-row__chevron" aria-hidden="true">&#8250;</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

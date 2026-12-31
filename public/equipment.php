<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
$u = require_login();
$id = (int)get('id');
$i = equipment_find($id) ?? deny(404);
if ($i['status'] === 'RETIRED' && !is_staff()) deny(404);
if ($_SERVER['REQUEST_METHOD'] === 'POST') handle(function () use ($u, $id) {
    if ($u['role'] !== 'student') deny();
    if (post('action') === 'report') {
        $msg = need(post('message'), 500, 'Description of the issue');
        if (q("SELECT 1 FROM issue_reports WHERE equipment_id=? AND user_id=? AND status='OPEN'", [$id, $u['id']])->fetch()) throw new DomainException('You already have an open report for this item.');
        q('INSERT INTO issue_reports(equipment_id,user_id,message) VALUES(?,?,?)', [$id, $u['id'], $msg]);
        flash('Issue reported. A manager will check it.'); return;
    }
    reservation_create((int)$u['id'], $id, post('start'), post('end'), post('purpose'));
    flash('Request sent. A manager will review it.');
}, "equipment.php?id=$id");
$booked = q("SELECT start_at,end_at FROM reservations WHERE equipment_id=? AND status IN ('APPROVED','CHECKED_OUT','OVERDUE') AND (end_at>UTC_TIMESTAMP() OR status='OVERDUE') ORDER BY start_at", [$id])->fetchAll();
$tz = new DateTimeZone($config['timezone']);
$d = fn(string $m) => (new DateTime($m, $tz))->format('Y-m-d\TH:i');
$displayStatus = equipment_display_status($i);
$img = equipment_image($i['asset_code']);
page_start($i['name']);
echo '<section class="detail-header card">';
if ($img) echo '<img class="detail-img" src="' . e($img) . '" alt="' . e($i['name']) . '">';
echo '<div class="detail-info"><p><span class="tag">' . e($i['asset_code']) . '</span> ' . badge($displayStatus) . '</p><p>' . e($i['description'] ?: 'No description.') . '</p><p class="muted">Condition: ' . e(ucfirst(strtolower($i['item_condition']))) . '</p></div></section><h2>Booked periods</h2>';
foreach ($booked as $b) echo '<p>' . local($b['start_at']) . ' to ' . local($b['end_at']) . '</p>';
if (!$booked) echo '<p>No upcoming bookings.</p>';
if ($u['role'] === 'student' && $i['status'] === 'ACTIVE' && $i['item_condition'] !== 'DAMAGED' && $displayStatus !== 'BORROWED'): ?>
<form method="post" class="card narrow"><h2>Request this item</h2><?= csrf() ?>
<label>Start <input type="datetime-local" name="start" required value="<?= $d('+10 minutes') ?>"></label>
<label>End (maximum <?= MAX_DAYS ?> days) <input type="datetime-local" name="end" required value="<?= $d('+1 day') ?>"></label>
<label>Purpose <textarea name="purpose" maxlength="500" required></textarea></label><button>Send request</button></form>
<?php elseif ($u['role'] !== 'student'): echo '<p>Only students can submit reservation requests.</p>'; else: echo '<p>This item cannot be requested right now.</p>'; endif;
if ($u['role'] === 'student') echo '<form method="post" class="card narrow" id="report"><h2>Report an issue</h2>' . csrf() . '<input type="hidden" name="action" value="report"><label>What is wrong? <textarea name="message" maxlength="500" required></textarea></label><button>Send report</button></form>';
page_end();

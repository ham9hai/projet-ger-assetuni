<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
$u = require_role('manager', 'admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') handle(function () use ($u) {
    if (post('action') === 'resolve') q("UPDATE issue_reports SET status='RESOLVED' WHERE id=?", [(int)post('id')]);
    else reservation_action(post('action'), (int)post('id'), $u);
    flash('Saved.');
}, 'manage.php');
page_start('Requests and loans');
echo '<section class="banner card"><img src="assets/images/lab-robotics.jpg" alt="University robotics and electronics laboratory"><div class="banner-text"><h2>Staff Operations</h2><p>Review pending requests, manage checkouts and returns, and resolve reported issues.</p><a class="btn-link" href="inventory.php">Manage inventory</a></div></section>';
news_slider();
usage_charts();
$issues = q("SELECT i.id,i.message,e.asset_code,u.full_name FROM issue_reports i JOIN equipment e ON e.id=i.equipment_id JOIN users u ON u.id=i.user_id WHERE i.status='OPEN' ORDER BY i.id")->fetchAll();
echo '<h2>Reported issues (' . count($issues) . ')</h2>';
foreach ($issues as $x) echo '<article class="card"><p><span class="tag">' . e($x['asset_code']) . '</span> from ' . e($x['full_name']) . '</p><p>' . e($x['message']) . '</p>' . button('resolve', (int)$x['id'], 'Mark resolved') . '</article>';
$sections = ['Pending requests'=>"'PENDING'", 'Ready for checkout'=>"'APPROVED'", 'On loan'=>"'OVERDUE','CHECKED_OUT'"];
foreach ($sections as $title => $in) {
    $rows = q("SELECT r.*,e.name,e.asset_code,u.full_name FROM reservations r JOIN equipment e ON e.id=r.equipment_id JOIN users u ON u.id=r.user_id WHERE r.status IN ($in) ORDER BY r.start_at")->fetchAll();
    echo "<h2>$title (" . count($rows) . ')</h2>';
    foreach ($rows as $r) {
        $id = (int)$r['id'];
        echo '<article class="card"><p><span class="tag">' . e($r['asset_code']) . '</span> <b>' . e($r['name']) . '</b> for ' . e($r['full_name']) . ' ' . badge($r['status']) . '</p><p>' . local($r['start_at']) . ' to ' . local($r['end_at']) . '</p><p>' . e($r['purpose']) . '</p><div class="actions">';
        if ($r['status'] === 'PENDING') echo button('approve', $id, 'Approve') . button('reject', $id, 'Reject', 'danger');
        elseif ($r['status'] === 'APPROVED') echo button('checkout', $id, 'Record checkout') . button('cancel', $id, 'Cancel booking', 'danger');
        else echo '<form method="post" class="filters">' . csrf() . '<input type="hidden" name="action" value="return"><input type="hidden" name="id" value="' . $id . '"><label>Condition <select name="condition"><option value="GOOD">Good</option><option value="DAMAGED">Damaged</option></select></label><label>Notes <input name="notes" maxlength="500"></label><button>Record return</button></form>';
        echo '</div></article>';
    }
}
echo '<h2>Recent history</h2><div class="scroll"><table><tr><th>Item</th><th>User</th><th>Status</th><th>Returned</th><th>Condition</th></tr>';
foreach (q("SELECT r.status,e.asset_code,u.full_name,l.returned_at,l.return_condition FROM reservations r JOIN equipment e ON e.id=r.equipment_id JOIN users u ON u.id=r.user_id LEFT JOIN loans l ON l.reservation_id=r.id WHERE r.status IN ('RETURNED','REJECTED','CANCELLED') ORDER BY r.id DESC LIMIT 30") as $h)
    echo '<tr><td>' . e($h['asset_code']) . '</td><td>' . e($h['full_name']) . '</td><td>' . badge($h['status']) . '</td><td>' . ($h['returned_at'] ? local($h['returned_at']) : '') . '</td><td>' . e($h['return_condition']) . '</td></tr>';
echo '</table></div>'; page_end();

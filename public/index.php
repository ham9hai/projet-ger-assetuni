<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
$u = require_role('student');
if ($_SERVER['REQUEST_METHOD'] === 'POST') handle(function () use ($u) {
    if (post('action') !== 'cancel') deny();
    if (!q('SELECT 1 FROM reservations WHERE id=? AND user_id=?', [(int)post('id'), $u['id']])->fetch()) deny(404);
    reservation_action('cancel', (int)post('id'), $u); flash('Request cancelled.');
}, 'index.php');
$rows = q('SELECT r.*,e.name,e.asset_code FROM reservations r JOIN equipment e ON e.id=r.equipment_id WHERE r.user_id=? ORDER BY r.created_at DESC', [$u['id']])->fetchAll();
$n = array_count_values(array_column($rows, 'status'));
page_start('My reservations');
echo '<section class="banner card"><img src="assets/images/lab-students.jpg" alt="Students working in the university computer lab"><div class="banner-text"><h2>Student Workspace</h2><p>Track your pending requests, active loans, and due dates in one place.</p><a class="btn-link" href="catalogue.php">Browse equipment</a></div></section>';
news_slider();
usage_charts();
printf('<p class="summary"><b>%d</b> pending, <b>%d</b> approved, <b>%d</b> on loan, <b>%d</b> overdue</p>', $n['PENDING'] ?? 0, $n['APPROVED'] ?? 0, $n['CHECKED_OUT'] ?? 0, $n['OVERDUE'] ?? 0);
if (!$rows) echo '<p>No reservations yet. <a href="catalogue.php">Choose equipment</a> to make your first request.</p>';
else { echo '<div class="scroll"><table><tr><th>Item</th><th>From</th><th>Due</th><th>Status</th><th></th></tr>';
foreach ($rows as $r) echo '<tr><td><span class="tag">' . e($r['asset_code']) . '</span> ' . e($r['name']) . '</td><td>' . local($r['start_at']) . '</td><td>' . local($r['end_at']) . '</td><td>' . badge($r['status']) . '</td><td>'
    . ($r['status'] === 'PENDING' ? button('cancel', (int)$r['id'], 'Cancel request', 'danger') : '') . '</td></tr>';
echo '</table></div>'; }
page_end();

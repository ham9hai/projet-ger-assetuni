<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
require_role('manager', 'admin');
$id = (int)get('id');
$i = $id ? (equipment_find($id) ?? deny(404)) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') handle(function () use ($id) {
    if (post('action') === 'lab') {
        q('INSERT INTO laboratories(name,location) VALUES(?,?)', [need(post('name'), 100, 'Name'), need(post('location'), 100, 'Location')]);
        flash('Laboratory added.'); return;
    }
    $v = [need(post('asset_code'), 30, 'Asset code'), need(post('name'), 100, 'Name'), need(post('category'), 60, 'Category'), post('description'), (int)post('lab_id'), post('item_condition')];
    $status = post('status');
    if (strlen($v[3]) > 1000 || !in_array($status, ['ACTIVE','MAINTENANCE','RETIRED'], true) || !in_array($v[5], ['GOOD','FAIR','DAMAGED'], true))
        throw new DomainException('Check the description, condition and status.');
    if (!q('SELECT 1 FROM laboratories WHERE id=?', [$v[4]])->fetch()) throw new DomainException('Choose a laboratory.');
    transaction(function () use ($id, $v, $status) {
        if ($id) {
            equipment_find($id, true) ?? throw new DomainException('Item not found.');
            if (equipment_is_borrowed($id)) throw new DomainException('Record the return before editing a borrowed item.');
            q('UPDATE equipment SET asset_code=?,name=?,category=?,description=?,lab_id=?,item_condition=?,status=? WHERE id=?', [...$v, $status, $id]);
        } else q('INSERT INTO equipment(asset_code,name,category,description,lab_id,item_condition,status,created_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP())', [...$v, $status]);
        log_event('EQUIPMENT_SAVE', 'OK', 'equipment', $id ?: null);
    });
    flash('Equipment saved.');
}, 'inventory.php');
page_start($i ? 'Edit equipment' : 'Inventory'); ?>
<form method="post" class="card narrow"><h2><?= $i ? 'Item details' : 'Add equipment' ?></h2><?= csrf() ?>
<?php foreach (['asset_code'=>['Asset code',30], 'name'=>['Name',100], 'category'=>['Category',60]] as $k => [$label, $max])
    echo "<label>$label <input name=\"$k\" maxlength=\"$max\" required value=\"" . e($i[$k] ?? '') . '"></label>'; ?>
<label>Condition <select name="item_condition"><?php foreach (['GOOD','FAIR','DAMAGED'] as $c) echo "<option value=\"$c\"" . (($i['item_condition'] ?? 'GOOD') === $c ? ' selected' : '') . '>' . ucfirst(strtolower($c)) . '</option>'; ?></select></label>
<label>Description <textarea name="description" maxlength="1000"><?= e($i['description'] ?? '') ?></textarea></label>
<label>Laboratory <select name="lab_id"><?php foreach (q('SELECT id,name FROM laboratories') as $l) echo '<option value="' . (int)$l['id'] . '"' . (($i['lab_id'] ?? 0) == $l['id'] ? ' selected' : '') . '>' . e($l['name']) . '</option>'; ?></select></label>
<label>Status <select name="status"><?php foreach (['ACTIVE','MAINTENANCE','RETIRED'] as $s) echo "<option value=\"$s\"" . (($i['status'] ?? 'ACTIVE') === $s ? ' selected' : '') . '>' . ucfirst(strtolower($s)) . '</option>'; ?></select></label>
<button>Save equipment</button></form>
<?php if (!$i): $displaySql = equipment_display_status_sql('e'); ?>
<form method="post" class="card narrow"><h2>Add laboratory</h2><?= csrf() ?><input type="hidden" name="action" value="lab">
<label>Name <input name="name" maxlength="100" required></label><label>Location <input name="location" maxlength="100" required></label><button>Add laboratory</button></form>
<h2>All equipment</h2><div class="scroll"><table><tr><th>Code</th><th>Name</th><th>Status</th><th></th></tr>
<?php foreach (q("SELECT e.*, ($displaySql) AS display_status FROM equipment e ORDER BY e.asset_code") as $x) echo '<tr><td><span class="tag">' . e($x['asset_code']) . '</span></td><td>' . e($x['name']) . '</td><td>' . badge($x['display_status']) . '</td><td><a href="inventory.php?id=' . (int)$x['id'] . '">Edit</a></td></tr>'; ?>
</table></div><?php endif; page_end();

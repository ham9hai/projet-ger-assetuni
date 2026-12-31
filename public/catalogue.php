<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') handle(function () {
    if ((user()['role'] ?? '') !== 'manager') deny();
    $id = (int)post('id');
    if (post('action') === 'delete') q('DELETE FROM news WHERE id=?', [$id]);
    else {
        $v = [need(post('title'), 100, 'Title'), need(post('body'), 300, 'Text')];
        if ($id) q('UPDATE news SET title=?,body=? WHERE id=?', [...$v, $id]);
        else q('INSERT INTO news(title,body) VALUES(?,?)', $v);
    }
    flash('News updated.');
}, 'catalogue.php');
$w = ['1=1']; $p = []; $hp = []; $having = '';
if (get('s') !== '') { $w[] = '(e.name LIKE ? OR e.asset_code LIKE ?)'; $like = '%' . addcslashes(get('s'), '%_\\') . '%'; array_push($p, $like, $like); }
foreach (['category'=>'e.category', 'lab'=>'e.lab_id'] as $k => $col) if (get($k) !== '') { $w[] = "$col=?"; $p[] = get($k); }
if (!is_staff()) $w[] = "e.status<>'RETIRED'";
if (get('status') !== '') { $having = ' HAVING display_status=?'; $hp[] = get('status'); }
$displaySql = equipment_display_status_sql('e');
$rows = q("SELECT e.*, l.name AS lab, ($displaySql) AS display_status FROM equipment e JOIN laboratories l ON l.id=e.lab_id WHERE " . implode(' AND ', $w) . $having . ' ORDER BY e.asset_code', [...$p, ...$hp])->fetchAll();
function opts(array $list, string $sel): string { $h = '<option value="">All</option>'; foreach ($list as $v => $t) $h .= '<option value="' . e($v) . '"' . ((string)$v === $sel ? ' selected' : '') . '>' . e($t) . '</option>'; return $h; }
$cats = q('SELECT DISTINCT category,category FROM equipment ORDER BY 1')->fetchAll(PDO::FETCH_KEY_PAIR);
$labs = q('SELECT id,name FROM laboratories ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$st = ['AVAILABLE'=>'Available','RESERVED'=>'Reserved','BORROWED'=>'Borrowed','MAINTENANCE'=>'Maintenance'];
if (is_staff()) $st['RETIRED'] = 'Retired';
page_start('Equipment');
if ($u['role'] === 'manager') {
    echo '<details class="card"><summary>Manage the news slider</summary>';
    foreach ([['id'=>0,'title'=>'','body'=>''], ...q('SELECT * FROM news ORDER BY id DESC')->fetchAll()] as $n)
        echo '<form method="post" class="filters">' . csrf() . '<input type="hidden" name="id" value="' . (int)$n['id'] . '"><label>Title <input name="title" maxlength="100" required value="' . e($n['title']) . '"></label><label>Text <input name="body" maxlength="300" required value="' . e($n['body']) . '"></label><button>' . ($n['id'] ? 'Save' : 'Add news') . '</button>' . ($n['id'] ? '<button class="danger" name="action" value="delete">Delete</button>' : '') . '</form>';
    echo '</details>';
} ?>
<form class="filters"><label>Search <input name="s" value="<?= e(get('s')) ?>"></label>
<label>Category <select name="category"><?= opts($cats, get('category')) ?></select></label>
<label>Laboratory <select name="lab"><?= opts($labs, get('lab')) ?></select></label>
<label>Status <select name="status"><?= opts($st, get('status')) ?></select></label><button>Filter</button></form>
<ul class="grid"><?php foreach ($rows as $i): $img = equipment_image($i['asset_code']); ?>
<li class="card item-card"><?php if ($img): ?><a class="thumb-link" href="equipment.php?id=<?= (int)$i['id'] ?>"><img class="item-thumb" src="<?= e($img) ?>" alt="<?= e($i['name']) ?>"></a><?php endif; ?>
<div class="item-body"><span class="tag"><?= e($i['asset_code']) ?></span><h2><a href="equipment.php?id=<?= (int)$i['id'] ?>"><?= e($i['name']) ?></a></h2>
<p class="muted"><?= e($i['category']) ?><br><?= e($i['lab']) ?><br>Condition: <?= e(ucfirst(strtolower($i['item_condition']))) ?></p>
<div class="item-footer"><?= badge($i['display_status']) ?><?php if ($u['role'] === 'student'): ?> <a class="small-link" href="equipment.php?id=<?= (int)$i['id'] ?>#report">Report an issue</a><?php endif; ?></div></div></li>
<?php endforeach; ?></ul>
<?php if (!$rows) echo '<p>No equipment matches. <a href="catalogue.php">Clear the filters</a>.</p>'; page_end();

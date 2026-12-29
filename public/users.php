<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
$u = require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') handle(function () use ($u) {
    $id = (int)post('id'); $role = post('role'); $action = post('action');
    if (!in_array($action, ['create','toggle','role'], true)) throw new DomainException('Unknown action.');
    if (!in_array($role, ['student','manager','admin'], true) && $action !== 'toggle') throw new DomainException('Choose a valid role.');
    if ($action === 'create') {
        $email = strtolower(need(post('email'), 190, 'Email')); $pw = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10 || strlen($pw) > 72) throw new DomainException('Use a valid email and a password of 10 to 72 characters.');
        q('INSERT INTO users(full_name,email,password_hash,role,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())', [need(post('name'), 100, 'Name'), $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
    } else {
        if ($id === (int)$u['id']) throw new DomainException('You cannot change your own account.');
        if ($action === 'toggle') q('UPDATE users SET is_active=1-is_active WHERE id=?', [$id]);
        else q('UPDATE users SET role=? WHERE id=?', [$role, $id]);
    }
    log_event('ACCOUNT_' . ($action === 'create' ? 'CREATE' : 'CHANGE'), 'OK', 'user', $id ?: null);
    flash('Account saved.');
}, 'users.php');
function roles(string $sel = 'student'): string { $h = '<select name="role" aria-label="Role">'; foreach (['student','manager','admin'] as $r) $h .= "<option value=\"$r\"" . ($r === $sel ? ' selected' : '') . '>' . ucfirst($r) . '</option>'; return $h . '</select>'; }
page_start('Accounts'); ?>
<form method="post" class="card narrow"><h2>Create demo account</h2><?= csrf() ?><input type="hidden" name="action" value="create">
<label>Full name <input name="name" maxlength="100" required></label><label>Email <input type="email" name="email" required></label>
<label>Password <input type="password" name="password" minlength="10" maxlength="72" required autocomplete="new-password"></label><label>Role <?= roles() ?></label><button>Create account</button></form>
<div class="scroll"><table><tr><th>Name</th><th>Email</th><th>Role</th><th>Access</th></tr>
<?php foreach (q('SELECT * FROM users ORDER BY full_name') as $x) {
    $id = (int)$x['id'];
    echo '<tr><td>' . e($x['full_name']) . '</td><td>' . e($x['email']) . '</td><td><form method="post" class="actions">' . csrf() . '<input type="hidden" name="action" value="role"><input type="hidden" name="id" value="' . $id . '">' . roles($x['role']) . '<button>Save role</button></form></td><td>' . button('toggle', $id, $x['is_active'] ? 'Deactivate' : 'Reactivate', $x['is_active'] ? 'danger' : '') . '</td></tr>';
} ?></table></div>
<h2>Recent activity</h2><div class="scroll"><table><tr><th>When</th><th>User ID</th><th>Event</th><th>Object</th><th>Outcome</th></tr>
<?php foreach (q('SELECT * FROM security_events ORDER BY id DESC LIMIT 40') as $v) echo '<tr><td>' . local($v['created_at']) . '</td><td>' . e($v['actor_user_id']) . '</td><td>' . e($v['event_type']) . '</td><td>' . e(trim($v['object_type'] . ' ' . $v['object_id'])) . '</td><td>' . e($v['outcome']) . '</td></tr>';
echo '</table></div>'; page_end();

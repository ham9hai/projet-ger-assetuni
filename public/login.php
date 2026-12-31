<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
if ($u = user()) go($u['role'] === 'student' ? 'index.php' : 'manage.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = substr(strtolower(post('email')), 0, 190);
    $ip = $_SERVER['REMOTE_ADDR'];
    $count = fn(string $w, array $p) => (int)q("SELECT COUNT(*) FROM security_events WHERE event_type='LOGIN' AND outcome='FAIL' AND created_at > UTC_TIMESTAMP() - INTERVAL 15 MINUTE AND $w", $p)->fetchColumn();
    if ($count('ip=? AND detail=?', [$ip, $email]) >= 5 || $count('ip=?', [$ip]) >= 20) {
        flash('Too many attempts. Wait 15 minutes and try again.', 'error'); go('login.php');
    }
    $u = q('SELECT id,password_hash,role FROM users WHERE email=? AND is_active=1', [$email])->fetch();
    // Verify against a precomputed dummy hash when unknown, to keep timing similar.
    static $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    $ok = password_verify((string)($_POST['password'] ?? ''), $u['password_hash'] ?? $dummyHash);
    if ($u && $ok) {
        session_regenerate_id(true);
        $_SESSION = ['uid'=>$u['id'], 'born'=>time(), 'seen'=>time(), 'csrf'=>bin2hex(random_bytes(32))];
        log_event('LOGIN', 'OK');
        go($u['role'] === 'student' ? 'index.php' : 'manage.php');
    }
    log_event('LOGIN', 'FAIL', detail: $email);
    flash('Email or password is incorrect.', 'error'); go('login.php');
}
page_start('Sign in'); ?>
<section class="auth-panel card">
  <div class="auth-media" aria-hidden="true">
    <img class="img-light" src="assets/images/lab-computer-light.jpg" alt="">
    <img class="img-dark" src="assets/images/lab-computer-dark.jpg" alt="">
  </div>
  <form method="post" class="auth-form">
    <h2>Welcome back</h2>
    <p class="muted">Sign in with your university lab account to browse equipment and manage reservations.</p>
    <?= csrf() ?>
    <label>Email <input type="email" name="email" required autocomplete="username"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button>Sign in</button>
  </form>
</section>
<?php page_end();

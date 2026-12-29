<?php
declare(strict_types=1);
ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
    http_response_code(500);
    exit('Something went wrong. Please try again.');
});
$config = require __DIR__ . '/../config.php';
$db = new PDO($config['dsn'], $config['user'], $config['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$db->exec("SET time_zone = '+00:00'");

function q(string $sql, array $p = []): PDOStatement { global $db; $s = $db->prepare($sql); $s->execute($p); return $s; }
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function get(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function go(string $to): never { header("Location: $to"); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function deny(int $code = 403): never { log_event('DENIED', 'DENIED', detail: substr($_SERVER['SCRIPT_NAME'], 0, 190)); http_response_code($code); exit($code === 404 ? 'Not found.' : 'You do not have permission to do this.'); }
function need(string $v, int $max, string $label): string {
    if ($v === '' || strlen($v) > $max) throw new DomainException("$label is required (maximum $max characters).");
    return $v;
}
function log_event(string $type, string $outcome, ?string $obj = null, ?int $id = null, ?string $detail = null): void {
    q('INSERT INTO security_events(actor_user_id,event_type,object_type,object_id,detail,ip,created_at,outcome) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP(),?)',
      [$_SESSION['uid'] ?? null, $type, $obj, $id, $detail, $_SERVER['REMOTE_ADDR'] ?? 'cli', $outcome]);
}
function local(string $utc): string {
    global $config;
    return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($config['timezone']))->format('d M Y, H:i');
}
function user(): ?array {
    static $u = false;
    if ($u === false) $u = isset($_SESSION['uid'])
        ? (q('SELECT id,full_name,role FROM users WHERE id=? AND is_active=1', [$_SESSION['uid']])->fetch() ?: null) : null;
    return $u;
}
function require_login(): array { return user() ?? go('login.php'); }
function require_role(string ...$roles): array { $u = require_login(); if (!in_array($u['role'], $roles, true)) deny(); return $u; }
function is_staff(): bool { return in_array(user()['role'] ?? '', ['manager','admin'], true); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
// Runs a state-changing handler; business errors become messages.
function handle(callable $fn, string $back): never {
    try { $fn(); }
    catch (DomainException $x) { flash($x->getMessage(), 'error'); }
    catch (PDOException $x) {
        if ($x->getCode() !== '23000' || (int)($x->errorInfo[1] ?? 0) !== 1062) throw $x;
        flash('That name, email or asset code already exists.', 'error');
    }
    go($back);
}

if (PHP_SAPI !== 'cli') {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'secure' => $https, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    // 30 minutes idle, 8 hours absolute
    if (isset($_SESSION['uid']) && (time() - $_SESSION['seen'] > 1800 || time() - $_SESSION['born'] > 28800)) {
        $_SESSION = []; session_regenerate_id(true); flash('Session expired. Sign in again.', 'error');
    }
    $_SESSION['seen'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], post('csrf'))) {
        log_event('CSRF', 'DENIED'); http_response_code(403); exit('Invalid form token. Reload the page and try again.');
    }
    q("UPDATE reservations SET status='OVERDUE' WHERE status='CHECKED_OUT' AND end_at < UTC_TIMESTAMP()");
}

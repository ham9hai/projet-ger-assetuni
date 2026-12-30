<?php
require_once __DIR__ . '/extras.php';
function page_start(string $title): void {
    $u = user(); $here = basename($_SERVER['SCRIPT_NAME']);
    $nav = [];
    if ($u) {
        if ($u['role'] === 'student') $nav['index.php'] = 'My reservations';
        $nav['catalogue.php'] = 'Equipment';
    }
    if (is_staff()) $nav += ['manage.php'=>'Requests and loans', 'inventory.php'=>'Inventory'];
    if (($u['role'] ?? '') === 'admin') $nav['users.php'] = 'Accounts';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . e($title) . ' | LabReserve</title><script src="assets/theme.js"></script><link rel="stylesheet" href="assets/style.css"></head><body>'
       . '<a class="skip" href="#main">Skip to content</a><header><strong>LabReserve</strong><nav>';
    foreach ($nav as $file => $label) echo '<a href="' . $file . '"' . ($here === $file ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    echo '</nav><button type="button" id="theme" class="quiet">Dark theme</button>';
    if ($u) echo '<form method="post" action="logout.php">' . csrf() . '<button class="quiet">Sign out (' . e($u['full_name']) . ')</button></form>';
    echo '</header><main id="main"><h1>' . e($title) . '</h1>';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) echo '<p class="flash ' . e($type) . '" role="status">' . e($msg) . '</p>';
    unset($_SESSION['flash']);
}
function page_end(): void { echo '</main></body></html>'; }
function badge(string $s): string { return '<span class="badge ' . e($s) . '">' . e(ucfirst(strtolower(str_replace('_', ' ', $s)))) . '</span>'; }
function button(string $action, int $id, string $label, string $class = ''): string {
    return '<form method="post">' . csrf() . '<input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . $id . '"><button class="' . $class . '">' . $label . '</button></form>';
}

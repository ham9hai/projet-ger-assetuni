<?php
require __DIR__ . "/../includes/app.php";
require __DIR__ . "/../includes/layout.php";
require __DIR__ . "/../includes/reservations.php";
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go($u['role'] === 'student' ? 'index.php' : 'manage.php');
log_event('LOGOUT', 'OK');
$_SESSION = [];
setcookie(session_name(), '', ['expires'=>1, 'path'=>'/']);
session_destroy();
go('login.php');

<?php
require_once __DIR__ . '/core/core.php';

$lang = $_SESSION['lang'] ?? null;
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
session_start();
if ($lang) {
    $_SESSION['lang'] = $lang;
}
$_SESSION['success'] = msg('login.bye');
redirect('index.php');

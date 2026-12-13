<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';

require_post();
verify_csrf();

$email = strtolower(trim(strip_tags((string) ($_POST['email'] ?? ''))));
$password = (string) ($_POST['password'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 72) {
    $_SESSION['old_email'] = $email;
    $_SESSION['error'] = msg('login.err_wrong');
    redirect('views/login.php');
}
$result = (new UserController())->login($email, $password, get_ip());
if (!$result['success']) {
    $_SESSION['old_email'] = $email;
    $_SESSION['error'] = msg($result['error'], $result['values'] ?? []);
    redirect('views/login.php');
}

$user = $result['user'];
$back = $_SESSION['after_login'] ?? '';
$lang = $_SESSION['lang'] ?? null;
session_regenerate_id(true);
$_SESSION = $lang ? ['lang' => $lang] : [];
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['success'] = msg('login.success', ['name' => explode(' ', $user['full_name'])[0]]);

if ($user['role'] === 'admin') {
    redirect('views/admin/admin_dashboard.php');
}
// Go back
$base = parse_url(BASE_URL, PHP_URL_PATH) ?? '';
if (is_string($back) && $back !== '' && str_starts_with($back, $base . '/views/') && !str_contains($back, '/admin/')) {
    header('Location: ' . $back);
    exit;
}
redirect('index.php');

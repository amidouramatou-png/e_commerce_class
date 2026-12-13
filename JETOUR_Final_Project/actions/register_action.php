<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';

require_post();
verify_csrf();

// Robot trap
if (!empty($_POST['website'])) {
    redirect('index.php');
}
[$data, $errors] = UserController::validateRegistration($_POST);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = array_diff_key($data, ['password' => 1]);
    $_SESSION['error'] = msg('reg.err_fix');
    redirect('views/register.php');
}
$result = (new UserController())->register($data);
if (!$result['success']) {
    $_SESSION['old'] = array_diff_key($data, ['password' => 1]);
    $_SESSION['error'] = msg($result['error']);
    redirect('views/register.php');
}

// Go to login
$_SESSION['success'] = msg('reg.done_login', ['name' => explode(' ', $result['user']['full_name'])[0]]);
$_SESSION['old_email'] = $result['user']['email'];
redirect('views/login.php');

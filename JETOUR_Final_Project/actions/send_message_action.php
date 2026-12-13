<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/MessageController.php';

require_post();
verify_csrf();

// Robot trap
if (!empty($_POST['website'])) {
    redirect('views/contact.php');
}
[$data, $errors] = MessageController::validate($_POST);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = $data;
    $_SESSION['error'] = msg('reg.err_fix');
    redirect('views/contact.php');
}
$result = (new MessageController())->send(is_logged_in() ? (int) $_SESSION['user_id'] : null, $data, get_ip());
$_SESSION[$result['success'] ? 'success' : 'error'] = msg($result['success'] ? 'con.sent' : $result['error']);
if (!$result['success']) {
    $_SESSION['old'] = $data;
}
redirect('views/contact.php');

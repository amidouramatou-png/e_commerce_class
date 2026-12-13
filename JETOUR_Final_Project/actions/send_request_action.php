<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/RequestController.php';

require_client();
require_post();
verify_csrf();

[$data, $errors] = RequestController::validate($_POST);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = $_POST;
    $_SESSION['error'] = msg('reg.err_fix');
    redirect('views/request_vehicle.php?kind=' . $data['kind']);
}
$result = (new RequestController())->create((int) $_SESSION['user_id'], $data);
if (!$result['success']) {
    $_SESSION['error'] = msg($result['error']);
    redirect('views/request_vehicle.php?kind=' . $data['kind']);
}
$_SESSION['success'] = msg('req.sent');
redirect('views/account/my_requests.php');

<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/OrderController.php';

require_client();
require_post();
verify_csrf();

$vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
$requestId = (int) ($_POST['request_id'] ?? 0);
$back = 'views/checkout.php?' . ($requestId > 0 ? 'request=' . $requestId : 'vehicle=' . $vehicleId);
$orders = new OrderController();
$src = $orders->source($vehicleId, $requestId, (int) $_SESSION['user_id']);
if ($src === null) {
    $_SESSION['error'] = msg('chk.err_unavailable');
    redirect($requestId > 0 ? 'views/account/my_requests.php' : 'views/all_vehicles.php');
}
[$data, $errors] = OrderController::validateCheckout($_POST, $src);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = $_POST;
    $_SESSION['error'] = msg('reg.err_fix');
    redirect($back);
}
$result = $orders->create((int) $_SESSION['user_id'], $src, $data);
if (!$result['success']) {
    $_SESSION['error'] = msg($result['error']);
    redirect('views/account/my_requests.php');
}
redirect('views/payment.php?order=' . $result['id']);

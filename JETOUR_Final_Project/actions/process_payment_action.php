<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';

require_client();
require_post();
verify_csrf();

$id = (int) ($_POST['order'] ?? 0);
$user = (new UserController())->getUser((int) $_SESSION['user_id']);
$result = (new PaymentController())->start($id, $user);
if (!$result['success']) {
    $_SESSION['error'] = msg($result['error']);
    redirect('views/payment.php?order=' . $id);
}
// Payment gateway
if (str_starts_with($result['url'], BASE_URL . '/') || str_starts_with($result['url'], 'https://checkout.paystack.com/')) {
    header('Location: ' . $result['url']);
    exit;
}
$_SESSION['error'] = msg('pay.err_gateway');
redirect('views/payment.php?order=' . $id);

<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';

require_client();
require_post();
verify_csrf();

$ref = (string) ($_POST['ref'] ?? '');
$method = ($_POST['method'] ?? '') === 'card' ? 'card' : 'mobile_money';
$number = trim((string) ($_POST['number'] ?? ''));
$digits = preg_replace('/\D/u', '', $number);
if (($method === 'card' && !preg_match('/^\d{12,19}$/', $digits)) || ($method === 'mobile_money' && !preg_match('/^\d{8,15}$/', $digits))) {
    $_SESSION['error'] = msg('pay.err_number');
    redirect('views/pay_simulation.php?ref=' . rawurlencode($ref));
}
$r = (new PaymentController())->simulate($ref, (int) $_SESSION['user_id'], $method, $number);
redirect('views/payment_status.php?ref=' . rawurlencode($ref));

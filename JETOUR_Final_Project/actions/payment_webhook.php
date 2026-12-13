<?php
/*
 * AI declaration
 * Paystack webhook signature check: helping by AI, AI explained it to me and debugged it.

 */
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';

// Paystack webhook
$raw = (string) file_get_contents('php://input');
$sig = (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '');
if (!PaystackGateway::validSignature($raw, $sig)) {
    error_log('Paystack webhook refused (bad signature) from ' . get_ip());
    http_response_code(401);
    exit;
}
$event = json_decode($raw, true);
$ref = (string) ($event['data']['reference'] ?? '');
if (($event['event'] ?? '') === 'charge.success' && preg_match(PaymentController::REF_PATTERN, $ref)) {
    (new PaymentController())->verifyPaystack($ref);
}
http_response_code(200);
echo 'OK';

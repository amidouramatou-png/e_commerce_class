<?php
/*
 * AI declaration
 * Paystack return and verify:helping by AI, AI explained it to me and debugged it.
 */
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';

// Paystack return
$ref = is_string($_GET['reference'] ?? null) ? $_GET['reference'] : '';
if (!preg_match(PaymentController::REF_PATTERN, $ref)) {
    redirect('index.php');
}
(new PaymentController())->verifyPaystack($ref);
redirect('views/payment_status.php?ref=' . rawurlencode($ref));

<?php
/*
 * AI declaration
 * dueNow() (deposit / balance):helping by AI, AI explained it to me.
 * complete(): helping by AI, AI explained it to me.
 */
require_once dirname(__DIR__) . '/classes/PaymentClass.php';
require_once dirname(__DIR__) . '/classes/OrderClass.php';
require_once dirname(__DIR__) . '/classes/SimulatedGateway.php';
require_once dirname(__DIR__) . '/classes/PaystackGateway.php';
require_once __DIR__ . '/ReceiptController.php';

class PaymentController
{
    public const REF_PATTERN = '/^JTPAY-[A-F0-9]{16}$/';

    private PaymentClass $payments;
    private SimulatedGateway|PaystackGateway $gateway;

    public function __construct()
    {
        $this->payments = new PaymentClass();
        $this->gateway = (PAYMENT_MODE === 'paystack' && PaystackGateway::isConfigured()) ? new PaystackGateway() : new SimulatedGateway();
    }

    public function isSimulation(): bool
    {
        return $this->gateway instanceof SimulatedGateway;
    }

    // Amount due
    public static function dueNow(array $o): ?array
    {
        if ($o['status'] === 'pending_payment' && (int) $o['amount_paid'] === 0) {
            return ['kind' => $o['pay_plan'] === 'full' ? 'full' : 'deposit', 'amount' => (int) $o['deposit_amount']];
        }
        if ($o['payment_status'] === 'deposit' && !in_array($o['status'], ['cancelled', 'pending_payment'], true)) {
            return ['kind' => 'balance', 'amount' => (int) $o['total'] - (int) $o['amount_paid']];
        }
        return null;
    }

    // Start payment
    public function start(int $orderId, array $user): array
    {
        $o = (new OrderClass())->getForUser($orderId, (int) $user['id']);
        $due = $o ? self::dueNow($o) : null;
        if ($due === null) {
            return ['success' => false, 'error' => 'pay.err_not_payable'];
        }
        $reference = 'JTPAY-' . strtoupper(bin2hex(random_bytes(8)));
        $this->payments->create((int) $user['id'], $orderId, $due['kind'], $due['amount'], $reference, $this->gateway->name());
        $payment = $this->payments->getByReference($reference);
        $res = $this->gateway->start($payment, $user['email']);
        if (!$res['ok']) {
            $this->payments->markFailed((int) $payment['id'], 'Gateway unavailable', '{}');
            return ['success' => false, 'error' => 'pay.err_gateway'];
        }
        return ['success' => true, 'url' => $res['url']];
    }

    // Waiting payment
    public function getPendingForUser(string $reference, int $userId): ?array
    {
        $p = $this->payments->getByReference($reference);
        return ($p !== null && (int) $p['user_id'] === $userId && $p['status'] === 'pending' && $p['provider'] === 'simulation') ? $p : null;
    }

    // Test result
    public function simulate(string $reference, int $userId, string $method, string $number): array
    {
        $p = $this->getPendingForUser($reference, $userId);
        if ($p === null || !$this->isSimulation()) {
            return ['status' => 'failed', 'error' => 'pay.err_not_payable', 'payment' => null];
        }
        $r = (new SimulatedGateway())->charge($method, $number);
        $raw = json_encode(['simulation' => true, 'method' => $method, 'last4' => substr(preg_replace('/\D/u', '', $number), -4)]);
        if ($r['status'] !== 'success') {
            $this->payments->markFailed((int) $p['id'], $r['reason'], $raw);
            return ['status' => 'failed', 'error' => $r['reason'], 'payment' => $p];
        }
        return $this->complete($reference, $r['channel'], $raw);
    }

    // Verify payment
    public function verifyPaystack(string $reference): array
    {
        $p = $this->payments->getByReference($reference);
        if ($p === null || $p['provider'] !== 'paystack') {
            return ['status' => 'failed', 'error' => 'pay.err_unknown', 'payment' => null];
        }
        if ($p['status'] === 'succeeded') {
            return ['status' => 'success', 'error' => null, 'payment' => $p];
        }
        $r = (new PaystackGateway())->verify($reference, (int) $p['amount']);
        if ($r['status'] === 'success') {
            return $this->complete($reference, $r['channel'], $r['raw']);
        }
        if ($r['status'] === 'failed') {
            $this->payments->markFailed((int) $p['id'], $r['reason'], $r['raw']);
            return ['status' => 'failed', 'error' => $r['reason'], 'payment' => $p];
        }
        return ['status' => 'pending', 'error' => 'pay.pending', 'payment' => $p];
    }

    // Then receipt
    private function complete(string $reference, string $channel, string $raw): array
    {
        try {
            $f = $this->payments->finalize($reference, $channel, $raw);
        } catch (Throwable $e) {
            error_log('Finalize payment failed: ' . $e->getMessage());
            return ['status' => 'failed', 'error' => 'msg.server', 'payment' => null];
        }
        if ($f['done']) {
            (new ReceiptController())->forPayment($f['payment']);
        }
        return ['status' => 'success', 'error' => null, 'payment' => $f['payment'], 'result' => $f['result']];
    }

    public function getByReference(string $reference): ?array
    {
        return $this->payments->getByReference($reference);
    }

    public function listForOrder(int $orderId): array
    {
        return $this->payments->listForOrder($orderId);
    }

    public function adminList(string $filter): array
    {
        return $this->payments->adminList($filter);
    }

    public function markRefunded(int $id, string $how): ?array
    {
        return $this->payments->markRefunded($id, $how);
    }
}

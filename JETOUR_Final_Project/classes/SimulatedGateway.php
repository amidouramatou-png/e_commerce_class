<?php
// Test mode
class SimulatedGateway
{
    public function name(): string
    {
        return 'simulation';
    }

    // Test page
    public function start(array $payment, string $email): array
    {
        return ['ok' => true, 'url' => url('views/pay_simulation.php?ref=' . rawurlencode($payment['reference']))];
    }

    // Test result
    public function charge(string $method, string $number): array
    {
        $digits = preg_replace('/\D/u', '', $number);
        if ($method === 'card' && !self::luhn($digits)) {
            return ['status' => 'failed', 'reason' => 'pay.reason_card', 'channel' => 'card'];
        }
        if (str_ends_with($digits, '0002')) {
            return ['status' => 'failed', 'reason' => 'pay.reason_declined', 'channel' => $method];
        }
        return ['status' => 'success', 'reason' => null, 'channel' => $method];
    }

    // Card check
    public static function luhn(string $digits): bool
    {
        if (!preg_match('/^\d{12,19}$/', $digits)) {
            return false;
        }
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = (int) $digits[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = !$alt;
        }
        return $sum % 10 === 0;
    }
}

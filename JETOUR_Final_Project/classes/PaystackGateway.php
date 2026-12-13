<?php
/*
 * AI declaration
 * start(), verify(): helping by AI, AI explained it to me.
 * validSignature() (HMAC SHA512): helping by AI, AI explained it to me.
 */
require_once dirname(__DIR__) . '/core/payment_cred.php';

// Paystack
class PaystackGateway
{
    private string $api;

    public function __construct()
    {
        $this->api = defined('PAYSTACK_API_BASE') ? PAYSTACK_API_BASE : 'https://api.paystack.co';
    }

    public static function isConfigured(): bool
    {
        return PAYSTACK_SECRET_KEY !== '';
    }

    public function name(): string
    {
        return 'paystack';
    }

    // Card, MoMo
    public function start(array $payment, string $email): array
    {
        $res = $this->call('POST', '/transaction/initialize', [
            'email'        => $email,
            'amount'       => (int) $payment['amount'] * 100,
            'currency'     => PAYSTACK_CURRENCY,
            'channels'     => ['card', 'mobile_money'],
            'reference'    => $payment['reference'],
            'callback_url' => url('actions/paystack_callback.php'),
            'metadata'     => ['order_id' => (int) $payment['order_id'], 'kind' => $payment['kind']],
        ]);
        if (!empty($res['status']) && !empty($res['data']['authorization_url'])) {
            return ['ok' => true, 'url' => $res['data']['authorization_url']];
        }
        error_log('Paystack initialize failed: ' . json_encode($res));
        return ['ok' => false, 'url' => null];
    }

    // Verify payment
    public function verify(string $reference, int $expectedAmount): array
    {
        $res = $this->call('GET', '/transaction/verify/' . rawurlencode($reference));
        $d = $res['data'] ?? [];
        $raw = json_encode(['status' => $d['status'] ?? null, 'amount' => $d['amount'] ?? null, 'currency' => $d['currency'] ?? null, 'channel' => $d['channel'] ?? null]);
        if (($d['status'] ?? '') === 'success') {
            if ((int) ($d['amount'] ?? 0) !== $expectedAmount * 100 || ($d['currency'] ?? '') !== PAYSTACK_CURRENCY) {
                return ['status' => 'failed', 'reason' => 'pay.reason_amount', 'channel' => (string) ($d['channel'] ?? ''), 'raw' => $raw];
            }
            return ['status' => 'success', 'reason' => null, 'channel' => (string) ($d['channel'] ?? ''), 'raw' => $raw];
        }
        if (in_array($d['status'] ?? '', ['failed', 'abandoned', 'reversed'], true)) {
            return ['status' => 'failed', 'reason' => 'pay.reason_declined', 'channel' => (string) ($d['channel'] ?? ''), 'raw' => $raw];
        }
        return ['status' => 'pending', 'reason' => null, 'channel' => '', 'raw' => $raw];
    }

    // Check signature
    public static function validSignature(string $rawBody, string $signature): bool
    {
        return PAYSTACK_SECRET_KEY !== '' && $signature !== '' && hash_equals(hash_hmac('sha512', $rawBody, PAYSTACK_SECRET_KEY), $signature);
    }

    private function call(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init($this->api . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Content-Type: application/json'],
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $out = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($out === false || $code === 0) {
            error_log('Paystack unreachable: ' . $path);
            return [];
        }
        return json_decode((string) $out, true) ?: [];
    }
}

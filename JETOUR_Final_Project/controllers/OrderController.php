<?php
/*
 * AI declaration
 * nextStatus(), advance(): helping by AI, AI explained it to me.
 * requestCancel(): helping by AI, AI explained it to me and debugged it.
 */
require_once dirname(__DIR__) . '/classes/OrderClass.php';
require_once dirname(__DIR__) . '/classes/RequestClass.php';
require_once dirname(__DIR__) . '/classes/MessageClass.php';
require_once dirname(__DIR__) . '/classes/Mailer.php';
require_once __DIR__ . '/VehicleController.php';

class OrderController
{
    // Order steps
    public const FLOW = [
        'benin' => ['placed', 'confirmed', 'transit', 'arrived', 'ready', 'completed'],
        'china' => ['placed', 'confirmed', 'shipping', 'transit', 'arrived', 'ready', 'completed'],
    ];

    private OrderClass $orders;

    public function __construct()
    {
        $this->orders = new OrderClass();
    }

    // What to buy
    public function source(int $vehicleId, int $requestId, int $userId): ?array
    {
        if ($requestId > 0) {
            $r = (new RequestClass())->getForUser($requestId, $userId);
            if ($r === null || $r['status'] !== 'quoted') {
                return null;
            }
            return ['type' => 'request', 'id' => (int) $r['id'], 'vehicle_id' => null, 'name' => $r['quote_model'], 'origin' => $r['quote_origin'] ?? 'benin',
                    'price' => (int) $r['quote_price'], 'cost' => null, 'import_fee' => (int) $r['quote_fee'], 'colours' => [], 'colour' => $r['colour'],
                    'days' => (int) $r['quote_days'], 'cover' => null, 'ref' => $r['request_ref']];
        }
        $v = (new VehicleController())->getOnline($vehicleId);
        if ($v === null || (int) $v['stock'] < 1) {
            return null;
        }
        $colours = $v['colours'] ? array_map('trim', explode(',', $v['colours'])) : [];
        return ['type' => 'vehicle', 'id' => (int) $v['id'], 'vehicle_id' => (int) $v['id'], 'name' => $v['name'], 'origin' => 'benin',
                'price' => (int) $v['price'], 'cost' => $v['cost_price'] !== null ? (int) $v['cost_price'] : null, 'import_fee' => 0,
                'colours' => $colours, 'colour' => null, 'days' => (int) $v['lead_days'], 'cover' => $v['cover'], 'ref' => null];
    }

    // Price lines
    public static function amounts(array $src, string $delivery, bool $paperwork, string $plan): array
    {
        $a = ['unit_price' => $src['price'], 'import_fee' => $src['import_fee'],
              'delivery_fee' => $delivery === 'deliver' ? cfg_int('delivery_fee') : 0, 'paperwork_fee' => $paperwork ? cfg_int('paperwork_fee') : 0];
        $a['total'] = array_sum($a);
        $pct = max(1, min(100, cfg_int('deposit_percent')));
        $a['deposit'] = (int) min($a['total'], max(100, ceil($a['total'] * $pct / 100 / 100) * 100));
        $a['due_now'] = $plan === 'full' ? $a['total'] : $a['deposit'];
        return $a;
    }

    // Checkout form
    public static function validateCheckout(array $post, array $src): array
    {
        $clean = fn (string $k, int $max): string => mb_substr(preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($post[$k] ?? '')))), 0, $max);
        $d = [
            'colour'   => $clean('colour', 60),
            'delivery' => ($post['delivery_method'] ?? '') === 'deliver' ? 'deliver' : (($post['delivery_method'] ?? '') === 'collect' ? 'collect' : ''),
            'address'  => $clean('delivery_address', 255),
            'paperwork' => !empty($post['paperwork']),
            'plan'     => in_array($post['pay_plan'] ?? '', ['deposit', 'full'], true) ? $post['pay_plan'] : '',
            'phone'    => preg_replace('/[\s.\-()]/u', '', $clean('phone', 20)),
            'note'     => $clean('note', 500),
        ];
        $e = [];
        if ($src['colours'] && !in_array($d['colour'], $src['colours'], true)) {
            $e['colour'] = msg('chk.err_colour');
        }
        if (!$src['colours']) {
            $d['colour'] = $src['colour'] ?? '';
        }
        if ($d['delivery'] === '') {
            $e['delivery_method'] = msg('chk.err_delivery');
        } elseif ($d['delivery'] === 'deliver' && mb_strlen($d['address']) < 8) {
            $e['delivery_address'] = msg('chk.err_address');
        }
        if ($d['plan'] === '') {
            $e['pay_plan'] = msg('chk.err_plan');
        }
        if (!preg_match('/^\+?\d{8,15}$/', $d['phone'])) {
            $e['phone'] = msg('reg.err_phone');
        }
        if (empty($post['terms'])) {
            $e['terms'] = msg('chk.err_terms');
        }
        return [$d, $e];
    }

    // New order
    public function create(int $userId, array $src, array $d): array
    {
        if ($src['type'] === 'request' && !(new RequestClass())->setStatus($src['id'], 'quoted', 'accepted')) {
            return ['success' => false, 'error' => 'req.err_not_open'];
        }
        $a = self::amounts($src, $d['delivery'], $d['paperwork'], $d['plan']);
        $id = $this->orders->create([
            'user_id' => $userId, 'vehicle_id' => $src['vehicle_id'], 'request_id' => $src['type'] === 'request' ? $src['id'] : null,
            'vehicle_name' => $src['name'], 'origin' => $src['origin'], 'colour' => $d['colour'] !== '' ? $d['colour'] : null,
            'unit_price' => $a['unit_price'], 'cost_price' => $src['cost'], 'import_fee' => $a['import_fee'],
            'delivery_method' => $d['delivery'], 'delivery_fee' => $a['delivery_fee'], 'delivery_address' => $d['delivery'] === 'deliver' ? $d['address'] : null,
            'paperwork' => $d['paperwork'] ? 1 : 0, 'paperwork_fee' => $a['paperwork_fee'], 'total' => $a['total'],
            'pay_plan' => $d['plan'], 'deposit_amount' => $a['due_now'], 'phone' => $d['phone'], 'note' => $d['note'] !== '' ? $d['note'] : null,
        ]);
        return ['success' => true, 'id' => $id];
    }

    public function get(int $id): ?array
    {
        return $this->orders->get($id);
    }

    public function getForUser(int $id, int $userId): ?array
    {
        return $this->orders->getForUser($id, $userId);
    }

    public function listForUser(int $userId): array
    {
        return $this->orders->listForUser($userId);
    }

    public function events(int $id): array
    {
        return $this->orders->events($id);
    }

    public function adminList(string $status, string $search): array
    {
        $ok = array_merge(['', 'active', 'pending_payment', 'completed', 'cancelled'], self::FLOW['china']);
        return $this->orders->adminList(in_array($status, $ok, true) ? $status : '', mb_substr(trim($search), 0, 60));
    }

    public function pipeline(): array
    {
        return $this->orders->pipeline();
    }

    public function cancelByClient(int $id, int $userId): bool
    {
        $o = $this->orders->getForUser($id, $userId);
        if ($o === null || !$this->orders->cancelUnpaid($id, $userId)) {
            return false;
        }
        // Reopen quote
        if ($o['request_id'] !== null) {
            (new RequestClass())->setStatus((int) $o['request_id'], 'accepted', 'quoted');
        }
        return true;
    }

    // Next step
    public static function nextStatus(array $o): ?string
    {
        $flow = self::FLOW[$o['origin']] ?? self::FLOW['benin'];
        $i = array_search($o['status'], $flow, true);
        return ($i === false || $i === count($flow) - 1) ? null : $flow[$i + 1];
    }

    // Next step
    public function advance(int $id, string $note): array
    {
        $o = $this->orders->get($id);
        $next = $o ? self::nextStatus($o) : null;
        if ($next === null) {
            return ['success' => false, 'error' => 'msg.already'];
        }
        if ($next === 'completed' && $o['payment_status'] !== 'paid') {
            return ['success' => false, 'error' => 'ord.err_not_paid'];
        }
        $note = mb_substr(trim(strip_tags($note)), 0, 255);
        if (!$this->orders->moveStatus($id, $o['status'], $next, $note !== '' ? $note : null)) {
            return ['success' => false, 'error' => 'msg.already'];
        }
        $this->notify($o, $next, $note);
        return ['success' => true, 'status' => $next, 'order' => $o];
    }

    // Cancel request
    public const CANCEL_REQUEST_STATUSES = ['placed', 'confirmed'];

    public function cancelRequested(array $events): bool
    {
        return in_array('cancel_request', array_column($events, 'status'), true);
    }

    // Result
    public function requestCancel(int $id, int $userId, string $reason): array
    {
        $o = $this->orders->getForUser($id, $userId);
        if ($o === null || !in_array($o['status'], self::CANCEL_REQUEST_STATUSES, true)) {
            return ['success' => false, 'error' => 'ord.err_cancel_request'];
        }
        if ($this->cancelRequested($this->orders->events($id))) {
            return ['success' => false, 'error' => 'ord.err_cancel_twice'];
        }
        // Clean reason
        $reason = preg_replace('/\s+/u', ' ', trim(strip_tags($reason)));
        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
            return ['success' => false, 'error' => 'ord.err_reason'];
        }
        $this->orders->addEvent($id, 'cancel_request', mb_substr($reason, 0, 255));
        // Tell admin
        (new MessageClass())->add($userId, $o['full_name'], $o['email'], $o['phone'], msg('ord.cancel_msg', ['ref' => $o['order_ref']]) . "\n" . $reason, get_ip());
        return ['success' => true];
    }

    public function cancelByAdmin(int $id, string $note): bool
    {
        $o = $this->orders->get($id);
        $ok = $o !== null && $this->orders->cancelByAdmin($id, mb_substr(trim(strip_tags($note)), 0, 255));
        if ($ok && $o['status'] !== 'pending_payment') {
            $this->notify($o, 'cancelled', $note);
        }
        return $ok;
    }

    // Public tracking
    public function track(string $ref, string $last4): ?array
    {
        $ref = strtoupper(trim($ref));
        if (!preg_match('/^JT-\d{4}-\d{3,}$/', $ref) || !preg_match('/^\d{4}$/', $last4)) {
            return null;
        }
        $o = $this->orders->getByRef($ref);
        if ($o === null || $o['status'] === 'pending_payment' || !hash_equals(substr(preg_replace('/\D/u', '', $o['phone']), -4), $last4)) {
            return null;
        }
        return ['order' => $o, 'events' => $this->orders->events((int) $o['id'])];
    }

    // Step email
    private function notify(array $o, string $status, string $note): void
    {
        $line = fn (string $lang): string => $this->text($lang, 'st.' . $status . ($status === 'confirmed' ? '_' . $o['origin'] : ''));
        $html = '<div style="font-family:Arial,sans-serif;color:#111;max-width:560px"><h2 style="letter-spacing:3px;color:#d81f26">' . e(brand()) . '</h2>'
              . '<p><strong>' . e($o['order_ref']) . '</strong> · ' . e($o['vehicle_name']) . '</p>'
              . '<p>' . e($line('fr')) . '<br>' . e($line('en')) . '</p>'
              . ($note !== '' ? '<p>' . e($note) . '</p>' : '')
              . '<p><a href="' . e(BASE_URL . '/views/track_order.php?ref=' . rawurlencode($o['order_ref'])) . '">' . e(BASE_URL) . '</a></p></div>';
        (new Mailer())->send($o['email'], $o['full_name'], $o['order_ref'] . ' · ' . $line('fr'), $html);
    }

    private function text(string $lang, string $key): string
    {
        static $t = [];
        $t[$lang] ??= require dirname(__DIR__) . "/core/lang/$lang.php";
        return $t[$lang][$key] ?? $key;
    }
}

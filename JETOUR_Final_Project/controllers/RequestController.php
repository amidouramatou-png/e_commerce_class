<?php
require_once dirname(__DIR__) . '/classes/RequestClass.php';
require_once dirname(__DIR__) . '/classes/Mailer.php';
require_once __DIR__ . '/VehicleController.php';

class RequestController
{
    public const USAGES = ['city', 'family', 'offroad', 'long_trips', 'business'];
    public const FUELS = ['any', 'petrol', 'diesel', 'hybrid', 'electric'];
    public const ORIGINS = ['any', 'benin', 'china'];
    public const MAX_PER_DAY = 5;

    private RequestClass $requests;

    public function __construct()
    {
        $this->requests = new RequestClass();
    }

    // Request form
    public static function validate(array $post): array
    {
        $txt = fn (string $k, int $max): string => mb_substr(preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($post[$k] ?? '')))), 0, $max);
        $num = fn (string $k): string => preg_replace('/[\s.,]/u', '', trim((string) ($post[$k] ?? '')));
        $d = [
            'kind' => ($post['kind'] ?? '') === 'advice' ? 'advice' : 'model',
            'vehicle_id' => (int) ($post['vehicle_id'] ?? 0),
            'model_text' => $txt('model_text', 120),
            'budget' => $num('budget'),
            'seats_needed' => (int) ($post['seats_needed'] ?? 0),
            'usage_type' => in_array($post['usage_type'] ?? '', self::USAGES, true) ? $post['usage_type'] : null,
            'fuel_pref' => in_array($post['fuel_pref'] ?? '', self::FUELS, true) ? $post['fuel_pref'] : 'any',
            'origin_pref' => in_array($post['origin_pref'] ?? '', self::ORIGINS, true) ? $post['origin_pref'] : 'any',
            'colour' => $txt('colour', 60),
            'details' => mb_substr(trim(strip_tags((string) ($post['details'] ?? ''))), 0, 1500),
            'phone' => preg_replace('/[\s.\-()]/u', '', $txt('phone', 20)),
        ];
        $e = [];
        if ($d['kind'] === 'model') {
            if ($d['vehicle_id'] > 0) {
                $v = (new VehicleController())->getOnline($d['vehicle_id']);
                if ($v === null) {
                    $e['vehicle_id'] = msg('req.err_model');
                } else {
                    $d['model_text'] = $v['name'];
                }
            } elseif (mb_strlen($d['model_text']) < 2) {
                $e['model_text'] = msg('req.err_model');
            }
            if ($d['budget'] !== '' && !preg_match('/^[1-9]\d{0,9}$/', $d['budget'])) {
                $e['budget'] = msg('req.err_budget');
            }
        } else {
            if (!preg_match('/^[1-9]\d{0,9}$/', $d['budget'])) {
                $e['budget'] = msg('req.err_budget');
            }
            if (!in_array($d['seats_needed'], [2, 5, 7], true)) {
                $e['seats_needed'] = msg('req.err_seats');
            }
            if ($d['usage_type'] === null) {
                $e['usage_type'] = msg('req.err_usage');
            }
            $d['vehicle_id'] = 0;
        }
        if (!preg_match('/^\+?\d{8,15}$/', $d['phone'])) {
            $e['phone'] = msg('reg.err_phone');
        }
        $d['vehicle_id'] = $d['vehicle_id'] > 0 ? $d['vehicle_id'] : null;
        $d['model_text'] = $d['model_text'] !== '' ? $d['model_text'] : null;
        $d['budget'] = $d['budget'] !== '' ? (int) $d['budget'] : null;
        $d['seats_needed'] = $d['seats_needed'] > 0 ? $d['seats_needed'] : null;
        $d['colour'] = $d['colour'] !== '' ? $d['colour'] : null;
        $d['details'] = $d['details'] !== '' ? $d['details'] : null;
        return [$d, $e];
    }

    public function create(int $userId, array $d): array
    {
        if ($this->requests->countToday($userId) >= self::MAX_PER_DAY) {
            return ['success' => false, 'error' => 'req.err_too_many'];
        }
        $d['user_id'] = $userId;
        return ['success' => true, 'id' => $this->requests->create($d)];
    }

    public function get(int $id): ?array
    {
        return $this->requests->get($id);
    }

    public function getForUser(int $id, int $userId): ?array
    {
        return $this->requests->getForUser($id, $userId);
    }

    public function listForUser(int $userId): array
    {
        return $this->requests->listForUser($userId);
    }

    public function adminList(string $status): array
    {
        return $this->requests->adminList(in_array($status, ['new', 'quoted', 'accepted', 'declined', 'closed'], true) ? $status : '');
    }

    // Quote form
    public static function validateQuote(array $post): array
    {
        $num = fn (string $k): string => preg_replace('/[\s.,]/u', '', trim((string) ($post[$k] ?? '')));
        $q = [
            'quote_model' => mb_substr(preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($post['quote_model'] ?? '')))), 0, 120),
            'quote_origin' => in_array($post['quote_origin'] ?? '', ['benin', 'china'], true) ? $post['quote_origin'] : '',
            'quote_price' => $num('quote_price'), 'quote_fee' => $num('quote_fee'), 'quote_days' => $num('quote_days'),
            'quote_note' => mb_substr(trim(strip_tags((string) ($post['quote_note'] ?? ''))), 0, 500),
        ];
        $e = [];
        if (mb_strlen($q['quote_model']) < 2) {
            $e['quote_model'] = msg('req.err_model');
        }
        if ($q['quote_origin'] === '') {
            $e['quote_origin'] = msg('veh.err_choose');
        }
        if (!preg_match('/^[1-9]\d{0,9}$/', $q['quote_price'])) {
            $e['quote_price'] = msg('veh.err_price');
        }
        if (!preg_match('/^\d{1,9}$/', $q['quote_fee'])) {
            $e['quote_fee'] = msg('set.err_fee');
        }
        if (!preg_match('/^\d{1,3}$/', $q['quote_days']) || (int) $q['quote_days'] < 1) {
            $e['quote_days'] = msg('veh.err_days');
        }
        if (!$e) {
            foreach (['quote_price', 'quote_fee', 'quote_days'] as $k) {
                $q[$k] = (int) $q[$k];
            }
        }
        $q['quote_note'] = $q['quote_note'] !== '' ? $q['quote_note'] : null;
        return [$q, $e];
    }

    public function quote(int $id, array $q): bool
    {
        $r = $this->requests->get($id);
        if ($r === null || !$this->requests->quote($id, $q)) {
            return false;
        }
        $html = '<div style="font-family:Arial,sans-serif;color:#111;max-width:560px"><h2 style="letter-spacing:3px;color:#d81f26">' . e(brand()) . '</h2>'
              . '<p><strong>' . e($r['request_ref']) . '</strong></p><p>' . e($q['quote_model']) . ' · ' . e(money($q['quote_price'] + $q['quote_fee'])) . '</p>'
              . '<p><a href="' . e(BASE_URL . '/views/account/my_requests.php') . '">' . e(BASE_URL) . '</a></p></div>';
        (new Mailer())->send($r['email'], $r['full_name'], $r['request_ref'] . ' · ' . brand(), $html);
        return true;
    }

    public function close(int $id): bool
    {
        return $this->requests->setStatus($id, 'new', 'closed') || $this->requests->setStatus($id, 'quoted', 'closed');
    }

    public function decline(int $id, int $userId): bool
    {
        return $this->requests->getForUser($id, $userId) !== null && $this->requests->setStatus($id, 'quoted', 'declined');
    }
}

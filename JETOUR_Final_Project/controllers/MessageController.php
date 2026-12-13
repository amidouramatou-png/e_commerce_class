<?php
require_once dirname(__DIR__) . '/classes/MessageClass.php';

class MessageController
{
    public const MAX_PER_HOUR = 5;

    private MessageClass $messages;

    public function __construct()
    {
        $this->messages = new MessageClass();
    }

    // Contact form
    public static function validate(array $post): array
    {
        $clean = fn (string $k, int $max): string => mb_substr(preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($post[$k] ?? '')))), 0, $max);
        $d = [
            'full_name' => $clean('full_name', 120),
            'email' => strtolower($clean('email', 190)),
            'phone' => preg_replace('/[\s.\-()]/u', '', $clean('phone', 20)),
            'body' => mb_substr(trim(strip_tags((string) ($post['body'] ?? ''))), 0, 2000),
        ];
        $e = [];
        if (!preg_match("/^[\p{L}][\p{L}\s'’.-]{1,119}$/u", $d['full_name'])) {
            $e['full_name'] = msg('reg.err_name');
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $e['email'] = msg('reg.err_email');
        }
        if ($d['phone'] !== '' && !preg_match('/^\+?\d{8,15}$/', $d['phone'])) {
            $e['phone'] = msg('reg.err_phone');
        }
        if (mb_strlen($d['body']) < 10) {
            $e['body'] = msg('con.err_body');
        }
        return [$d, $e];
    }

    public function send(?int $userId, array $d, string $ip): array
    {
        if ($this->messages->countRecentByIp($ip) >= self::MAX_PER_HOUR) {
            return ['success' => false, 'error' => 'con.err_too_many'];
        }
        $this->messages->add($userId, $d['full_name'], $d['email'], $d['phone'] !== '' ? $d['phone'] : null, $d['body'], $ip);
        return ['success' => true];
    }

    public function all(): array
    {
        return $this->messages->all();
    }

    public function setRead(int $id, bool $read): void
    {
        $this->messages->setRead($id, $read);
    }

    public function delete(int $id): bool
    {
        return $this->messages->delete($id);
    }
}

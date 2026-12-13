<?php
require_once dirname(__DIR__) . '/classes/PasswordResetClass.php';
require_once dirname(__DIR__) . '/classes/UserClass.php';
require_once dirname(__DIR__) . '/classes/Mailer.php';
require_once __DIR__ . '/UserController.php';

class PasswordResetController
{
    public const LINK_MINUTES = 30;
    public const MAX_PER_HOUR = 3;

    private PasswordResetClass $resets;

    public function __construct()
    {
        $this->resets = new PasswordResetClass();
    }

    // Same answer
    public function requestLink(string $email): void
    {
        $user = (new UserClass())->getUserByEmail($email);
        if ($user === null || $user['status'] !== 'active' || $user['role'] !== 'client') {
            return;
        }
        if ($this->resets->countRecent((int) $user['id']) >= self::MAX_PER_HOUR) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $this->resets->create((int) $user['id'], hash('sha256', $token), self::LINK_MINUTES);

        $link = BASE_URL . '/views/reset_password.php?token=' . $token;
        $html = '<div style="font-family:Arial,sans-serif;color:#111111;max-width:520px">'
              . '<h2 style="color:#111111;letter-spacing:3px">' . e(brand()) . '</h2>'
              . '<p>' . e(msg('reset.mail_hello', ['name' => $user['full_name']])) . '</p>'
              . '<p>' . e(msg('reset.mail_text', ['minutes' => self::LINK_MINUTES])) . '</p>'
              . '<p><a href="' . e($link) . '" style="display:inline-block;background:#111111;color:#fff;padding:12px 22px;text-decoration:none">'
              . e(msg('reset.mail_button')) . '</a></p>'
              . '<p style="font-size:13px;color:#777">' . e(msg('reset.mail_ignore')) . '</p></div>';

        (new Mailer())->send($user['email'], $user['full_name'], msg('reset.mail_subject'), $html);
    }

    // Valid link
    public function checkLink(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->resets->getValid(hash('sha256', $token));
    }

    // New password
    public function resetPassword(string $token, string $new, string $confirm): array
    {
        $reset = $this->checkLink($token);
        if ($reset === null) {
            return ['success' => false, 'expired' => true];
        }
        $errors = UserController::checkNewPassword($new, $confirm);
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }
        $this->resets->useLink((int) $reset['id'], (int) $reset['user_id'], password_hash($new, PASSWORD_DEFAULT));
        return ['success' => true, 'email' => $reset['email']];
    }
}

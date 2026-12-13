<?php
/*
 * AI declaration
 * login() (lockout, fake check): written by AI, AI explained it to me.
 * Validation rules (regex): AI helped me understand, I tested it.
 */
require_once dirname(__DIR__) . '/classes/UserClass.php';
require_once dirname(__DIR__) . '/classes/SecurityClass.php';

class UserController
{
    private UserClass $users;

    public function __construct()
    {
        $this->users = new UserClass();
    }

    public function getUser(int $id): ?array
    {
        return $this->users->getUserById($id);
    }

    // Register form
    public static function validateRegistration(array $post): array
    {
        [$data, $errors] = self::validateProfile($post);
        $data['email'] = strtolower(trim((string) ($post['email'] ?? '')));
        $data['password'] = (string) ($post['password'] ?? '');
        $confirm = (string) ($post['password_confirm'] ?? '');
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 190) {
            $errors['email'] = msg('reg.err_email');
        }
        $errors += self::checkNewPassword($data['password'], $confirm);
        if (empty($post['terms'])) {
            $errors['terms'] = msg('reg.err_terms');
        }
        return [$data, $errors];
    }

    // Profile rules
    public static function validateProfile(array $post): array
    {
        $clean = fn (string $k): string => preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($post[$k] ?? ''))));
        $data = [
            'full_name' => $clean('full_name'),
            'phone'     => preg_replace('/[\s.\-()]/u', '', $clean('phone')),
            'city'      => $clean('city'),
            'address'   => $clean('address'),
        ];
        $errors = [];
        if (!preg_match("/^[\p{L}][\p{L}\s'’.-]{1,119}$/u", $data['full_name'])) {
            $errors['full_name'] = msg('reg.err_name');
        }
        if (!preg_match('/^\+?\d{8,15}$/', $data['phone'])) {
            $errors['phone'] = msg('reg.err_phone');
        }
        if (mb_strlen($data['city']) > 80) {
            $errors['city'] = msg('reg.err_city');
        }
        if (mb_strlen($data['address']) > 255) {
            $errors['address'] = msg('reg.err_address');
        }
        return [$data, $errors];
    }

    // Password rules
    public static function checkNewPassword(string $password, string $confirm): array
    {
        $errors = [];
        if (!preg_match('/^(?=.*\p{L})(?=.*\d).{' . PASSWORD_MIN_LENGTH . ',}$/u', $password)) {
            $errors['password'] = msg('reg.err_password', ['min' => PASSWORD_MIN_LENGTH]);
        } elseif (strlen($password) > 72) {
            $errors['password'] = msg('reg.err_password_long');
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = msg('reg.err_confirm');
        }
        return $errors;
    }

    public function register(array $data): array
    {
        if ($this->users->emailExists($data['email'])) {
            return ['success' => false, 'error' => 'reg.err_email_taken'];
        }
        try {
            $id = $this->users->addUser($data['full_name'], $data['email'], $data['phone'], password_hash($data['password'], PASSWORD_DEFAULT), $data['city'] ?: null);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                return ['success' => false, 'error' => 'reg.err_email_taken'];
            }
            error_log('Registration failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'msg.server'];
        }
        return ['success' => true, 'user' => $this->users->getUserById($id)];
    }

    // Login
    public function login(string $email, string $password, string $ip): array
    {
        $security = new SecurityClass();
        $fail = fn (string $key, array $values = []) => ['success' => false, 'error' => $key, 'values' => $values];

        // Too many tries
        if ($security->countRecentFailuresByIp($ip, 15) >= MAX_ATTEMPTS_PER_IP) {
            return $fail('login.err_too_many');
        }
        $user = $this->users->getUserByEmail($email);

        // Unknown email
        if ($user === null) {
            password_verify($password, '$2y$10$rK4YiYJY3pglNcxV/edDkeZs1Rm6UFulUbzOlFpbWWPxX9T1UAn/S');
            $security->logLoginAttempt($email, $ip, false);
            return $fail('login.err_wrong');
        }
        if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
            $security->logLoginAttempt($email, $ip, false);
            return $fail('login.err_locked', ['minutes' => (int) ceil((strtotime($user['locked_until']) - time()) / 60)]);
        }
        if (!password_verify($password, $user['password_hash'])) {
            $this->users->registerFailedLogin((int) $user['id'], MAX_LOGIN_ATTEMPTS, LOCK_MINUTES);
            $security->logLoginAttempt($email, $ip, false);
            return $fail('login.err_wrong');
        }
        if ($user['status'] !== 'active') {
            $security->logLoginAttempt($email, $ip, false);
            return $fail('login.err_suspended');
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->users->registerSuccessfulLogin((int) $user['id'], $ip);
        $security->logLoginAttempt($email, $ip, true);
        if ($user['role'] === 'admin') {
            $security->logAdminAction((int) $user['id'], 'admin_login', $ip);
        }
        return ['success' => true, 'user' => $user];
    }

    public function updateProfile(int $id, array $d): void
    {
        $this->users->updateProfile($id, $d['full_name'], $d['phone'], $d['city'] ?: null, $d['address'] ?: null);
    }

    // Current password
    public function changePassword(int $id, string $current, string $new, string $confirm): array
    {
        $user = $this->users->getUserById($id);
        $errors = [];
        if ($user === null || !password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = msg('acc.err_current');
        }
        $errors += self::checkNewPassword($new, $confirm);
        if (!isset($errors['password']) && $current === $new) {
            $errors['password'] = msg('acc.err_same');
        }
        if (!$errors) {
            $this->users->updatePasswordHash($id, password_hash($new, PASSWORD_DEFAULT));
        }
        return $errors;
    }

    // Delete account
    public function deleteAccount(int $id, string $typedEmail, string $password): array
    {
        $user = $this->users->getUserById($id);
        if ($user === null || $user['role'] !== 'client') {
            return ['success' => false, 'error' => 'acc.err_admin'];
        }
        if (strtolower(trim($typedEmail)) !== strtolower($user['email']) || !password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'error' => 'acc.err_confirm_delete'];
        }
        if ($this->users->countOpenBusiness($id) > 0) {
            return ['success' => false, 'error' => 'acc.err_open'];
        }
        if ($this->users->hasHistory($id)) {
            $this->users->anonymize($id, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT));
        } else {
            $this->users->deleteUser($id);
        }
        return ['success' => true];
    }
}

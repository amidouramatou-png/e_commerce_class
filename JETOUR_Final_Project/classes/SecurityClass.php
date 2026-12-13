<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class SecurityClass extends Database
{
    // Log attempt
    public function logLoginAttempt(string $email, string $ip, bool $success): void
    {
        $this->run('INSERT INTO jt_login_attempts (email, ip_address, success) VALUES (?, ?, ?)', 'ssi', $email, $ip, $success ? 1 : 0)->close();
    }

    // Failed logins
    public function countRecentFailuresByIp(string $ip, int $minutes): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM jt_login_attempts WHERE ip_address = ? AND success = 0 AND attempted_at > (NOW() - INTERVAL ? MINUTE)', 'si', $ip, $minutes);
        return (int) $row['total'];
    }

    // Activity log
    public function logAdminAction(int $adminId, string $action, string $ip, ?string $targetType = null, ?int $targetId = null, ?string $details = null): void
    {
        $this->run('INSERT INTO jt_admin_logs (admin_id, action, target_type, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)',
                   'ississ', $adminId, $action, $targetType, $targetId, $details !== null ? mb_substr($details, 0, 500) : null, $ip)->close();
    }

    public function getLogs(int $limit = 100): array
    {
        return $this->fetchAll('SELECT l.*, u.full_name FROM jt_admin_logs l JOIN jt_users u ON u.id = l.admin_id ORDER BY l.id DESC LIMIT ?', 'i', $limit);
    }

    public function getFailedLogins(int $limit = 50): array
    {
        return $this->fetchAll('SELECT email, ip_address, attempted_at FROM jt_login_attempts WHERE success = 0 ORDER BY id DESC LIMIT ?', 'i', $limit);
    }
}

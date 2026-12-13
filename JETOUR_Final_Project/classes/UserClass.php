<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class UserClass extends Database
{
    public function emailExists(string $email): bool
    {
        return $this->fetchOne('SELECT id FROM jt_users WHERE email = ?', 's', $email) !== null;
    }

    public function getUserByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM jt_users WHERE email = ?', 's', $email);
    }

    public function getUserById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM jt_users WHERE id = ?', 'i', $id);
    }

    // Wrong password
    public function registerFailedLogin(int $id, int $maxAttempts, int $lockMinutes): void
    {
        $this->run('UPDATE jt_users SET locked_until = IF(failed_logins + 1 >= ?, NOW() + INTERVAL ? MINUTE, locked_until), failed_logins = failed_logins + 1 WHERE id = ?',
                   'iii', $maxAttempts, $lockMinutes, $id)->close();
        $this->run('UPDATE jt_users SET failed_logins = 0 WHERE id = ? AND failed_logins >= ?', 'ii', $id, $maxAttempts)->close();
    }

    public function registerSuccessfulLogin(int $id, string $ip): void
    {
        $this->run('UPDATE jt_users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW(), last_login_ip = ? WHERE id = ?', 'si', $ip, $id)->close();
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $this->run('UPDATE jt_users SET password_hash = ? WHERE id = ?', 'si', $hash, $id)->close();
    }

    // Add client
    public function addUser(string $name, string $email, string $phone, string $hash, ?string $city): int
    {
        $this->run("INSERT INTO jt_users (full_name, email, phone, password_hash, role, city) VALUES (?, ?, ?, ?, 'client', ?)",
                   'sssss', $name, $email, $phone, $hash, $city)->close();
        return $this->lastId();
    }

    public function adminExists(): bool
    {
        return $this->fetchOne("SELECT id FROM jt_users WHERE role = 'admin'") !== null;
    }

    // One admin
    public function addAdmin(string $name, string $email, string $phone, string $hash): int
    {
        $this->run("INSERT INTO jt_users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'admin')", 'ssss', $name, $email, $phone, $hash)->close();
        return $this->lastId();
    }

    public function updateProfile(int $id, string $name, string $phone, ?string $city, ?string $address): void
    {
        $this->run('UPDATE jt_users SET full_name = ?, phone = ?, city = ?, address = ? WHERE id = ?', 'ssssi', $name, $phone, $city, $address, $id)->close();
    }

    // Open orders
    public function countOpenBusiness(int $id): int
    {
        $row = $this->fetchOne("SELECT (SELECT COUNT(*) FROM jt_orders WHERE user_id = ? AND (status IN ('placed','confirmed','transit','arrived','ready') OR payment_status = 'refund_due'))
                                     + (SELECT COUNT(*) FROM jt_payments WHERE user_id = ? AND status = 'pending' AND created_at > NOW() - INTERVAL 1 HOUR) AS n", 'ii', $id, $id);
        return (int) $row['n'];
    }

    public function hasHistory(int $id): bool
    {
        $row = $this->fetchOne('SELECT (SELECT COUNT(*) FROM jt_orders WHERE user_id = ?) + (SELECT COUNT(*) FROM jt_payments WHERE user_id = ?) AS n', 'ii', $id, $id);
        return (int) $row['n'] > 0;
    }

    public function deleteUser(int $id): void
    {
        $this->run("DELETE FROM jt_users WHERE id = ? AND role = 'client'", 'i', $id)->close();
    }

    // Erase details
    public function anonymize(int $id, string $randomHash): void
    {
        $this->run("UPDATE jt_users SET full_name = 'Deleted account', email = CONCAT('deleted-', id, '@jetour.invalid'), phone = '00000000',
                    password_hash = ?, city = NULL, address = NULL, status = 'suspended', last_login_ip = NULL WHERE id = ? AND role = 'client'",
                   'si', $randomHash, $id)->close();
    }

    public function setStatus(int $id, string $status): bool
    {
        $stmt = $this->run("UPDATE jt_users SET status = ? WHERE id = ? AND role = 'client' AND email NOT LIKE 'deleted-%'", 'si', $status, $id);
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    }

    // Client list
    public function listClients(string $search = ''): array
    {
        $like = '%' . $search . '%';
        return $this->fetchAll("SELECT u.id, u.full_name, u.email, u.phone, u.city, u.status, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM jt_orders o WHERE o.user_id = u.id AND o.status NOT IN ('pending_payment','cancelled')) AS orders_n,
                    (SELECT COALESCE(SUM(p.amount),0) FROM jt_payments p WHERE p.user_id = u.id AND p.status = 'succeeded' AND (p.failure_reason IS NULL OR p.failure_reason NOT LIKE 'REFUND%')) AS spent,
                    (SELECT COUNT(*) FROM jt_vehicle_requests r WHERE r.user_id = u.id) AS requests_n
               FROM jt_users u WHERE u.role = 'client' AND (u.full_name LIKE ? OR u.email LIKE ?) ORDER BY u.id DESC LIMIT 200", 'ss', $like, $like);
    }
}

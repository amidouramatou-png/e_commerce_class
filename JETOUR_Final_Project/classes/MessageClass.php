<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class MessageClass extends Database
{
    public function add(?int $userId, string $name, string $email, ?string $phone, string $body, string $ip): void
    {
        $this->run('INSERT INTO jt_messages (user_id, full_name, email, phone, body, ip_address) VALUES (?, ?, ?, ?, ?, ?)',
                   'isssss', $userId, $name, $email, $phone, $body, $ip)->close();
    }

    // Message limit
    public function countRecentByIp(string $ip): int
    {
        return (int) $this->fetchOne('SELECT COUNT(*) AS n FROM jt_messages WHERE ip_address = ? AND created_at > NOW() - INTERVAL 1 HOUR', 's', $ip)['n'];
    }

    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM jt_messages ORDER BY is_read, id DESC LIMIT 300');
    }

    public function setRead(int $id, bool $read): void
    {
        $this->run('UPDATE jt_messages SET is_read = ? WHERE id = ?', 'ii', $read ? 1 : 0, $id)->close();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->run('DELETE FROM jt_messages WHERE id = ?', 'i', $id);
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    }
}

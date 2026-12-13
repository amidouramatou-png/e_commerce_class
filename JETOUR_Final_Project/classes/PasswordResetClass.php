<?php
/*
 * AI declaration
 * Reset token and transaction: helping by AI, AI explained it to me and debugged it.
 */
require_once dirname(__DIR__) . '/core/db_class.php';

class PasswordResetClass extends Database
{
    // Link limit
    public function countRecent(int $userId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS n FROM jt_password_resets WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 HOUR',
            'i', $userId
        );
        return (int) ($row['n'] ?? 0);
    }

    // Save link
    public function create(int $userId, string $tokenHash, int $minutes): void
    {
        $this->run('UPDATE jt_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', 'i', $userId)->close();
        $this->run(
            'INSERT INTO jt_password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)',
            'isi', $userId, $tokenHash, $minutes
        )->close();
    }

    // Valid link
    public function getValid(string $tokenHash): ?array
    {
        return $this->fetchOne(
            "SELECT pr.id, pr.user_id, u.email, u.full_name
               FROM jt_password_resets pr JOIN jt_users u ON u.id = pr.user_id
              WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
                AND u.status = 'active' AND u.role = 'client'",
            's', $tokenHash
        );
    }

    // Reset password
    public function useLink(int $resetId, int $userId, string $passwordHash): void
    {
        $this->conn->begin_transaction();
        try {
            $this->run('UPDATE jt_users SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?',
                       'si', $passwordHash, $userId)->close();
            $this->run('UPDATE jt_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', 'i', $userId)->close();
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}

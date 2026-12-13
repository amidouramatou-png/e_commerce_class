<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class ReceiptClass extends Database
{
    public function create(int $paymentId, int $userId): array
    {
        $no = 'REC-' . date('ymd') . '-' . str_pad((string) $paymentId, 5, '0', STR_PAD_LEFT);
        $this->run('INSERT IGNORE INTO jt_receipts (receipt_no, payment_id, user_id) VALUES (?, ?, ?)', 'sii', $no, $paymentId, $userId)->close();
        return $this->fetchOne('SELECT * FROM jt_receipts WHERE payment_id = ?', 'i', $paymentId);
    }

    public function setEmailStatus(int $id, string $status): void
    {
        $this->run('UPDATE jt_receipts SET email_status = ? WHERE id = ?', 'si', $status, $id)->close();
    }

    // Receipt owner
    public function get(int $id, ?int $userId): ?array
    {
        $sql = 'SELECT r.*, p.amount, p.kind, p.reference, p.provider, p.channel, p.order_id, p.paid_at, u.full_name, u.email, u.phone
                  FROM jt_receipts r JOIN jt_payments p ON p.id = r.payment_id JOIN jt_users u ON u.id = r.user_id WHERE r.id = ?';
        return $userId === null ? $this->fetchOne($sql, 'i', $id) : $this->fetchOne($sql . ' AND r.user_id = ?', 'ii', $id, $userId);
    }

    public function getByPayment(int $paymentId): ?array
    {
        return $this->fetchOne('SELECT * FROM jt_receipts WHERE payment_id = ?', 'i', $paymentId);
    }

    public function listForUser(int $userId): array
    {
        return $this->fetchAll('SELECT r.id, r.receipt_no, r.created_at, p.amount, p.kind, o.order_ref FROM jt_receipts r JOIN jt_payments p ON p.id = r.payment_id
                                  JOIN jt_orders o ON o.id = p.order_id WHERE r.user_id = ? ORDER BY r.id DESC', 'i', $userId);
    }
}

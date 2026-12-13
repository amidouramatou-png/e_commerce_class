<?php
/*
 * AI declaration
 * finalize(), applyToOrder() (FOR UPDATE locks): helping by AI, AI explained it to me.
 * markRefunded(): helping by AI, AI explained it to me and debugged it.
 */
require_once dirname(__DIR__) . '/core/db_class.php';

class PaymentClass extends Database
{
    public function create(int $userId, int $orderId, string $kind, int $amount, string $reference, string $provider): int
    {
        $this->run('INSERT INTO jt_payments (user_id, order_id, kind, amount, reference, provider) VALUES (?, ?, ?, ?, ?, ?)',
                   'iisiss', $userId, $orderId, $kind, $amount, $reference, $provider)->close();
        return $this->lastId();
    }

    public function getByReference(string $reference): ?array
    {
        return $this->fetchOne('SELECT * FROM jt_payments WHERE reference = ?', 's', $reference);
    }

    public function listForOrder(int $orderId): array
    {
        return $this->fetchAll('SELECT p.*, r.id AS receipt_id FROM jt_payments p LEFT JOIN jt_receipts r ON r.payment_id = p.id WHERE p.order_id = ? ORDER BY p.id', 'i', $orderId);
    }

    public function markFailed(int $id, string $reason, string $raw): void
    {
        $this->run("UPDATE jt_payments SET status = 'failed', failure_reason = ?, raw_response = ? WHERE id = ? AND status = 'pending'", 'ssi', $reason, $raw, $id)->close();
    }

    // Count once
    // Payment result
    public function finalize(string $reference, string $channel, string $raw): array
    {
        $this->begin();
        try {
            $p = $this->fetchOne('SELECT * FROM jt_payments WHERE reference = ? FOR UPDATE', 's', $reference);
            if ($p === null) {
                $this->rollback();
                return ['done' => false, 'payment' => null, 'result' => 'unknown'];
            }
            if ($p['status'] === 'succeeded') {
                $this->rollback();
                return ['done' => false, 'payment' => $p, 'result' => 'already'];
            }
            $this->run("UPDATE jt_payments SET status = 'succeeded', channel = ?, raw_response = ?, paid_at = NOW(), failure_reason = NULL WHERE id = ?", 'ssi', $channel, $raw, $p['id'])->close();
            $result = $this->applyToOrder($p);
            if ($result === 'refund_due') {
                $this->run("UPDATE jt_payments SET failure_reason = 'REFUND DUE: order not payable' WHERE id = ?", 'i', $p['id'])->close();
            }
            $this->commit();
            return ['done' => true, 'payment' => $this->getByReference($reference), 'result' => $result];
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // First payment
    // Balance paid
    private function applyToOrder(array $p): string
    {
        $o = $this->fetchOne('SELECT * FROM jt_orders WHERE id = ? FOR UPDATE', 'i', $p['order_id']);
        $amount = (int) $p['amount'];
        if ($o === null || $o['status'] === 'cancelled') {
            return 'refund_due';
        }
        if ($p['kind'] === 'balance') {
            if ($o['payment_status'] !== 'deposit' || $amount !== (int) $o['total'] - (int) $o['amount_paid']) {
                return 'refund_due';
            }
            $this->run("UPDATE jt_orders SET amount_paid = total, payment_status = 'paid' WHERE id = ?", 'i', $o['id'])->close();
            return 'paid';
        }
        $expected = $p['kind'] === 'full' ? (int) $o['total'] : (int) $o['deposit_amount'];
        if ($o['status'] !== 'pending_payment' || (int) $o['amount_paid'] !== 0 || $amount !== $expected) {
            return 'refund_due';
        }
        // Stock check
        $takeStock = $o['vehicle_id'] !== null && $o['request_id'] === null;
        if ($takeStock) {
            $v = $this->fetchOne('SELECT stock FROM jt_vehicles WHERE id = ? FOR UPDATE', 'i', $o['vehicle_id']);
            if ($v === null || (int) $v['stock'] < 1) {
                $this->run("UPDATE jt_orders SET status = 'cancelled', amount_paid = ?, payment_status = 'refund_due' WHERE id = ?", 'ii', $amount, $o['id'])->close();
                $this->run("INSERT INTO jt_order_events (order_id, status) VALUES (?, 'cancelled')", 'i', $o['id'])->close();
                return 'refund_due';
            }
            $this->run('UPDATE jt_vehicles SET stock = stock - 1 WHERE id = ?', 'i', $o['vehicle_id'])->close();
        }
        $state = $amount >= (int) $o['total'] ? 'paid' : 'deposit';
        $this->run("UPDATE jt_orders SET status = 'placed', amount_paid = ?, payment_status = ?, stock_taken = ? WHERE id = ?", 'isii', $amount, $state, $takeStock ? 1 : 0, $o['id'])->close();
        $this->run("INSERT INTO jt_order_events (order_id, status) VALUES (?, 'placed')", 'i', $o['id'])->close();
        return 'placed';
    }

    public function adminList(string $filter): array
    {
        $where = match ($filter) {
            'succeeded' => "WHERE p.status = 'succeeded'",
            'refunds'   => "WHERE p.failure_reason LIKE 'REFUND DUE%'",
            'failed'    => "WHERE p.status = 'failed'",
            'pending'   => "WHERE p.status = 'pending'",
            default     => '',
        };
        return $this->fetchAll("SELECT p.*, u.full_name, o.order_ref, r.id AS receipt_id FROM jt_payments p JOIN jt_users u ON u.id = p.user_id
                                  JOIN jt_orders o ON o.id = p.order_id LEFT JOIN jt_receipts r ON r.payment_id = p.id $where ORDER BY p.id DESC LIMIT 300");
    }

    // Refund done
    public function markRefunded(int $id, string $how): ?array
    {
        $this->begin();
        try {
            $p = $this->fetchOne("SELECT * FROM jt_payments WHERE id = ? AND failure_reason LIKE 'REFUND DUE%' FOR UPDATE", 'i', $id);
            if ($p === null) {
                $this->rollback();
                return null;
            }
            $this->run('UPDATE jt_payments SET failure_reason = ? WHERE id = ?', 'si', mb_substr('REFUNDED: ' . $how, 0, 255), $id)->close();
            $left = (int) $this->fetchOne("SELECT COUNT(*) AS n FROM jt_payments WHERE order_id = ? AND failure_reason LIKE 'REFUND DUE%'", 'i', $p['order_id'])['n'];
            if ($left === 0) {
                $this->run("UPDATE jt_orders SET payment_status = 'refunded' WHERE id = ? AND payment_status = 'refund_due'", 'i', $p['order_id'])->close();
            }
            $this->commit();
            return $p;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }
}

<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class OrderClass extends Database
{
    // New order
    public function create(array $d): int
    {
        $this->run('INSERT INTO jt_orders (user_id, vehicle_id, request_id, vehicle_name, origin, colour, unit_price, cost_price, import_fee, delivery_method,
                    delivery_fee, delivery_address, paperwork, paperwork_fee, total, pay_plan, deposit_amount, phone, note)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                   'iiisssiiisisiiisiss', $d['user_id'], $d['vehicle_id'], $d['request_id'], $d['vehicle_name'], $d['origin'], $d['colour'],
                   $d['unit_price'], $d['cost_price'], $d['import_fee'], $d['delivery_method'], $d['delivery_fee'], $d['delivery_address'],
                   $d['paperwork'], $d['paperwork_fee'], $d['total'], $d['pay_plan'], $d['deposit_amount'], $d['phone'], $d['note'])->close();
        $id = $this->lastId();
        $this->run("UPDATE jt_orders SET order_ref = CONCAT('JT-', YEAR(created_at), '-', LPAD(id, 3, '0')) WHERE id = ?", 'i', $id)->close();
        return $id;
    }

    public function get(int $id): ?array
    {
        return $this->fetchOne('SELECT o.*, u.full_name, u.email, (SELECT file_name FROM jt_vehicle_photos ph WHERE ph.vehicle_id = o.vehicle_id ORDER BY ph.sort_order, ph.id LIMIT 1) AS cover
                                  FROM jt_orders o JOIN jt_users u ON u.id = o.user_id WHERE o.id = ?', 'i', $id);
    }

    public function getForUser(int $id, int $userId): ?array
    {
        $o = $this->get($id);
        return ($o !== null && (int) $o['user_id'] === $userId) ? $o : null;
    }

    public function getByRef(string $ref): ?array
    {
        $row = $this->fetchOne('SELECT id FROM jt_orders WHERE order_ref = ?', 's', $ref);
        return $row ? $this->get((int) $row['id']) : null;
    }

    public function listForUser(int $userId): array
    {
        return $this->fetchAll('SELECT o.*, (SELECT file_name FROM jt_vehicle_photos ph WHERE ph.vehicle_id = o.vehicle_id ORDER BY ph.sort_order, ph.id LIMIT 1) AS cover
                                  FROM jt_orders o WHERE o.user_id = ? ORDER BY o.id DESC', 'i', $userId);
    }

    public function events(int $orderId): array
    {
        return $this->fetchAll('SELECT * FROM jt_order_events WHERE order_id = ? ORDER BY id', 'i', $orderId);
    }

    public function addEvent(int $orderId, string $status, ?string $note): void
    {
        $this->run('INSERT INTO jt_order_events (order_id, status, note) VALUES (?, ?, ?)', 'iss', $orderId, $status, $note)->close();
    }

    // Next status
    public function moveStatus(int $id, string $from, string $to, ?string $note): bool
    {
        $stmt = $this->run('UPDATE jt_orders SET status = ? WHERE id = ? AND status = ?', 'sis', $to, $id, $from);
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        if ($ok) {
            $this->addEvent($id, $to, $note);
        }
        return $ok;
    }

    // Client cancel
    public function cancelUnpaid(int $id, int $userId): bool
    {
        $stmt = $this->run("UPDATE jt_orders SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending_payment' AND amount_paid = 0", 'ii', $id, $userId);
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        if ($ok) {
            $this->addEvent($id, 'cancelled', null);
        }
        return $ok;
    }

    // Admin cancel
    public function cancelByAdmin(int $id, string $note): bool
    {
        $this->begin();
        try {
            $o = $this->fetchOne("SELECT * FROM jt_orders WHERE id = ? AND status NOT IN ('completed','cancelled') FOR UPDATE", 'i', $id);
            if ($o === null) {
                $this->rollback();
                return false;
            }
            if ((int) $o['stock_taken'] === 1 && $o['vehicle_id'] !== null) {
                $this->run('UPDATE jt_vehicles SET stock = stock + 1 WHERE id = ?', 'i', $o['vehicle_id'])->close();
            }
            $pay = (int) $o['amount_paid'] > 0 ? 'refund_due' : $o['payment_status'];
            $this->run("UPDATE jt_orders SET status = 'cancelled', stock_taken = 0, payment_status = ? WHERE id = ?", 'si', $pay, $id)->close();
            $this->run("UPDATE jt_payments SET failure_reason = 'REFUND DUE: order cancelled' WHERE order_id = ? AND status = 'succeeded' AND failure_reason IS NULL", 'i', $id)->close();
            $this->addEvent($id, 'cancelled', $note !== '' ? $note : null);
            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function adminList(string $status, string $search): array
    {
        $sql = 'SELECT o.*, u.full_name, u.email FROM jt_orders o JOIN jt_users u ON u.id = o.user_id WHERE 1';
        $types = '';
        $params = [];
        if ($status === 'active') {
            $sql .= " AND o.status IN ('placed','confirmed','shipping','transit','arrived','ready')";
        } elseif ($status !== '') {
            $sql .= ' AND o.status = ?';
            $types .= 's';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (o.order_ref LIKE ? OR u.full_name LIKE ? OR o.vehicle_name LIKE ?)';
            $like = '%' . $search . '%';
            $types .= 'sss';
            array_push($params, $like, $like, $like);
        }
        return $this->fetchAll($sql . ' ORDER BY o.id DESC LIMIT 300', $types, ...$params);
    }

    // On the way
    public function pipeline(): array
    {
        return $this->fetchAll("SELECT o.*, u.full_name, u.phone AS user_phone,
                    (SELECT MAX(e.created_at) FROM jt_order_events e WHERE e.order_id = o.id) AS last_move
               FROM jt_orders o JOIN jt_users u ON u.id = o.user_id
              WHERE o.status IN ('placed','confirmed','shipping','transit','arrived','ready') ORDER BY o.id");
    }
}

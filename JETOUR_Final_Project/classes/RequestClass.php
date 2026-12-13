<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class RequestClass extends Database
{
    public function create(array $d): int
    {
        $this->run('INSERT INTO jt_vehicle_requests (user_id, kind, vehicle_id, model_text, budget, seats_needed, usage_type, fuel_pref, origin_pref, colour, details, phone)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                   'isisiissssss', $d['user_id'], $d['kind'], $d['vehicle_id'], $d['model_text'], $d['budget'], $d['seats_needed'], $d['usage_type'],
                   $d['fuel_pref'], $d['origin_pref'], $d['colour'], $d['details'], $d['phone'])->close();
        $id = $this->lastId();
        $this->run("UPDATE jt_vehicle_requests SET request_ref = CONCAT('RQ-', YEAR(created_at), '-', LPAD(id, 3, '0')) WHERE id = ?", 'i', $id)->close();
        return $id;
    }

    // Request limit
    public function countToday(int $userId): int
    {
        return (int) $this->fetchOne('SELECT COUNT(*) AS n FROM jt_vehicle_requests WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 DAY', 'i', $userId)['n'];
    }

    public function get(int $id): ?array
    {
        return $this->fetchOne('SELECT r.*, u.full_name, u.email, v.name AS vehicle_name,
                    (SELECT o.id FROM jt_orders o WHERE o.request_id = r.id ORDER BY o.id DESC LIMIT 1) AS order_id
               FROM jt_vehicle_requests r JOIN jt_users u ON u.id = r.user_id LEFT JOIN jt_vehicles v ON v.id = r.vehicle_id WHERE r.id = ?', 'i', $id);
    }

    public function getForUser(int $id, int $userId): ?array
    {
        $r = $this->get($id);
        return ($r !== null && (int) $r['user_id'] === $userId) ? $r : null;
    }

    public function listForUser(int $userId): array
    {
        return $this->fetchAll('SELECT r.*, (SELECT o.id FROM jt_orders o WHERE o.request_id = r.id ORDER BY o.id DESC LIMIT 1) AS order_id
                                  FROM jt_vehicle_requests r WHERE r.user_id = ? ORDER BY r.id DESC', 'i', $userId);
    }

    public function adminList(string $status): array
    {
        $sql = 'SELECT r.*, u.full_name FROM jt_vehicle_requests r JOIN jt_users u ON u.id = r.user_id';
        if ($status !== '') {
            return $this->fetchAll($sql . ' WHERE r.status = ? ORDER BY r.id DESC LIMIT 300', 's', $status);
        }
        return $this->fetchAll($sql . " ORDER BY r.status = 'new' DESC, r.id DESC LIMIT 300");
    }

    // Admin quote
    public function quote(int $id, array $q): bool
    {
        $stmt = $this->run("UPDATE jt_vehicle_requests SET status = 'quoted', quote_model = ?, quote_origin = ?, quote_price = ?, quote_fee = ?, quote_days = ?,
                            quote_note = ?, quoted_at = NOW() WHERE id = ? AND status IN ('new','quoted')",
                           'ssiiisi', $q['quote_model'], $q['quote_origin'], $q['quote_price'], $q['quote_fee'], $q['quote_days'], $q['quote_note'], $id);
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    }

    // Request status
    public function setStatus(int $id, string $from, string $to): bool
    {
        $stmt = $this->run('UPDATE jt_vehicle_requests SET status = ? WHERE id = ? AND status = ?', 'sis', $to, $id, $from);
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    }
}

<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class AdminClass extends Database
{
    // Real sales
    private const SOLD = "o.status IN ('placed','confirmed','shipping','transit','arrived','ready','completed')";
    // Money kept
    private const KEPT = "p.status = 'succeeded' AND (p.failure_reason IS NULL OR p.failure_reason NOT LIKE 'REFUND%')";

    private function value(string $sql): int
    {
        return (int) ($this->fetchOne($sql)['v'] ?? 0);
    }

    // Dashboard numbers
    public function getStats(): array
    {
        $s = self::SOLD;
        $k = self::KEPT;
        return [
            'margin'      => $this->value("SELECT COALESCE(SUM(o.unit_price - o.cost_price),0) AS v FROM jt_orders o WHERE $s AND o.cost_price IS NOT NULL"),
            'import'      => $this->value("SELECT COALESCE(SUM(o.import_fee),0) AS v FROM jt_orders o WHERE $s"),
            'delivery'    => $this->value("SELECT COALESCE(SUM(o.delivery_fee),0) AS v FROM jt_orders o WHERE $s"),
            'paperwork'   => $this->value("SELECT COALESCE(SUM(o.paperwork_fee),0) AS v FROM jt_orders o WHERE $s"),
            'sales_value' => $this->value("SELECT COALESCE(SUM(o.total),0) AS v FROM jt_orders o WHERE $s"),
            'received'    => $this->value("SELECT COALESCE(SUM(p.amount),0) AS v FROM jt_payments p WHERE $k"),
            'to_collect'  => $this->value("SELECT COALESCE(SUM(o.total - o.amount_paid),0) AS v FROM jt_orders o WHERE $s AND o.payment_status = 'deposit'"),
            'orders'      => $this->value("SELECT COUNT(*) AS v FROM jt_orders o WHERE $s"),
            'active'      => $this->value("SELECT COUNT(*) AS v FROM jt_orders WHERE status IN ('placed','confirmed','shipping','transit','arrived','ready')"),
            'on_the_way'  => $this->value("SELECT COUNT(*) AS v FROM jt_orders WHERE status IN ('shipping','transit')"),
            'ready'       => $this->value("SELECT COUNT(*) AS v FROM jt_orders WHERE status = 'ready'"),
            'to_confirm'  => $this->value("SELECT COUNT(*) AS v FROM jt_orders WHERE status = 'placed'"),
            'waiting_pay' => $this->value("SELECT COUNT(*) AS v FROM jt_orders WHERE status = 'pending_payment'"),
            'stock'       => $this->value("SELECT COALESCE(SUM(stock),0) AS v FROM jt_vehicles WHERE status = 'online'"),
            'models'      => $this->value("SELECT COUNT(*) AS v FROM jt_vehicles WHERE status = 'online'"),
            'sold_out'    => $this->value("SELECT COUNT(*) AS v FROM jt_vehicles WHERE status = 'online' AND stock = 0"),
            'requests'    => $this->value("SELECT COUNT(*) AS v FROM jt_vehicle_requests WHERE status = 'new'"),
            'quoted'      => $this->value("SELECT COUNT(*) AS v FROM jt_vehicle_requests WHERE status = 'quoted'"),
            'messages'    => $this->value('SELECT COUNT(*) AS v FROM jt_messages WHERE is_read = 0'),
            'refunds'     => $this->value("SELECT COUNT(*) AS v FROM jt_payments WHERE failure_reason LIKE 'REFUND DUE%'"),
            'refunds_sum' => $this->value("SELECT COALESCE(SUM(amount),0) AS v FROM jt_payments WHERE failure_reason LIKE 'REFUND DUE%'"),
            'clients'     => $this->value("SELECT COUNT(*) AS v FROM jt_users WHERE role = 'client' AND status = 'active'"),
            'china'       => $this->value("SELECT COUNT(*) AS v FROM jt_orders o WHERE $s AND o.origin = 'china'"),
        ];
    }

    // Monthly report
    public function getMonths(): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[date('Y-m', strtotime("first day of -$i month"))] = ['orders' => 0, 'received' => 0, 'margin' => 0, 'fees' => 0];
        }
        $s = self::SOLD;
        foreach ($this->fetchAll("SELECT DATE_FORMAT(o.created_at,'%Y-%m') AS m, COUNT(*) AS n,
                    SUM(IF(o.cost_price IS NULL, 0, o.unit_price - o.cost_price)) AS margin, SUM(o.import_fee + o.delivery_fee + o.paperwork_fee) AS fees
                    FROM jt_orders o WHERE $s AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m") as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['orders'] = (int) $r['n'];
                $months[$r['m']]['margin'] = (int) $r['margin'];
                $months[$r['m']]['fees'] = (int) $r['fees'];
            }
        }
        $k = self::KEPT;
        foreach ($this->fetchAll("SELECT DATE_FORMAT(p.paid_at,'%Y-%m') AS m, SUM(p.amount) AS t FROM jt_payments p
                                   WHERE $k AND p.paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m") as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['received'] = (int) $r['t'];
            }
        }
        return $months;
    }

    public function getTopModels(int $limit = 5): array
    {
        $s = self::SOLD;
        return $this->fetchAll("SELECT o.vehicle_name, COUNT(*) AS n, SUM(o.total) AS value FROM jt_orders o WHERE $s
                                 GROUP BY o.vehicle_name ORDER BY n DESC, value DESC LIMIT ?", 'i', $limit);
    }

    public function getMostViewed(int $limit = 5): array
    {
        return $this->fetchAll('SELECT id, name, view_count, stock FROM jt_vehicles WHERE view_count > 0 ORDER BY view_count DESC LIMIT ?', 'i', $limit);
    }

    // Request stats
    public function getRequestMix(): array
    {
        return [
            'kind'   => $this->fetchAll('SELECT kind AS k, COUNT(*) AS n FROM jt_vehicle_requests GROUP BY kind ORDER BY n DESC'),
            'origin' => $this->fetchAll('SELECT origin_pref AS k, COUNT(*) AS n FROM jt_vehicle_requests GROUP BY origin_pref ORDER BY n DESC'),
            'usage'  => $this->fetchAll('SELECT usage_type AS k, COUNT(*) AS n FROM jt_vehicle_requests WHERE usage_type IS NOT NULL GROUP BY usage_type ORDER BY n DESC'),
            'budget' => $this->value("SELECT COALESCE(ROUND(AVG(budget)),0) AS v FROM jt_vehicle_requests WHERE budget IS NOT NULL"),
            'won'    => $this->value("SELECT COUNT(*) AS v FROM jt_vehicle_requests WHERE status = 'accepted'"),
            'all'    => $this->value('SELECT COUNT(*) AS v FROM jt_vehicle_requests'),
        ];
    }

    public function getRecentOrders(int $limit = 6): array
    {
        return $this->fetchAll("SELECT o.id, o.order_ref, o.vehicle_name, o.status, o.payment_status, o.total, u.full_name
                                  FROM jt_orders o JOIN jt_users u ON u.id = o.user_id WHERE o.status <> 'pending_payment' ORDER BY o.id DESC LIMIT ?", 'i', $limit);
    }
}

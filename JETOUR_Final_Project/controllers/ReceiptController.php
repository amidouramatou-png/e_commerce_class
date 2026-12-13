<?php
require_once dirname(__DIR__) . '/classes/ReceiptClass.php';
require_once dirname(__DIR__) . '/classes/OrderClass.php';
require_once dirname(__DIR__) . '/classes/PaymentClass.php';
require_once dirname(__DIR__) . '/classes/Mailer.php';

class ReceiptController
{
    private ReceiptClass $receipts;

    public function __construct()
    {
        $this->receipts = new ReceiptClass();
    }

    // Receipt
    public function forPayment(array $payment): void
    {
        $r = $this->receipts->create((int) $payment['id'], (int) $payment['user_id']);
        $full = $this->receipts->get((int) $r['id'], null);
        $html = $this->html($full, true);
        $mailer = new Mailer();
        $status = $mailer->send($full['email'], $full['full_name'], msg('rec.mail_subject', ['no' => $full['receipt_no']]), $html)['status'];
        if (BUSINESS_EMAIL !== '') {
            $mailer->send(BUSINESS_EMAIL, brand(), 'Copy: ' . $full['receipt_no'], $html);
        }
        $this->receipts->setEmailStatus((int) $r['id'], $status);
    }

    public function get(int $id, ?int $userId): ?array
    {
        $r = $this->receipts->get($id, $userId);
        if ($r !== null) {
            $r['html'] = $this->html($r, false);
        }
        return $r;
    }

    public function getByPayment(int $paymentId): ?array
    {
        return $this->receipts->getByPayment($paymentId);
    }

    public function listForUser(int $userId): array
    {
        return $this->receipts->listForUser($userId);
    }

    // Receipt body
    private function html(array $r, bool $email): string
    {
        $order = (new OrderClass())->get((int) $r['order_id']);
        $rows = [[e($order['vehicle_name']) . ($order['colour'] ? ' · ' . e($order['colour']) : ''), money((int) $order['unit_price'])]];
        if ((int) $order['import_fee'] > 0) {
            $rows[] = [t('chk.import_fee'), money((int) $order['import_fee'])];
        }
        if ((int) $order['delivery_fee'] > 0) {
            $rows[] = [t('chk.delivery_fee'), money((int) $order['delivery_fee'])];
        }
        if ((int) $order['paperwork_fee'] > 0) {
            $rows[] = [t('chk.paperwork_fee'), money((int) $order['paperwork_fee'])];
        }
        $rows[] = [t('chk.order_total'), money((int) $order['total'])];
        // Paid before
        $before = 0;
        foreach ((new PaymentClass())->listForOrder((int) $order['id']) as $p) {
            if ((int) $p['id'] < (int) $r['payment_id'] && $p['status'] === 'succeeded') {
                $before += (int) $p['amount'];
            }
        }
        $rows[] = [t('rec.paid_before'), money($before)];
        $title = t('rec.for_order', ['ref' => $order['order_ref']]) . ' · ' . t('pay.kind_' . $r['kind']);
        $left = (int) $order['total'] - $before - (int) $r['amount'];
        $td = $email ? ' style="padding:8px 0;border-bottom:1px solid #eee"' : '';
        $tdr = $email ? ' style="padding:8px 0;border-bottom:1px solid #eee;text-align:right;white-space:nowrap"' : ' class="num"';
        $lines = implode('', array_map(fn ($row) => "<tr><td$td>{$row[0]}</td><td$tdr>{$row[1]}</td></tr>", $rows));
        $head = $email ? '<div style="font-family:Arial,sans-serif;color:#111111;max-width:560px"><h2 style="letter-spacing:3px;color:#d81f26">' . e(brand()) . '</h2>' : '<div class="receipt-body">';
        return $head
            . '<p>' . t('rec.no') . ' <strong>' . e($r['receipt_no']) . '</strong><br>' . e(date('d/m/Y H:i', strtotime($r['paid_at'] ?? $r['created_at']))) . '</p>'
            . '<p>' . $title . '<br>' . e($r['full_name']) . ' · ' . e($r['email']) . '</p>'
            . '<table' . ($email ? ' style="width:100%;border-collapse:collapse"' : ' class="table"') . '>' . $lines
            . '<tr><td' . ($email ? ' style="padding:10px 0;font-weight:bold"' : ' class="strong"') . '>' . t('rec.this_payment') . '</td><td' . ($email ? ' style="padding:10px 0;text-align:right;font-weight:bold"' : ' class="num strong"') . '>' . money((int) $r['amount']) . '</td></tr>'
            . '<tr><td' . $td . '>' . t('rec.left') . '</td><td' . $tdr . '>' . money(max(0, $left)) . '</td></tr></table>'
            . '<p>' . t('rec.paid_with', ['how' => e(ucfirst(str_replace('_', ' ', (string) ($r['channel'] ?: $r['provider']))))]) . ' · ' . e($r['reference']) . '</p></div>';
    }
}

<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$how = mb_substr(trim(strip_tags((string) ($_POST['how'] ?? ''))), 0, 200);
if (mb_strlen($how) < 3) {
    $_SESSION['error'] = msg('pay.err_how');
    redirect('views/admin/admin_payments.php?filter=refunds');
}
$p = (new PaymentController())->markRefunded($id, $how);
if ($p !== null) {
    (new AdminController())->log((int) $_SESSION['user_id'], 'refund_recorded', 'payment', $id, $p['reference'] . ' · ' . $how);
}
$_SESSION[$p ? 'success' : 'error'] = msg($p ? 'pay.refunded' : 'msg.already');
redirect('views/admin/admin_payments.php?filter=refunds');

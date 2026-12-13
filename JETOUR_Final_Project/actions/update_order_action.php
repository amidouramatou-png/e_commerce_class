<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/OrderController.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$op = (string) ($_POST['op'] ?? '');
$note = (string) ($_POST['note'] ?? '');
$orders = new OrderController();
$admin = new AdminController();
$me = (int) $_SESSION['user_id'];

if ($op === 'advance') {
    // Next step
    $r = $orders->advance($id, $note);
    if ($r['success']) {
        $admin->log($me, 'order_' . $r['status'], 'order', $id, $r['order']['order_ref']);
        $_SESSION['success'] = msg('ord.moved', ['status' => msg('st.' . $r['status'] . ($r['status'] === 'confirmed' ? '_' . $r['order']['origin'] : ''))]);
    } else {
        $_SESSION['error'] = msg($r['error']);
    }
} elseif ($op === 'cancel') {
    $ok = $orders->cancelByAdmin($id, $note);
    if ($ok) {
        $admin->log($me, 'order_cancelled', 'order', $id, mb_substr($note, 0, 200));
    }
    $_SESSION[$ok ? 'success' : 'error'] = msg($ok ? 'ord.cancelled_admin' : 'msg.already');
} else {
    $_SESSION['error'] = msg('msg.not_found');
}
redirect('views/admin/admin_order.php?id=' . $id);

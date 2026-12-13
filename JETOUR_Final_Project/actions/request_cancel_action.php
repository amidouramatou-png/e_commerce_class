<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/OrderController.php';

require_client();
require_post();
verify_csrf();

// Cancel request
$id = (int) ($_POST['id'] ?? 0);
$r = (new OrderController())->requestCancel($id, (int) $_SESSION['user_id'], (string) ($_POST['reason'] ?? ''));
if ($r['success']) {
    $_SESSION['success'] = msg('ord.cancel_sent');
} else {
    $_SESSION['error'] = msg($r['error']);
    $_SESSION['old_reason'] = mb_substr(trim(strip_tags((string) ($_POST['reason'] ?? ''))), 0, 500);
}
redirect('views/account/order_detail.php?id=' . $id);

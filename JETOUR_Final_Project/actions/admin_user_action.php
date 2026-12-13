<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$op = (string) ($_POST['op'] ?? '');
$admin = new AdminController();
$ok = $admin->setUserStatus($id, $op);
if ($ok) {
    $admin->log((int) $_SESSION['user_id'], $op . '_client', 'user', $id);
}
$_SESSION[$ok ? 'success' : 'error'] = msg($ok ? 'usr.done_' . ($op === 'suspend' ? 'suspend' : 'activate') : 'msg.already');
redirect('views/admin/admin_users.php');

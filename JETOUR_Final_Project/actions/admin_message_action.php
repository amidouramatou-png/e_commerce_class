<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/MessageController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$op = (string) ($_POST['op'] ?? '');
$messages = new MessageController();
if ($op === 'delete') {
    if ($messages->delete($id)) {
        (new AdminController())->log((int) $_SESSION['user_id'], 'message_deleted', 'message', $id);
    }
    $_SESSION['success'] = msg('con.deleted');
} else {
    $messages->setRead($id, $op === 'read');
}
redirect('views/admin/admin_messages.php');

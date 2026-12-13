<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/RequestController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$requests = new RequestController();
$admin = new AdminController();
$page = 'views/admin/admin_request.php?id=' . $id;
if (($_POST['op'] ?? '') === 'close') {
    $ok = $requests->close($id);
    if ($ok) {
        $admin->log((int) $_SESSION['user_id'], 'request_closed', 'request', $id);
    }
    $_SESSION[$ok ? 'success' : 'error'] = msg($ok ? 'req.closed' : 'msg.already');
    redirect($page);
}
[$q, $errors] = RequestController::validateQuote($_POST);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = $q;
    $_SESSION['error'] = msg('reg.err_fix');
    redirect($page);
}
$ok = $requests->quote($id, $q);
if ($ok) {
    $admin->log((int) $_SESSION['user_id'], 'request_quoted', 'request', $id, $q['quote_model'] . ' · ' . $q['quote_price']);
}
$_SESSION[$ok ? 'success' : 'error'] = msg($ok ? 'req.quoted' : 'msg.already');
redirect($page);

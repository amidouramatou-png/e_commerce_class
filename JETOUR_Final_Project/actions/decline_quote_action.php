<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/RequestController.php';

require_client();
require_post();
verify_csrf();

$ok = (new RequestController())->decline((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id']);
$_SESSION[$ok ? 'success' : 'error'] = msg($ok ? 'req.declined' : 'msg.already');
redirect('views/account/my_requests.php');

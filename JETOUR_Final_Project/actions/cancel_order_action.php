<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/OrderController.php';

require_client();
require_post();
verify_csrf();

// Unpaid only
$ok = (new OrderController())->cancelByClient((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id']);
$_SESSION[$ok ? 'success' : 'error'] = msg($ok ? 'ord.cancelled' : 'ord.err_cancel');
redirect('views/account/my_orders.php');

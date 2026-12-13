<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/VehicleController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$result = (new VehicleController())->delete($id);
if ($result['success']) {
    (new AdminController())->log((int) $_SESSION['user_id'], 'delete_vehicle', 'vehicle', $id, $result['name']);
}
$_SESSION[$result['success'] ? 'success' : 'error'] = $result['success'] ? msg('veh.deleted', ['name' => $result['name']]) : msg($result['error']);
redirect('views/admin/admin_vehicles.php');

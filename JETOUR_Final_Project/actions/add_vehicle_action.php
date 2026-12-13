<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/VehicleController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$vehicles = new VehicleController();
[$data, $errors] = $vehicles->validate($_POST, 0);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = $data;
    $_SESSION['error'] = msg('reg.err_fix');
    redirect('views/admin/admin_vehicle_form.php');
}
$result = $vehicles->save(0, $data, $_FILES['photos'] ?? null);
if (!$result['success']) {
    $_SESSION['form_errors'] = ['photos' => $result['error']];
    $_SESSION['old'] = $data;
    $_SESSION['error'] = $result['error'];
    redirect('views/admin/admin_vehicle_form.php');
}
(new AdminController())->log((int) $_SESSION['user_id'], 'add_vehicle', 'vehicle', $result['id'], $data['name']);
$_SESSION['success'] = msg('veh.added', ['name' => $data['name']]);
redirect('views/admin/admin_vehicles.php');

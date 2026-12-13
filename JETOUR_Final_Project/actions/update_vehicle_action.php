<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/VehicleController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$op = (string) ($_POST['op'] ?? 'save');
$vehicles = new VehicleController();
$admin = new AdminController();
$form = 'views/admin/admin_vehicle_form.php?id=' . $id;
if ($vehicles->get($id) === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect('views/admin/admin_vehicles.php');
}
// Photo buttons
if ($op === 'delete_photo' || $op === 'cover_photo') {
    $photo = (int) ($_POST['photo_id'] ?? 0);
    $ok = $op === 'delete_photo' ? $vehicles->deletePhoto($id, $photo) : $vehicles->makeCover($id, $photo);
    $_SESSION[$ok ? 'success' : 'error'] = msg($ok ? 'veh.photo_' . ($op === 'delete_photo' ? 'deleted' : 'cover') : 'veh.err_last_photo');
    redirect($form);
}
[$data, $errors] = $vehicles->validate($_POST, $id);
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = $data;
    $_SESSION['error'] = msg('reg.err_fix');
    redirect($form);
}
$result = $vehicles->save($id, $data, $_FILES['photos'] ?? null);
if (!$result['success']) {
    $_SESSION['error'] = $result['error'];
    redirect($form);
}
$admin->log((int) $_SESSION['user_id'], 'update_vehicle', 'vehicle', $id, $data['name'] . ' · stock ' . $data['stock'] . ' · ' . $data['price']);
$_SESSION['success'] = msg('veh.saved', ['name' => $data['name']]);
redirect('views/admin/admin_vehicles.php');

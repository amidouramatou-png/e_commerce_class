<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/SettingsController.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

require_admin();
require_post();
verify_csrf();

$settings = new SettingsController();
$admin = new AdminController();
if (($_POST['op'] ?? '') === 'remove_hero') {
    $settings->removeHero();
    $admin->log((int) $_SESSION['user_id'], 'hero_removed', 'settings');
    $_SESSION['success'] = msg('set.saved');
    redirect('views/admin/admin_settings.php');
}
if (($_POST['op'] ?? '') === 'remove_pay_video') {
    $settings->removeVideo('pay_video');
    $admin->log((int) $_SESSION['user_id'], 'pay_video_removed', 'settings');
    $_SESSION['success'] = msg('set.saved');
    redirect('views/admin/admin_settings.php');
}
if (($_POST['op'] ?? '') === 'remove_video') {
    $settings->removeVideo();
    $admin->log((int) $_SESSION['user_id'], 'video_removed', 'settings');
    $_SESSION['success'] = msg('set.saved');
    redirect('views/admin/admin_settings.php');
}
[$data, $errors] = SettingsController::validate($_POST);
[$video, $videoError] = SettingsController::checkVideo($_FILES['video'] ?? null);
[$payVideo, $payVideoError] = SettingsController::checkVideo($_FILES['pay_video'] ?? null);
if ($payVideoError !== null) {
    $errors['pay_video'] = $payVideoError;
}
if ($videoError !== null) {
    $errors['video'] = $videoError;
}
if ($errors) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old'] = $data;
    $_SESSION['error'] = msg('reg.err_fix');
    redirect('views/admin/admin_settings.php');
}
$heroError = $settings->saveHero($_FILES['hero'] ?? null);
if ($heroError !== null) {
    $_SESSION['form_errors'] = ['hero' => $heroError];
    $_SESSION['old'] = $data;
    $_SESSION['error'] = $heroError;
    redirect('views/admin/admin_settings.php');
}
$settings->save($data);
if ($video !== null) {
    if (!$settings->saveVideo($video)) {
        $_SESSION['error'] = msg('photo.err_save');
        redirect('views/admin/admin_settings.php');
    }
    $admin->log((int) $_SESSION['user_id'], 'video_uploaded', 'settings');
}
if ($payVideo !== null) {
    if (!$settings->saveVideo($payVideo, 'pay_video')) {
        $_SESSION['error'] = msg('photo.err_save');
        redirect('views/admin/admin_settings.php');
    }
    $admin->log((int) $_SESSION['user_id'], 'pay_video_uploaded', 'settings');
}
$admin->log((int) $_SESSION['user_id'], 'settings_saved', 'settings', null,
            'deposit ' . $data['deposit_percent'] . '% · delivery ' . $data['delivery_fee'] . ' · import ' . $data['import_fee'] . ' · paperwork ' . $data['paperwork_fee']);
$_SESSION['success'] = msg('set.saved');
redirect('views/admin/admin_settings.php');

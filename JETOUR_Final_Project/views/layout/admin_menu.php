<?php
// Admin menu
require_once dirname(__DIR__, 2) . '/classes/AdminClass.php';
$adminHere = basename($_SERVER['SCRIPT_NAME'] ?? '');
$alias = ['admin_vehicle_form.php' => 'admin_vehicles.php', 'admin_order.php' => 'admin_orders.php', 'admin_request.php' => 'admin_requests.php'];
$adminHere = $alias[$adminHere] ?? $adminHere;
$badges = (new AdminClass())->getStats();
$items = [
    ['admin_dashboard.php', 'dash', 'adm.dashboard', 0],
    ['admin_vehicles.php', 'car', 'adm.vehicles', 0],
    ['admin_orders.php', 'cal', 'adm.orders', $badges['to_confirm']],
    ['admin_requests.php', 'note', 'adm.requests', $badges['requests']],
    ['admin_deliveries.php', 'truck', 'adm.deliveries', $badges['ready']],
    ['admin_payments.php', 'money', 'adm.payments', $badges['refunds']],
    ['admin_users.php', 'users', 'adm.customers', 0],
    ['admin_messages.php', 'mail', 'adm.messages', $badges['messages']],
    ['admin_reports.php', 'chart', 'adm.reports', 0],
    ['admin_settings.php', 'cog', 'adm.settings', 0],
    ['admin_logs.php', 'log', 'adm.logs', 0],
];
?>
<div class="adm">
  <nav class="side" aria-label="<?= t('adm.menu') ?>">
    <p class="side-title"><?= t('adm.portal') ?></p>
    <?php foreach ($items as [$file, $ic, $key, $n]): ?>
      <a href="<?= url('views/admin/' . $file) ?>" class="<?= $adminHere === $file ? 'on' : '' ?>"><?= icon($ic) ?><span><?= t($key) ?></span><?php if ($n > 0): ?><b class="count"><?= (int) $n ?></b><?php endif; ?></a>
    <?php endforeach; ?>
    <a href="<?= url('index.php') ?>" class="view-site"><?= icon('arrow') ?><span><?= t('adm.view_site') ?></span></a>
  </nav>
  <div class="pane">

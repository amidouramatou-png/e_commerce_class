<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/OrderController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$orders = (new OrderController())->adminList($status, $q);
$filters = ['' => 'adm.f_all', 'active' => 'adm.f_active', 'placed' => 'st.placed', 'ready' => 'st.ready', 'pending_payment' => 'st.pending_payment', 'completed' => 'st.completed', 'cancelled' => 'st.cancelled'];
$page_title = msg('adm.orders');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.orders') ?></h1><p class="sub"><?= t('adm.orders_sub') ?></p></div>
  <form method="get" class="inline-search"><?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?><input name="q" value="<?= e($q) ?>" placeholder="JT-2026-001, <?= t('adm.client') ?>…" aria-label="<?= t('veh.search') ?>"><button class="btn sm"><?= icon('search') ?></button></form></div>
<nav class="tabs-row"><?php foreach ($filters as $k => $label): ?><a href="<?= url('views/admin/admin_orders.php' . ($k !== '' ? '?status=' . $k : '')) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= t($label) ?></a><?php endforeach; ?></nav>
<div class="card">
  <?php if ($orders): ?>
  <div class="tw"><table class="table stack">
    <thead><tr><th><?= t('ord.ref') ?></th><th><?= t('ord.date') ?></th><th><?= t('adm.client') ?></th><th><?= t('track.vehicle') ?></th><th><?= t('chk.order_total') ?></th><th><?= t('ord.paid') ?></th><th><?= t('ord.status') ?></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><a href="<?= url('views/admin/admin_order.php?id=' . (int) $o['id']) ?>"><b><?= e($o['order_ref']) ?></b></a></td>
        <td><?= e(date('d/m/Y', strtotime($o['created_at']))) ?></td>
        <td><?= e($o['full_name']) ?></td>
        <td><?= e($o['vehicle_name']) ?><?= $o['origin'] === 'china' ? ' <span class="pill p-shipping">' . t('origin.china') . '</span>' : '' ?></td>
        <td class="num"><?= money((int) $o['total']) ?></td>
        <td class="num"><?= money((int) $o['amount_paid']) ?></td>
        <td><?= status_pill($o['status'], $o['origin']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/OrderController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$rows = (new OrderController())->pipeline();
$cols = ['placed', 'confirmed', 'shipping', 'transit', 'arrived', 'ready'];
$by = array_fill_keys($cols, []);
foreach ($rows as $o) {
    $by[$o['status']][] = $o;
}
$page_title = msg('adm.deliveries');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.deliveries') ?></h1><p class="sub"><?= t('adm.deliveries_sub') ?></p></div></div>
<div class="board">
  <?php foreach ($cols as $c): ?>
    <section class="lane">
      <h2><?= $c === 'confirmed' ? t('st.confirmed') : status_label($c) ?> <b><?= count($by[$c]) ?></b></h2>
      <?php foreach ($by[$c] as $o): ?>
        <a class="lane-card" href="<?= url('views/admin/admin_order.php?id=' . (int) $o['id']) ?>">
          <b><?= e($o['order_ref']) ?></b><span><?= e($o['vehicle_name']) ?></span>
          <small><?= e($o['full_name']) ?> · <?= icon($o['origin'] === 'china' ? 'ship' : 'truck') ?> <?= t('origin.' . $o['origin']) ?></small>
          <small class="muted"><?= t('adm.since', ['date' => date('d/m', strtotime($o['last_move'] ?? $o['created_at']))]) ?></small>
        </a>
      <?php endforeach; ?>
      <?php if (!$by[$c]): ?><p class="muted small">—</p><?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

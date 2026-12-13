<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/AdminController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$d = (new AdminController())->dashboard();
$s = $d['stats'];
$earned = $s['margin'] + $s['import'] + $s['delivery'] + $s['paperwork'];
$page_title = msg('adm.dashboard');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
$a = fn (string $file): string => url('views/admin/' . $file);
?>
<div class="phead"><div><h1><?= t('adm.dashboard') ?></h1><p class="sub"><?= t('adm.welcome', ['name' => explode(' ', (string) $_SESSION['user_name'])[0]]) ?></p></div><span class="chip"><?= e(date('d/m/Y')) ?></span></div>

<div class="tiles">
  <a class="tile t1" href="<?= $a('admin_vehicles.php') ?>"><b><?= $s['stock'] ?></b><?= icon('car') ?><span><?= t('adm.t_stock', ['n' => $s['models']]) ?></span><em><?= t('adm.view') ?> →</em></a>
  <a class="tile t2" href="<?= $a('admin_orders.php?status=active') ?>"><b><?= $s['active'] ?></b><?= icon('cal') ?><span><?= t('adm.t_active') ?></span><em><?= t('adm.view') ?> →</em></a>
  <a class="tile t3" href="<?= $a('admin_deliveries.php') ?>"><b><?= $s['on_the_way'] ?></b><?= icon('truck') ?><span><?= t('adm.t_way') ?></span><em><?= t('adm.view') ?> →</em></a>
  <a class="tile t4" href="<?= $a('admin_users.php') ?>"><b><?= $s['clients'] ?></b><?= icon('users') ?><span><?= t('adm.t_clients') ?></span><em><?= t('adm.view') ?> →</em></a>
</div>

<div class="card">
  <h2><?= t('adm.money') ?></h2>
  <div class="money-row">
    <a href="<?= $a('admin_payments.php?filter=succeeded') ?>"><small><?= t('adm.received') ?></small><b><?= money($s['received']) ?></b></a>
    <a href="<?= $a('admin_orders.php?status=active') ?>"><small><?= t('adm.to_collect') ?></small><b><?= money($s['to_collect']) ?></b></a>
    <a href="<?= $a('admin_reports.php') ?>"><small><?= t('adm.earned') ?></small><b class="red"><?= money($earned) ?></b></a>
    <a href="<?= $a('admin_payments.php?filter=refunds') ?>"><small><?= t('adm.refunds') ?></small><b><?= money($s['refunds_sum']) ?></b></a>
  </div>
  <h3><?= t('adm.streams') ?></h3>
  <?php $streams = ['margin' => $s['margin'], 'import' => $s['import'], 'delivery' => $s['delivery'], 'paperwork' => $s['paperwork']]; $max = max(1, max($streams)); ?>
  <ul class="bars-h">
    <?php foreach ($streams as $k => $val): ?>
      <li><span><?= t('adm.s_' . $k) ?></span><span class="meter"><svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect width="<?= round($val / $max * 100, 1) ?>" height="10" fill="#d81f26"/></svg></span><b><?= money($val) ?></b></li>
    <?php endforeach; ?>
  </ul>
</div>

<div class="split">
  <div class="card">
    <h2><?= t('adm.recent') ?></h2>
    <?php if ($d['recent']): ?>
      <div class="tw"><table class="table"><thead><tr><th><?= t('ord.ref') ?></th><th><?= t('track.vehicle') ?></th><th><?= t('adm.client') ?></th><th><?= t('ord.status') ?></th></tr></thead><tbody>
        <?php foreach ($d['recent'] as $o): ?><tr><td><a href="<?= $a('admin_order.php?id=' . (int) $o['id']) ?>"><?= e($o['order_ref']) ?></a></td><td><?= e($o['vehicle_name']) ?></td><td><?= e($o['full_name']) ?></td><td><?= status_pill($o['status']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
  </div>
  <div class="card">
    <h2><?= t('adm.orders_month') ?></h2>
    <?php $months = $d['months']; $top = max(1, max(array_column($months, 'orders'))); ?>
    <div class="vbars" role="img" aria-label="<?= t('adm.orders_month') ?>">
      <?php foreach ($months as $m => $row): ?>
        <div class="vb" title="<?= e($m) ?> : <?= (int) $row['orders'] ?>"><b><?= (int) $row['orders'] ?></b><svg viewBox="0 0 10 100" preserveAspectRatio="none" aria-hidden="true"><rect x="0" y="<?= 100 - round($row['orders'] / $top * 100, 1) ?>" width="10" height="<?= round($row['orders'] / $top * 100, 1) ?>" fill="#d81f26"/></svg><span><?= e(date('M', strtotime($m . '-01'))) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="split three">
  <div class="card">
    <h2><?= t('adm.todo') ?></h2>
    <ul class="todo">
      <li><a href="<?= $a('admin_orders.php?status=placed') ?>"><?= t('adm.todo_confirm') ?></a><b><?= $s['to_confirm'] ?></b></li>
      <li><a href="<?= $a('admin_requests.php?status=new') ?>"><?= t('adm.todo_requests') ?></a><b><?= $s['requests'] ?></b></li>
      <li><a href="<?= $a('admin_deliveries.php') ?>"><?= t('adm.todo_ready') ?></a><b><?= $s['ready'] ?></b></li>
      <li><a href="<?= $a('admin_messages.php') ?>"><?= t('adm.todo_messages') ?></a><b><?= $s['messages'] ?></b></li>
      <li><a href="<?= $a('admin_payments.php?filter=refunds') ?>"><?= t('adm.todo_refunds') ?></a><b><?= $s['refunds'] ?></b></li>
      <li><a href="<?= $a('admin_vehicles.php') ?>"><?= t('adm.todo_soldout') ?></a><b><?= $s['sold_out'] ?></b></li>
    </ul>
  </div>
  <div class="card">
    <h2><?= t('adm.top_models') ?></h2>
    <?php if ($d['top']): ?><ul class="mini-list"><?php foreach ($d['top'] as $t): ?><li><span><?= e($t['vehicle_name']) ?></span><b><?= (int) $t['n'] ?></b></li><?php endforeach; ?></ul><?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
    <h3><?= t('adm.most_viewed') ?></h3>
    <?php if ($d['viewed']): ?><ul class="mini-list"><?php foreach ($d['viewed'] as $t): ?><li><span><?= e($t['name']) ?></span><b><?= (int) $t['view_count'] ?></b></li><?php endforeach; ?></ul><?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
  </div>
  <div class="card">
    <h2><?= t('adm.wishes') ?></h2>
    <?php $mix = $d['mix']; ?>
    <p class="muted small"><?= t('adm.wishes_sub', ['n' => $mix['all'], 'won' => $mix['won']]) ?></p>
    <?php if ($mix['budget'] > 0): ?><p><?= t('adm.avg_budget') ?> <b><?= money($mix['budget']) ?></b></p><?php endif; ?>
    <ul class="mini-list">
      <?php foreach ($mix['origin'] as $r): ?><li><span><?= t('origin.' . $r['k']) ?></span><b><?= (int) $r['n'] ?></b></li><?php endforeach; ?>
      <?php foreach ($mix['usage'] as $r): ?><li><span><?= t('usage.' . $r['k']) ?></span><b><?= (int) $r['n'] ?></b></li><?php endforeach; ?>
    </ul>
    <p class="muted small"><?= t('adm.china_orders', ['n' => $s['china']]) ?></p>
  </div>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

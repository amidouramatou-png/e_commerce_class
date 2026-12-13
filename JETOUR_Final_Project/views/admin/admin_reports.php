<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/AdminController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$d = (new AdminController())->dashboard();
$s = $d['stats'];
$page_title = msg('adm.reports');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
$sum = ['orders' => 0, 'received' => 0, 'margin' => 0, 'fees' => 0];
?>
<div class="phead"><div><h1><?= t('adm.reports') ?></h1><p class="sub"><?= t('adm.reports_sub') ?></p></div><button type="button" class="btn ghost sm no-print" data-print><?= t('rec.print') ?></button></div>
<div class="card">
  <h2><?= t('adm.by_month') ?></h2>
  <div class="tw"><table class="table">
    <thead><tr><th><?= t('adm.month') ?></th><th class="num"><?= t('adm.orders') ?></th><th class="num"><?= t('adm.received') ?></th><th class="num"><?= t('adm.s_margin') ?></th><th class="num"><?= t('adm.fees') ?></th></tr></thead>
    <tbody>
    <?php foreach ($d['months'] as $m => $r): foreach ($sum as $k => $x) { $sum[$k] += $r[$k]; } ?>
      <tr><td><?= e(date('m/Y', strtotime($m . '-01'))) ?></td><td class="num"><?= (int) $r['orders'] ?></td><td class="num"><?= money($r['received']) ?></td><td class="num"><?= money($r['margin']) ?></td><td class="num"><?= money($r['fees']) ?></td></tr>
    <?php endforeach; ?>
    <tr class="strong"><td><?= t('adm.total6') ?></td><td class="num"><?= $sum['orders'] ?></td><td class="num"><?= money($sum['received']) ?></td><td class="num"><?= money($sum['margin']) ?></td><td class="num"><?= money($sum['fees']) ?></td></tr>
    </tbody></table></div>
</div>
<div class="split">
  <div class="card">
    <h2><?= t('adm.streams') ?></h2>
    <dl class="sum">
      <dt><?= t('adm.s_margin') ?></dt><dd><?= money($s['margin']) ?></dd>
      <dt><?= t('adm.s_import') ?></dt><dd><?= money($s['import']) ?></dd>
      <dt><?= t('adm.s_delivery') ?></dt><dd><?= money($s['delivery']) ?></dd>
      <dt><?= t('adm.s_paperwork') ?></dt><dd><?= money($s['paperwork']) ?></dd>
      <dt class="total"><?= t('adm.earned') ?></dt><dd class="total"><?= money($s['margin'] + $s['import'] + $s['delivery'] + $s['paperwork']) ?></dd>
    </dl>
    <p class="hint"><?= t('adm.streams_hint') ?></p>
  </div>
  <div class="card">
    <h2><?= t('adm.sales') ?></h2>
    <dl class="sum">
      <dt><?= t('adm.orders') ?></dt><dd><?= $s['orders'] ?></dd>
      <dt><?= t('adm.sales_value') ?></dt><dd><?= money($s['sales_value']) ?></dd>
      <dt><?= t('adm.received') ?></dt><dd><?= money($s['received']) ?></dd>
      <dt><?= t('adm.to_collect') ?></dt><dd><?= money($s['to_collect']) ?></dd>
      <dt><?= t('adm.waiting_pay') ?></dt><dd><?= $s['waiting_pay'] ?></dd>
    </dl>
  </div>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/VehicleController.php';
require_once __DIR__ . '/layout/icons.php';

$vc = new VehicleController();
$id = (int) ($_GET['id'] ?? 0);
$v = is_admin() ? $vc->get($id) : $vc->getOnline($id);
if ($v === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect('views/all_vehicles.php');
}
$vc->countView($id);
$photos = $vc->photos($id);
$features = array_filter(explode("\n", (string) loc($v, 'features')));
$colours = $v['colours'] ? array_map('trim', explode(',', $v['colours'])) : [];
$page_title = $v['name'];
require __DIR__ . '/layout/header.php';
?>
<div class="wrap">
  <nav class="crumb" aria-label="<?= t('nav.crumb') ?>"><a href="<?= url('views/all_vehicles.php') ?>"><?= t('nav.vehicles') ?></a> › <b><?= e($v['name']) ?></b></nav>
  <div class="det">
    <div class="gallery">
      <img class="main-img" id="mainPic" src="<?= vehicle_photo($photos[0]['file_name'] ?? null) ?>" alt="<?= e($v['name']) ?>" width="780" height="480">
      <?php if (count($photos) > 1): ?>
        <div class="thumbs">
          <?php foreach ($photos as $i => $p): ?>
            <button type="button" class="<?= $i === 0 ? 'on' : '' ?>" data-src="<?= vehicle_photo($p['file_name']) ?>" aria-label="<?= t('veh.photo_n', ['n' => $i + 1]) ?>"><img src="<?= vehicle_photo($p['file_name']) ?>" alt="" loading="lazy"></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="info">
      <h1><?= e($v['name']) ?></h1>
      <p class="sub"><?= e(loc($v, 'tagline')) ?></p>
      <p class="price"><?= t('veh.from') ?> <b><?= money((int) $v['price']) ?>*</b></p>
      <div class="meta">
        <span><?= icon('seat') ?><?= (int) $v['seats'] ?> <?= t('veh.seats') ?></span>
        <span><?= icon('x4') ?><?= t('drive.' . $v['drive']) ?></span>
        <span><?= icon('gear') ?><?= t('gear.' . $v['transmission']) ?></span>
        <span><?= icon('fuel') ?><?= t('fuel.' . $v['fuel']) ?></span>
      </div>
      <p class="stock <?= (int) $v['stock'] > 0 ? 'ok' : 'no' ?>">
        <?= (int) $v['stock'] > 0 ? t('veh.in_stock', ['n' => (int) $v['stock'], 'days' => (int) $v['lead_days']]) : t('veh.out_stock') ?>
      </p>
      <div class="row">
        <?php if (is_admin()): ?>
          <a class="btn sm" href="<?= url('views/admin/admin_vehicle_form.php?id=' . $id) ?>"><?= icon('cog') ?> <?= t('veh.edit') ?></a>
        <?php elseif ((int) $v['stock'] > 0): ?>
          <a class="btn sm" href="<?= url('views/checkout.php?vehicle=' . $id) ?>"><?= icon('cal') ?> <?= t('veh.reserve') ?></a>
          <a class="btn ghost sm" href="<?= url('views/request_vehicle.php?vehicle=' . $id) ?>"><?= t('veh.request_this') ?></a>
        <?php else: ?>
          <a class="btn sm" href="<?= url('views/request_vehicle.php?vehicle=' . $id) ?>"><?= t('veh.request_this') ?></a>
        <?php endif; ?>
      </div>
      <div class="tabs" role="tablist" data-tabs>
        <button type="button" role="tab" class="on" data-tab="ov" aria-selected="true"><?= t('veh.overview') ?></button>
        <button type="button" role="tab" data-tab="sp" aria-selected="false"><?= t('veh.specs') ?></button>
        <button type="button" role="tab" data-tab="fe" aria-selected="false"><?= t('veh.features') ?></button>
      </div>
      <div class="tab-panel" data-panel="ov"><p class="desc"><?= nl2br(e(loc($v, 'description'))) ?></p></div>
      <div class="tab-panel" data-panel="sp">
        <dl class="kv">
          <dt><?= t('veh.engine') ?></dt><dd><?= e($v['engine']) ?></dd>
          <dt><?= t('veh.power') ?></dt><dd><?= e($v['power']) ?></dd>
          <dt><?= t('veh.gearbox') ?></dt><dd><?= t('gear.' . $v['transmission']) ?></dd>
          <dt><?= t('veh.fuel') ?></dt><dd><?= t('fuel.' . $v['fuel']) ?></dd>
          <dt><?= t('veh.drive') ?></dt><dd><?= t('drive.' . $v['drive']) ?></dd>
          <dt><?= t('veh.seats_label') ?></dt><dd><?= (int) $v['seats'] ?></dd>
          <?php if ($colours): ?><dt><?= t('veh.colours') ?></dt><dd><?= e(implode(', ', $colours)) ?></dd><?php endif; ?>
          <dt><?= t('veh.delay') ?></dt><dd><?= t('veh.days', ['n' => (int) $v['lead_days']]) ?></dd>
        </dl>
      </div>
      <div class="tab-panel" data-panel="fe">
        <?php if ($features): ?><ul class="feats"><?php foreach ($features as $fe): ?><li><?= icon('check') ?><?= e($fe) ?></li><?php endforeach; ?></ul>
        <?php else: ?><p class="muted"><?= t('veh.no_features') ?></p><?php endif; ?>
      </div>
      <p class="note">* <?= e(cfg('note_' . current_lang())) ?></p>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>

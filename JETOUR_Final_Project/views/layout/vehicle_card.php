<?php
// Vehicle card
$drive = $v['drive'] === '2wd' ? null : strtoupper($v['drive'] === '4wd' ? '4x4' : 'AWD');
?>
<a class="car" href="<?= url('views/single_vehicle.php?id=' . (int) $v['id']) ?>">
  <span class="car-pic">
    <img src="<?= vehicle_photo($v['cover'] ?? null) ?>" alt="<?= e($v['name']) ?>" loading="lazy" width="630" height="324">
    <?php if ((int) $v['stock'] === 0): ?><span class="tag sold"><?= t('veh.on_order') ?></span><?php elseif ((int) $v['stock'] <= 2): ?><span class="tag"><?= t('veh.few', ['n' => (int) $v['stock']]) ?></span><?php endif; ?>
  </span>
  <span class="b">
    <h3><?= e($v['name']) ?></h3>
    <span class="txt"><?= e(loc($v, 'tagline')) ?></span>
    <span class="meta">
      <span><?= icon('seat') ?><?= (int) $v['seats'] ?> <?= t('veh.seats') ?></span>
      <span><?= icon($drive ? 'x4' : 'fuel') ?><?= $drive ?? t('fuel.' . $v['fuel']) ?></span>
    </span>
    <span class="price-line"><?= t('veh.from') ?> <b><?= money((int) $v['price']) ?></b></span>
    <span class="go"><?= t('veh.view') ?> <?= icon('arrow') ?></span>
  </span>
</a>

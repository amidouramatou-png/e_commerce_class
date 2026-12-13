<?php // Money lines ?>
<div class="card">
  <h2><?= t('ord.money') ?></h2>
  <dl class="sum">
    <dt><?= t('chk.vehicle_price') ?><?= $o['colour'] ? ' · ' . e($o['colour']) : '' ?></dt><dd><?= money((int) $o['unit_price']) ?></dd>
    <?php if ((int) $o['import_fee'] > 0): ?><dt><?= t('chk.import_fee') ?></dt><dd><?= money((int) $o['import_fee']) ?></dd><?php endif; ?>
    <dt><?= t($o['delivery_method'] === 'deliver' ? 'chk.deliver' : 'chk.collect') ?></dt><dd><?= (int) $o['delivery_fee'] > 0 ? money((int) $o['delivery_fee']) : t('chk.free') ?></dd>
    <?php if ((int) $o['paperwork']): ?><dt><?= t('chk.paperwork_fee') ?></dt><dd><?= money((int) $o['paperwork_fee']) ?></dd><?php endif; ?>
    <dt class="total"><?= t('chk.order_total') ?></dt><dd class="total"><?= money((int) $o['total']) ?></dd>
    <dt><?= t('ord.paid') ?></dt><dd><?= money((int) $o['amount_paid']) ?></dd>
    <dt class="now"><?= t('ord.left') ?></dt><dd class="now"><?= money(max(0, (int) $o['total'] - (int) $o['amount_paid'])) ?></dd>
  </dl>
  <?php if ($o['delivery_method'] === 'deliver' && $o['delivery_address']): ?><p class="muted small"><?= icon('pin') ?> <?= e($o['delivery_address']) ?></p><?php endif; ?>
  <p class="muted small"><?= t('chk.phone') ?> : <?= e($o['phone']) ?><?= $o['note'] ? '<br>' . e($o['note']) : '' ?></p>
</div>

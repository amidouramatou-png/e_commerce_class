<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once __DIR__ . '/layout/icons.php';

$page_title = msg('nav.about');
require __DIR__ . '/layout/header.php';
?>
<section class="s wrap narrow-c">
  <h1><?= t('about.title', ['name' => brand()]) ?></h1>
  <p class="lede"><?= t('about.p1') ?></p>
  <p><?= t('about.p2') ?></p>

  <h2 id="how"><?= t('about.how') ?></h2>
  <ol class="how">
    <li><b>1</b><h3><?= t('how.1') ?></h3><p><?= t('how.1t') ?></p></li>
    <li><b>2</b><h3><?= t('how.2') ?></h3><p><?= t('how.2t', ['pct' => cfg_int('deposit_percent')]) ?></p></li>
    <li><b>3</b><h3><?= t('how.3') ?></h3><p><?= t('how.3t') ?></p></li>
    <li><b>4</b><h3><?= t('how.4') ?></h3><p><?= t('how.4t') ?></p></li>
  </ol>

  <h2><?= t('about.values') ?></h2>
  <ul class="values">
    <li><?= icon('shield') ?><div><h3><?= t('about.v1') ?></h3><p><?= t('about.v1t') ?></p></div></li>
    <li><?= icon('box') ?><div><h3><?= t('about.v2') ?></h3><p><?= t('about.v2t') ?></p></div></li>
    <li><?= icon('head') ?><div><h3><?= t('about.v3') ?></h3><p><?= t('about.v3t') ?></p></div></li>
  </ul>

  <h2 id="money"><?= t('about.money_title') ?></h2>
  <p><?= t('about.money_text') ?></p>
  <table class="table">
    <tbody>
      <tr><td><?= t('about.r_vehicle') ?></td><td><?= t('about.r_vehicle_t') ?></td></tr>
      <tr><td><?= t('chk.import_fee') ?></td><td><?= t('about.r_import_t') ?></td></tr>
      <tr><td><?= t('chk.delivery_fee') ?></td><td><?= money(cfg_int('delivery_fee')) ?></td></tr>
      <tr><td><?= t('chk.paperwork_fee') ?></td><td><?= money(cfg_int('paperwork_fee')) ?></td></tr>
      <tr><td><?= t('chk.deposit') ?></td><td><?= cfg_int('deposit_percent') ?> %</td></tr>
    </tbody>
  </table>
  <p class="note"><?= e(cfg('note_' . current_lang())) ?></p>

  <h2 id="payment"><?= t('pay.how_title') ?></h2>
  <?= pay_logos() ?>
  <ol class="terms-list">
    <?php for ($i = 1; $i <= 4; $i++): ?><li><?= t('pay.how_' . $i) ?></li><?php endfor; ?>
  </ol>
  <?php if (cfg('pay_video') !== ''): ?>
    <video class="pay-video" src="<?= url('images/media/' . cfg('pay_video')) ?>" controls playsinline preload="metadata" width="720" height="405"></video>
  <?php endif; ?>

  <h2 id="terms"><?= t('terms.title') ?></h2>
  <ol class="terms-list">
    <?php for ($i = 1; $i <= 6; $i++): ?><li><?= t('terms.t' . $i, ['pct' => cfg_int('deposit_percent')]) ?></li><?php endfor; ?>
  </ol>

  <h2 id="privacy"><?= t('terms.privacy_title') ?></h2>
  <ul class="terms-list">
    <?php for ($i = 1; $i <= 4; $i++): ?><li><?= t('terms.p' . $i) ?></li><?php endfor; ?>
  </ul>
  <p><a class="btn" href="<?= url('views/contact.php') ?>"><?= t('nav.contact') ?> <?= icon('arrow') ?></a></p>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

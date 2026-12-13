<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/SettingsController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$errors = $_SESSION['form_errors'] ?? [];
$old = ($_SESSION['old'] ?? []) + (new SettingsController())->all();
unset($_SESSION['form_errors'], $_SESSION['old']);
$v = fn (string $k): string => e((string) ($old[$k] ?? ''));
$page_title = msg('adm.settings');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
$f = function (string $k, string $label, string $extra = '') use ($errors, $v): string {
    return '<div class="' . field_class($errors, $k) . '"><label for="' . $k . '">' . $label . '</label><input id="' . $k . '" name="' . $k . '" value="' . $v($k) . '" ' . $extra . '>' . field_error($errors, $k) . '</div>';
};
?>
<div class="phead"><div><h1><?= t('adm.settings') ?></h1><p class="sub"><?= t('set.sub') ?></p></div></div>
<form class="form" method="post" enctype="multipart/form-data" action="<?= url('actions/update_settings_action.php') ?>" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="split">
    <div class="card">
      <h2><?= t('set.business') ?></h2>
      <?= $f('business_name', t('set.name'), 'required maxlength="40" data-rule="length" data-min="2" data-max="40" data-error="' . t('set.err_name') . '"') ?>
      <div class="two"><?= $f('tagline_fr', t('veh.tagline') . ' (FR)', 'required maxlength="80"') ?><?= $f('tagline_en', t('veh.tagline') . ' (EN)', 'required maxlength="80"') ?></div>
      <div class="two"><?= $f('phone', t('reg.phone'), 'type="tel" maxlength="20" data-rule="phone" data-error="' . t('reg.err_phone') . '"') ?><?= $f('whatsapp', 'WhatsApp', 'inputmode="numeric" maxlength="20" placeholder="22790000000"') ?></div>
      <?= $f('email', t('reg.email'), 'type="email" maxlength="190" data-rule="email" data-error="' . t('reg.err_email') . '"') ?>
      <?= $f('address', t('set.address'), 'maxlength="160"') ?>
    </div>
    <div class="card">
      <h2><?= t('set.money') ?></h2>
      <p class="hint"><?= t('set.money_hint') ?></p>
      <?= $f('deposit_percent', t('set.deposit'), 'required inputmode="numeric" maxlength="3" data-rule="positive" data-error="' . t('set.err_percent') . '"') ?>
      <?= $f('delivery_fee', t('chk.delivery_fee') . ' (GH₵)', 'required inputmode="numeric" maxlength="12" data-rule="money" data-min="0" data-error="' . t('set.err_fee') . '"') ?>
      <?= $f('import_fee', t('set.import') . ' (GH₵)', 'required inputmode="numeric" maxlength="12" data-rule="money" data-min="0" data-error="' . t('set.err_fee') . '"') ?>
      <?= $f('paperwork_fee', t('chk.paperwork_fee') . ' (GH₵)', 'required inputmode="numeric" maxlength="12" data-rule="money" data-min="0" data-error="' . t('set.err_fee') . '"') ?>
      <div class="two"><?= $f('note_fr', t('set.note') . ' (FR)', 'maxlength="200"') ?><?= $f('note_en', t('set.note') . ' (EN)', 'maxlength="200"') ?></div>
      <h3><?= t('set.hero') ?></h3>
      <img class="hero-thumb" src="<?= e(cfg('hero_image') !== '' ? url('images/site/' . cfg('hero_image')) : url('images/site/default_hero.jpg')) ?>" alt="" width="320" height="177">
      <div class="<?= field_class($errors, 'hero') ?>"><label for="hero"><?= t('set.hero_new') ?></label><input type="file" id="hero" name="hero" accept="image/jpeg,image/png,image/webp"><?= field_error($errors, 'hero') ?></div>
      <h3><?= t('set.video') ?></h3>
      <p class="hint"><?= t('set.video_hint', ['mb' => VIDEO_MAX_BYTES / 1048576]) ?></p>
      <?php if (cfg('hero_video') !== ''): ?><video class="hero-thumb" src="<?= url('images/media/' . cfg('hero_video')) ?>" muted loop playsinline controls width="320" height="180"></video><?php endif; ?>
      <div class="<?= field_class($errors, 'video') ?>"><label for="video"><?= t(cfg('hero_video') !== '' ? 'set.video_replace' : 'set.video_new') ?></label><input type="file" id="video" name="video" accept="video/mp4,video/webm"><?= field_error($errors, 'video') ?></div>
      <h3><?= t('set.pay_video') ?></h3>
      <p class="hint"><?= t('set.pay_video_hint', ['mb' => VIDEO_MAX_BYTES / 1048576]) ?></p>
      <?php if (cfg('pay_video') !== ''): ?><video class="hero-thumb" src="<?= url('images/media/' . cfg('pay_video')) ?>" controls playsinline preload="metadata" width="320" height="180"></video><?php endif; ?>
      <div class="<?= field_class($errors, 'pay_video') ?>"><label for="pay_video"><?= t(cfg('pay_video') !== '' ? 'set.video_replace' : 'set.video_new') ?></label><input type="file" id="pay_video" name="pay_video" accept="video/mp4,video/webm"><?= field_error($errors, 'pay_video') ?></div>
    </div>
  </div>
  <button class="btn" type="submit" data-loading="<?= t('acc.saving') ?>"><?= t('acc.save') ?></button>
</form>
<?php if (cfg('hero_video') !== ''): ?>
  <form method="post" action="<?= url('actions/update_settings_action.php') ?>" data-confirm="<?= t('set.video_confirm') ?>"><?= csrf_field() ?><input type="hidden" name="op" value="remove_video"><button class="text-link danger" type="submit"><?= t('set.video_remove') ?></button></form>
<?php endif; ?>
<?php if (cfg('pay_video') !== ''): ?>
  <form method="post" action="<?= url('actions/update_settings_action.php') ?>" data-confirm="<?= t('set.video_confirm') ?>"><?= csrf_field() ?><input type="hidden" name="op" value="remove_pay_video"><button class="text-link danger" type="submit"><?= t('set.pay_video_remove') ?></button></form>
<?php endif; ?>
<?php if (cfg('hero_image') !== ''): ?>
  <form method="post" action="<?= url('actions/update_settings_action.php') ?>" data-confirm="<?= t('set.hero_confirm') ?>"><?= csrf_field() ?><input type="hidden" name="op" value="remove_hero"><button class="text-link danger" type="submit"><?= t('set.hero_remove') ?></button></form>
<?php endif; ?>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

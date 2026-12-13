<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';
require_once __DIR__ . '/layout/icons.php';

$errors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['old']);
if (is_logged_in() && !$old) {
    $me = (new UserController())->getUser((int) $_SESSION['user_id']);
    $old = ['full_name' => $me['full_name'], 'email' => $me['email'], 'phone' => $me['phone']];
}
$v = fn (string $k): string => e((string) ($old[$k] ?? ''));
$page_title = msg('nav.contact');
require __DIR__ . '/layout/header.php';
?>
<section class="s wrap">
  <div class="split">
    <div>
      <h1><?= t('con.title') ?></h1>
      <p class="sub"><?= t('con.sub') ?></p>
      <ul class="contact-list">
        <li><?= icon('pin') ?><?= e(cfg('address') !== '' ? cfg('address') : 'Niamey, Niger') ?></li>
        <?php if (cfg('phone') !== ''): ?><li><?= icon('head') ?><?= e(cfg('phone')) ?></li><?php endif; ?>
        <?php if (cfg('email') !== ''): ?><li><?= icon('mail') ?><?= e(cfg('email')) ?></li><?php endif; ?>
      </ul>
      <?php if (whatsapp_url() !== ''): ?>
        <a class="wa-big" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener noreferrer">
          <span class="wa-ic"><?= icon('chat') ?></span>
          <span><strong><?= t('wa.chat') ?></strong><small>+<?= e(cfg('whatsapp')) ?></small></span>
        </a>
      <?php endif; ?>
    </div>
    <form class="card form" method="post" action="<?= url('actions/send_message_action.php') ?>" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="two">
        <div class="<?= field_class($errors, 'full_name') ?>"><label for="full_name"><?= t('reg.name') ?></label><input id="full_name" name="full_name" value="<?= $v('full_name') ?>" required maxlength="120" autocomplete="name" data-rule="name" data-error="<?= t('reg.err_name') ?>"><?= field_error($errors, 'full_name') ?></div>
        <div class="<?= field_class($errors, 'phone') ?>"><label for="phone"><?= t('reg.phone') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label><input type="tel" id="phone" name="phone" value="<?= $v('phone') ?>" maxlength="20" autocomplete="tel" data-rule="phone" data-error="<?= t('reg.err_phone') ?>"><?= field_error($errors, 'phone') ?></div>
      </div>
      <div class="<?= field_class($errors, 'email') ?>"><label for="email"><?= t('reg.email') ?></label><input type="email" id="email" name="email" value="<?= $v('email') ?>" required maxlength="190" autocomplete="email" data-rule="email" data-error="<?= t('reg.err_email') ?>"><?= field_error($errors, 'email') ?></div>
      <div class="<?= field_class($errors, 'body') ?>"><label for="body"><?= t('con.message') ?></label><textarea id="body" name="body" rows="5" required maxlength="2000" data-rule="length" data-min="10" data-max="2000" data-error="<?= t('con.err_body') ?>"><?= $v('body') ?></textarea><?= field_error($errors, 'body') ?></div>
      <button class="btn" type="submit" data-loading="<?= t('req.sending') ?>"><?= t('con.send') ?> <?= icon('arrow') ?></button>
    </form>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

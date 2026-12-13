<?php
require_once dirname(__DIR__, 2) . '/core/core.php';

require_client();
$page_title = msg('acc.delete_title');
require_once dirname(__DIR__) . '/layout/icons.php';
require dirname(__DIR__) . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card">
    <h1 class="page-title"><?= t('acc.delete_title') ?></h1>
    <p><?= t('acc.delete_text') ?></p>
    <form method="post" action="<?= url('actions/delete_account_action.php') ?>" novalidate data-validate data-confirm="<?= t('acc.delete_confirm') ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="email"><?= t('acc.type_email') ?></label><input type="email" id="email" name="email" required maxlength="190" autocomplete="off" data-rule="email" data-error="<?= t('reg.err_email') ?>"></div>
      <div class="field"><label for="password"><?= t('reg.password') ?></label><div class="password-wrap"><input type="password" id="password" name="password" required maxlength="72" autocomplete="current-password" data-error="<?= t('login.err_empty') ?>"><?= eye_button('password') ?></div></div>
      <button class="btn danger-btn wide" type="submit"><?= t('acc.delete_btn') ?></button>
    </form>
    <p class="center"><a href="<?= url('views/account/my_account.php') ?>"><?= t('acc.back') ?></a></p>
  </div>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

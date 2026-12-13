<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PasswordResetController.php';

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
if ((new PasswordResetController())->checkLink($token) === null) {
    $_SESSION['error'] = msg('reset.err_link');
    redirect('views/forgot_password.php');
}
$errors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['form_errors']);
$page_title = msg('reset.new_title');
require_once __DIR__ . '/layout/icons.php';
require __DIR__ . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card">
    <h1 class="page-title center"><?= t('reset.new_title') ?></h1>
    <form method="post" action="<?= url('actions/reset_password_action.php') ?>" novalidate data-validate>
      <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="<?= field_class($errors, 'password') ?>"><label for="password"><?= t('acc.new_password') ?></label>
        <div class="password-wrap"><input type="password" id="password" name="password" required maxlength="72" autocomplete="new-password" autofocus data-rule="password" data-min="<?= PASSWORD_MIN_LENGTH ?>" data-error="<?= t('reg.err_password', ['min' => PASSWORD_MIN_LENGTH]) ?>"><?= eye_button('password') ?></div><?= field_error($errors, 'password') ?></div>
      <ul class="pw-rules" data-password-rules="password" aria-live="polite"><li data-check="length" data-min="<?= PASSWORD_MIN_LENGTH ?>"><?= t('reg.rule_length', ['min' => PASSWORD_MIN_LENGTH]) ?></li><li data-check="letter"><?= t('reg.rule_letter') ?></li><li data-check="number"><?= t('reg.rule_number') ?></li></ul>
      <div class="<?= field_class($errors, 'password_confirm') ?>"><label for="password_confirm"><?= t('reg.confirm') ?></label>
        <div class="password-wrap"><input type="password" id="password_confirm" name="password_confirm" required maxlength="72" autocomplete="new-password" data-rule="match" data-match="password" data-error="<?= t('reg.err_confirm') ?>"><?= eye_button('password_confirm') ?></div>
        <div class="match-status" aria-live="polite" data-match-status="password_confirm" data-match-with="password" data-ok="<?= t('reg.match_ok') ?>" data-bad="<?= t('reg.match_bad') ?>"></div><?= field_error($errors, 'password_confirm') ?></div>
      <button class="btn wide" type="submit"><?= t('reset.save') ?></button>
    </form>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

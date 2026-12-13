<?php
require_once dirname(__DIR__) . '/core/core.php';
if (is_logged_in()) {
    redirect('index.php');
}
$errors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['old']);
$v = fn (string $k): string => e($old[$k] ?? '');
$page_title = msg('reg.title');
require_once __DIR__ . '/layout/icons.php';
require __DIR__ . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card">
    <p class="kicker center"><?= t('reg.kicker') ?></p>
    <h1 class="page-title center"><?= t('reg.title') ?></h1>
    <form method="post" action="<?= url('actions/register_action.php') ?>" id="register-form" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="<?= field_class($errors, 'full_name') ?>"><label for="full_name"><?= t('reg.name') ?></label>
        <input id="full_name" name="full_name" value="<?= $v('full_name') ?>" required maxlength="120" autocomplete="name" data-rule="name" data-error="<?= t('reg.err_name') ?>"><?= field_error($errors, 'full_name') ?></div>
      <div class="<?= field_class($errors, 'email') ?>"><label for="email"><?= t('reg.email') ?></label>
        <input type="email" id="email" name="email" value="<?= $v('email') ?>" required maxlength="190" autocomplete="email" data-rule="email" data-error="<?= t('reg.err_email') ?>"><?= field_error($errors, 'email') ?></div>
      <div class="two">
        <div class="<?= field_class($errors, 'phone') ?>"><label for="phone"><?= t('reg.phone') ?></label>
          <input type="tel" id="phone" name="phone" value="<?= $v('phone') ?>" required maxlength="20" autocomplete="tel" data-rule="phone" data-error="<?= t('reg.err_phone') ?>"><?= field_error($errors, 'phone') ?></div>
        <div class="<?= field_class($errors, 'city') ?>"><label for="city"><?= t('reg.city') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label>
          <input id="city" name="city" value="<?= $v('city') ?>" maxlength="80" autocomplete="address-level2"><?= field_error($errors, 'city') ?></div>
      </div>
      <div class="<?= field_class($errors, 'password') ?>"><label for="password"><?= t('reg.password') ?></label>
        <div class="password-wrap"><input type="password" id="password" name="password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="72" autocomplete="new-password" data-rule="password" data-min="<?= PASSWORD_MIN_LENGTH ?>" data-error="<?= t('reg.err_password', ['min' => PASSWORD_MIN_LENGTH]) ?>"><?= eye_button('password') ?></div><?= field_error($errors, 'password') ?></div>
      <ul class="pw-rules" data-password-rules="password" aria-live="polite">
        <li data-check="length" data-min="<?= PASSWORD_MIN_LENGTH ?>"><?= t('reg.rule_length', ['min' => PASSWORD_MIN_LENGTH]) ?></li><li data-check="letter"><?= t('reg.rule_letter') ?></li><li data-check="number"><?= t('reg.rule_number') ?></li>
      </ul>
      <div class="<?= field_class($errors, 'password_confirm') ?>"><label for="password_confirm"><?= t('reg.confirm') ?></label>
        <div class="password-wrap"><input type="password" id="password_confirm" name="password_confirm" required maxlength="72" autocomplete="new-password" data-rule="match" data-match="password" data-error="<?= t('reg.err_confirm') ?>"><?= eye_button('password_confirm') ?></div>
        <div class="match-status" aria-live="polite" data-match-status="password_confirm" data-match-with="password" data-ok="<?= t('reg.match_ok') ?>" data-bad="<?= t('reg.match_bad') ?>"></div><?= field_error($errors, 'password_confirm') ?></div>
      <div class="<?= field_class($errors, 'terms') ?>"><label class="check"><input type="checkbox" name="terms" value="1" required data-error="<?= t('reg.err_terms') ?>"> <?= t('reg.terms') ?></label><?= field_error($errors, 'terms') ?></div>
      <button class="btn wide" type="submit" data-loading="<?= t('reg.loading') ?>"><?= t('reg.submit') ?></button>
    </form>
    <p class="center muted"><?= t('reg.have') ?> <a href="<?= url('views/login.php') ?>"><?= t('login.submit') ?></a></p>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

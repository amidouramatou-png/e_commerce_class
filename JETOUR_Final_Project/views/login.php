<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once __DIR__ . '/layout/icons.php';
if (is_logged_in()) {
    redirect('index.php');
}
$old = $_SESSION['old_email'] ?? '';
unset($_SESSION['old_email']);
$pic = cfg('hero_image') !== '' ? url('images/site/' . cfg('hero_image')) : url('images/site/default_hero.jpg');
$page_title = msg('login.title');
require __DIR__ . '/layout/header.php';
?>
<section class="s wrap">
  <div class="login-wrap">
    <div class="login-media">
      <img src="<?= e($pic) ?>" alt="" width="1170" height="646">
      <div class="caption">
        <p class="eye"><?= e(brand()) ?></p>
        <h2><?= t('login.media_title') ?></h2>
        <p><?= t('login.media_text') ?></p>
      </div>
    </div>
    <div class="login-form">
      <h1><?= t('login.title') ?></h1>
      <p class="sub"><?= t('login.kicker') ?></p>
      <form method="post" action="<?= url('actions/login_action.php') ?>" id="login-form" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="field"><label for="email"><?= t('reg.email') ?></label>
          <input type="email" id="email" name="email" value="<?= e($old) ?>" required maxlength="190" autocomplete="email" data-rule="email" data-error="<?= t('reg.err_email') ?>" <?= $old === '' ? 'autofocus' : '' ?>></div>
        <div class="field"><label for="password"><?= t('reg.password') ?></label>
          <div class="password-wrap"><input type="password" id="password" name="password" required maxlength="72" autocomplete="current-password" data-error="<?= t('login.err_empty') ?>" <?= $old !== '' ? 'autofocus' : '' ?>><?= eye_button('password') ?></div></div>
        <p class="forgot"><a href="<?= url('views/forgot_password.php') ?>"><?= t('reset.link') ?></a></p>
        <button class="btn wide" type="submit" data-loading="<?= t('login.loading') ?>"><?= t('login.submit') ?></button>
      </form>
      <p class="muted"><?= t('login.new') ?> <a href="<?= url('views/register.php') ?>"><?= t('login.create') ?></a></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

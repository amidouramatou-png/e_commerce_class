<?php
require_once __DIR__ . '/core/core.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/classes/SecurityClass.php';
require_once __DIR__ . '/views/layout/icons.php';

// Create admin once
$users = new UserClass();
if (ADMIN_SETUP_CODE === '' || $users->adminExists()) {
    http_response_code(404);
    exit('Not found.');
}
$security = new SecurityClass();
$errors = [];
$old = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    if ($security->countRecentFailuresByIp(get_ip(), 15) >= 5) {
        exit('Too many attempts. Please wait 15 minutes.');
    }
    [$old, $errors] = UserController::validateRegistration($_POST + ['terms' => 1]);
    if (!hash_equals(ADMIN_SETUP_CODE, (string) ($_POST['setup_code'] ?? ''))) {
        $errors['setup_code'] = msg('setup.err_code');
        $security->logLoginAttempt('admin_setup', get_ip(), false);
    }
    if (!$errors) {
        try {
            $id = $users->addAdmin($old['full_name'], $old['email'], $old['phone'], password_hash($old['password'], PASSWORD_DEFAULT));
            $security->logAdminAction($id, 'admin_created', get_ip());
            $_SESSION['success'] = msg('setup.done');
            redirect('views/login.php');
        } catch (mysqli_sql_exception $e) {
            $errors['email'] = msg('reg.err_email_taken');
        }
    }
}
$v = fn (string $k): string => e((string) ($old[$k] ?? ''));
$page_title = msg('setup.title');
require __DIR__ . '/views/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card">
    <h1><?= t('setup.title') ?></h1>
    <p class="sub"><?= t('setup.sub') ?></p>
    <form method="post" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="<?= field_class($errors, 'setup_code') ?>"><label for="setup_code"><?= t('setup.code') ?></label><input type="password" id="setup_code" name="setup_code" required autocomplete="off"><?= field_error($errors, 'setup_code') ?></div>
      <div class="<?= field_class($errors, 'full_name') ?>"><label for="full_name"><?= t('reg.name') ?></label><input id="full_name" name="full_name" value="<?= $v('full_name') ?>" required maxlength="120" autocomplete="name" data-rule="name" data-error="<?= t('reg.err_name') ?>"><?= field_error($errors, 'full_name') ?></div>
      <div class="<?= field_class($errors, 'email') ?>"><label for="email"><?= t('reg.email') ?></label><input type="email" id="email" name="email" value="<?= $v('email') ?>" required maxlength="190" autocomplete="email" data-rule="email" data-error="<?= t('reg.err_email') ?>"><?= field_error($errors, 'email') ?></div>
      <div class="<?= field_class($errors, 'phone') ?>"><label for="phone"><?= t('reg.phone') ?></label><input type="tel" id="phone" name="phone" value="<?= $v('phone') ?>" required maxlength="20" autocomplete="tel" data-rule="phone" data-error="<?= t('reg.err_phone') ?>"><?= field_error($errors, 'phone') ?></div>
      <div class="<?= field_class($errors, 'password') ?>"><label for="password"><?= t('reg.password') ?></label><div class="password-wrap"><input type="password" id="password" name="password" required maxlength="72" autocomplete="new-password" data-rule="password" data-min="<?= PASSWORD_MIN_LENGTH ?>" data-error="<?= t('reg.err_password', ['min' => PASSWORD_MIN_LENGTH]) ?>"><?= eye_button('password') ?></div><?= field_error($errors, 'password') ?></div>
      <div class="<?= field_class($errors, 'password_confirm') ?>"><label for="password_confirm"><?= t('reg.confirm') ?></label><div class="password-wrap"><input type="password" id="password_confirm" name="password_confirm" required maxlength="72" autocomplete="new-password" data-rule="match" data-match="password" data-error="<?= t('reg.err_confirm') ?>"><?= eye_button('password_confirm') ?></div><?= field_error($errors, 'password_confirm') ?></div>
      <button class="btn wide" type="submit"><?= t('setup.submit') ?></button>
    </form>
  </div>
</section>
<?php require __DIR__ . '/views/layout/footer.php'; ?>

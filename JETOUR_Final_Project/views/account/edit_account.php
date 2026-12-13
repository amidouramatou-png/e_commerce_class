<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_once dirname(__DIR__, 2) . '/controllers/UserController.php';

require_login();
$user = (new UserController())->getUser((int) $_SESSION['user_id']);
$errors = $_SESSION['form_errors'] ?? [];
$old = ($_SESSION['old'] ?? []) + $user;
unset($_SESSION['form_errors'], $_SESSION['old']);
$page_title = msg('acc.edit');
require_once dirname(__DIR__) . '/layout/icons.php';
require dirname(__DIR__) . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card">
    <h1 class="page-title"><?= t('acc.edit') ?></h1>
    <form method="post" action="<?= url('actions/update_account_action.php') ?>" novalidate data-validate>
      <?= csrf_field() ?>
      <div class="<?= field_class($errors, 'full_name') ?>"><label for="full_name"><?= t('reg.name') ?></label><input id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required maxlength="120" autocomplete="name" data-rule="name" data-error="<?= t('reg.err_name') ?>"><?= field_error($errors, 'full_name') ?></div>
      <div class="field"><label for="email"><?= t('reg.email') ?></label><input id="email" value="<?= e($user['email']) ?>" disabled></div>
      <div class="<?= field_class($errors, 'phone') ?>"><label for="phone"><?= t('reg.phone') ?></label><input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" required maxlength="20" autocomplete="tel" data-rule="phone" data-error="<?= t('reg.err_phone') ?>"><?= field_error($errors, 'phone') ?></div>
      <div class="<?= field_class($errors, 'city') ?>"><label for="city"><?= t('reg.city') ?></label><input id="city" name="city" value="<?= e($old['city'] ?? '') ?>" maxlength="80" autocomplete="address-level2"><?= field_error($errors, 'city') ?></div>
      <div class="<?= field_class($errors, 'address') ?>"><label for="address"><?= t('chk.address') ?></label><textarea id="address" name="address" rows="2" maxlength="255" autocomplete="street-address"><?= e($old['address'] ?? '') ?></textarea><?= field_error($errors, 'address') ?></div>
      <button class="btn wide" type="submit"><?= t('acc.save') ?></button>
    </form>
    <p class="center"><a href="<?= url(is_admin() ? 'views/admin/admin_dashboard.php' : 'views/account/my_account.php') ?>"><?= t('acc.back') ?></a></p>
  </div>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

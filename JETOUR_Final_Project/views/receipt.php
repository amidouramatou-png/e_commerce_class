<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/ReceiptController.php';
require_once __DIR__ . '/layout/icons.php';

require_login();
$r = (new ReceiptController())->get((int) ($_GET['id'] ?? 0), is_admin() ? null : (int) $_SESSION['user_id']);
if ($r === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect(is_admin() ? 'views/admin/admin_payments.php' : 'views/account/my_account.php');
}
$page_title = $r['receipt_no'];
require __DIR__ . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card receipt">
    <p class="logo"><?= e(brand()) ?></p>
    <h1><?= t('rec.title') ?></h1>
    <?= $r['html'] ?>
    <p class="muted small"><?= t('rec.email_' . $r['email_status']) ?></p>
    <button type="button" class="btn ghost no-print" data-print><?= t('rec.print') ?></button>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

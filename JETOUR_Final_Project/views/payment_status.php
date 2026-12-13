<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/controllers/ReceiptController.php';
require_once __DIR__ . '/layout/icons.php';

require_client();
$ref = is_string($_GET['ref'] ?? null) ? $_GET['ref'] : '';
$p = (new PaymentController())->getByReference($ref);
if ($p === null || (int) $p['user_id'] !== (int) $_SESSION['user_id']) {
    redirect('views/account/my_orders.php');
}
$receipt = $p['status'] === 'succeeded' ? (new ReceiptController())->getByPayment((int) $p['id']) : null;
$refund = str_starts_with((string) $p['failure_reason'], 'REFUND');
$back = 'views/account/order_detail.php?id=' . (int) $p['order_id'];
$page_title = msg('pay.result');
require __DIR__ . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card center">
    <?php if ($p['status'] === 'succeeded' && !$refund): ?>
      <div class="big-icon ok"><?= icon('check') ?></div>
      <h1><?= t('pay.ok_title') ?></h1>
      <p class="lede"><?= t($p['kind'] === 'balance' ? 'pay.ok_balance' : 'pay.ok_order') ?></p>
      <div class="row center">
        <?php if ($receipt): ?><a class="btn" href="<?= url('views/receipt.php?id=' . (int) $receipt['id']) ?>"><?= t('rec.see') ?></a><?php endif; ?>
        <a class="btn ghost" href="<?= url($back) ?>"><?= t('ord.see') ?></a>
      </div>
    <?php elseif ($refund): ?>
      <h1><?= t('pay.refund_title') ?></h1>
      <p class="lede"><?= t('pay.refund_text') ?></p>
      <a class="btn" href="<?= url($back) ?>"><?= t('ord.see') ?></a>
    <?php elseif ($p['status'] === 'failed'): ?>
      <h1><?= t('pay.fail_title') ?></h1>
      <p class="lede"><?= t(str_starts_with((string) $p['failure_reason'], 'pay.') ? (string) $p['failure_reason'] : 'pay.reason_declined') ?></p>
      <a class="btn" href="<?= url('views/payment.php?order=' . (int) $p['order_id']) ?>"><?= t('pay.retry') ?></a>
    <?php else: ?>
      <h1><?= t('pay.pending_title') ?></h1>
      <p class="lede"><?= t('pay.pending') ?></p>
      <a class="btn" href="<?= url('views/payment_status.php?ref=' . rawurlencode($ref)) ?>"><?= t('pay.refresh') ?></a>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_once dirname(__DIR__, 2) . '/controllers/OrderController.php';
require_once dirname(__DIR__, 2) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

require_client();
$oc = new OrderController();
$o = $oc->getForUser((int) ($_GET['id'] ?? 0), (int) $_SESSION['user_id']);
if ($o === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect('views/account/my_orders.php');
}
$events = $oc->events((int) $o['id']);
$payments = (new PaymentController())->listForOrder((int) $o['id']);
$due = PaymentController::dueNow($o);
$page_title = $o['order_ref'];
require dirname(__DIR__) . '/layout/header.php';
?>
<section class="s wrap">
  <p class="crumb"><a href="<?= url('views/account/my_orders.php') ?>"><?= t('ord.title') ?></a> › <b><?= e($o['order_ref']) ?></b></p>
  <div class="s-head">
    <div><h1><?= e($o['vehicle_name']) ?></h1><p class="sub"><?= e($o['order_ref']) ?> · <?= t('route.' . $o['origin']) ?></p></div>
    <p><?= status_pill($o['status'], $o['origin']) ?> <?= pay_pill($o['payment_status']) ?></p>
  </div>
  <div class="card"><?php require dirname(__DIR__) . '/layout/timeline.php'; ?></div>
  <div class="split">
    <?php require dirname(__DIR__) . '/layout/order_money.php'; ?>
    <div class="card">
      <h2><?= t('ord.actions') ?></h2>
      <?php if ($due): ?>
        <p><?= t('pay.kind_' . $due['kind']) ?> : <b><?= money($due['amount']) ?></b></p>
        <a class="btn" href="<?= url('views/payment.php?order=' . (int) $o['id']) ?>"><?= icon('shield') ?> <?= t('pay.go') ?></a>
        <?php if ($due['kind'] === 'balance'): ?><p class="hint"><?= t('ord.balance_hint') ?></p><?php endif; ?>
      <?php endif; ?>
      <?php if ($o['status'] === 'pending_payment'): ?>
        <form method="post" action="<?= url('actions/cancel_order_action.php') ?>" data-confirm="<?= t('ord.confirm_cancel') ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><button class="text-link danger" type="submit"><?= t('ord.cancel') ?></button>
        </form>
      <?php elseif ($oc->cancelRequested($events) && $o['status'] !== 'cancelled'): ?>
        <p class="notice"><?= t('ord.cancel_waiting') ?></p>
      <?php elseif (in_array($o['status'], OrderController::CANCEL_REQUEST_STATUSES, true)): ?>
        <details class="cancel-box"<?= isset($_SESSION['old_reason']) ? ' open' : '' ?>>
          <summary class="text-link danger"><?= t('ord.cancel_ask') ?></summary>
          <form class="form" method="post" action="<?= url('actions/request_cancel_action.php') ?>" novalidate data-validate>
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
            <p class="hint"><?= t('ord.cancel_rules') ?> <a href="<?= url('views/about.php#terms') ?>"><?= t('ord.cancel_policy') ?></a></p>
            <div class="field"><label for="reason"><?= t('ord.cancel_reason') ?></label>
              <textarea id="reason" name="reason" rows="3" required minlength="10" maxlength="500" data-error="<?= t('ord.err_reason') ?>"><?= e($_SESSION['old_reason'] ?? '') ?></textarea></div>
            <button class="btn outline small" type="submit"><?= t('ord.cancel_send') ?></button>
          </form>
        </details>
        <?php unset($_SESSION['old_reason']); ?>
      <?php elseif ($o['status'] !== 'cancelled'): ?>
        <p class="hint"><?= t('ord.contact_hint') ?> <a href="<?= url('views/contact.php') ?>"><?= t('nav.contact') ?></a></p>
      <?php endif; ?>
      <?php if ($o['payment_status'] === 'refund_due'): ?><p class="notice"><?= t('ord.refund_due') ?></p><?php endif; ?>
      <h3><?= t('pay.history') ?></h3>
      <?php $ok = array_filter($payments, fn ($p) => $p['status'] === 'succeeded'); if ($ok): ?>
        <ul class="mini-list"><?php foreach ($ok as $p): ?>
          <li><span><?= t('pay.kind_' . $p['kind']) ?> · <?= e(date('d/m/Y', strtotime($p['paid_at']))) ?></span><span><?= money((int) $p['amount']) ?><?php if ($p['receipt_id']): ?> · <a href="<?= url('views/receipt.php?id=' . (int) $p['receipt_id']) ?>"><?= t('rec.title') ?></a><?php endif; ?></span></li>
        <?php endforeach; ?></ul>
      <?php else: ?><p class="muted"><?= t('pay.none') ?></p><?php endif; ?>
    </div>
  </div>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

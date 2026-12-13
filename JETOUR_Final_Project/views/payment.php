<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/controllers/OrderController.php';
require_once __DIR__ . '/layout/icons.php';

require_client();
$id = (int) ($_GET['order'] ?? 0);
$o = (new OrderController())->getForUser($id, (int) $_SESSION['user_id']);
if ($o === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect('views/account/my_orders.php');
}
$pay = new PaymentController();
$due = PaymentController::dueNow($o);
$page_title = msg('pay.title');
require __DIR__ . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card center">
    <p class="eye"><?= t('pay.for_order', ['ref' => $o['order_ref']]) ?></p>
    <h1><?= t('pay.title') ?></h1>
    <p class="muted"><?= e($o['vehicle_name']) ?></p>
    <?php if ($due !== null): ?>
      <p class="kind"><?= t('pay.kind_' . $due['kind']) ?></p>
      <p class="big-price"><?= money($due['amount']) ?></p>
      <?php if ($due['kind'] !== 'full'): ?><p class="muted small"><?= t('pay.of_total', ['total' => money((int) $o['total'])]) ?></p><?php endif; ?>
      <?php if ($pay->isSimulation()): ?><p class="notice"><?= t('pay.test_mode') ?></p><?php endif; ?>
      <form method="post" action="<?= url('actions/process_payment_action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="order" value="<?= (int) $o['id'] ?>">
        <button class="btn wide" type="submit" data-loading="<?= t('pay.processing') ?>"><?= icon('shield') ?> <?= t('pay.go') ?></button>
      </form>
      <p class="muted small"><?= t('pay.secure') ?></p>
      <?= pay_logos() ?>
      <?php if ($o['status'] === 'pending_payment'): ?>
        <form method="post" action="<?= url('actions/cancel_order_action.php') ?>" data-confirm="<?= t('ord.confirm_cancel') ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><button class="text-link danger" type="submit"><?= t('ord.cancel') ?></button>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <p class="notice"><?= t('pay.nothing') ?></p>
      <a class="btn" href="<?= url('views/account/order_detail.php?id=' . (int) $o['id']) ?>"><?= t('ord.see') ?></a>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_once dirname(__DIR__, 2) . '/controllers/OrderController.php';
require_once dirname(__DIR__, 2) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

require_client();
$orders = (new OrderController())->listForUser((int) $_SESSION['user_id']);
$page_title = msg('ord.title');
require dirname(__DIR__) . '/layout/header.php';
?>
<section class="s wrap">
  <p class="crumb"><a href="<?= url('views/account/my_account.php') ?>"><?= t('acc.title') ?></a> › <b><?= t('ord.title') ?></b></p>
  <h1><?= t('ord.title') ?></h1>
  <?php if ($orders): ?>
    <div class="order-list">
      <?php foreach ($orders as $o): $due = PaymentController::dueNow($o); ?>
        <article class="card order-row">
          <img src="<?= vehicle_photo($o['cover']) ?>" alt="" width="160" height="82">
          <div>
            <h2><?= e($o['vehicle_name']) ?></h2>
            <p class="muted small"><?= e($o['order_ref']) ?> · <?= e(date('d/m/Y', strtotime($o['created_at']))) ?> · <?= t('route.' . $o['origin']) ?></p>
            <p><?= status_pill($o['status'], $o['origin']) ?> <?= pay_pill($o['payment_status']) ?></p>
          </div>
          <div class="right">
            <p class="num"><?= money((int) $o['total']) ?></p>
            <?php if ($due): ?><a class="btn sm" href="<?= url('views/payment.php?order=' . (int) $o['id']) ?>"><?= t('pay.kind_' . $due['kind']) ?> · <?= money($due['amount']) ?></a><?php endif; ?>
            <a class="link-red" href="<?= url('views/account/order_detail.php?id=' . (int) $o['id']) ?>"><?= t('ord.see') ?> <?= icon('arrow') ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty"><p><?= t('ord.none') ?></p><a class="btn" href="<?= url('views/all_vehicles.php') ?>"><?= t('home.explore') ?></a></div>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

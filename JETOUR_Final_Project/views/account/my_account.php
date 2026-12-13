<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_once dirname(__DIR__, 2) . '/controllers/UserController.php';
require_once dirname(__DIR__, 2) . '/controllers/OrderController.php';
require_once dirname(__DIR__, 2) . '/controllers/RequestController.php';
require_once dirname(__DIR__, 2) . '/controllers/ReceiptController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

require_client();
$uid = (int) $_SESSION['user_id'];
$me = (new UserController())->getUser($uid);
$orders = (new OrderController())->listForUser($uid);
$requests = (new RequestController())->listForUser($uid);
$receipts = (new ReceiptController())->listForUser($uid);
$quoted = count(array_filter($requests, fn ($r) => $r['status'] === 'quoted'));
$page_title = msg('acc.title');
require dirname(__DIR__) . '/layout/header.php';
?>
<section class="s wrap">
  <h1><?= t('acc.hello', ['name' => explode(' ', $me['full_name'])[0]]) ?></h1>
  <p class="sub"><?= t('acc.sub') ?></p>
  <?php if ($quoted > 0): ?><p class="notice good"><?= icon('spark') ?> <?= t('acc.quotes_waiting', ['n' => $quoted]) ?> <a href="<?= url('views/account/my_requests.php') ?>"><?= t('acc.see_all') ?></a></p><?php endif; ?>
  <div class="acc-grid">
    <div class="card">
      <h2><?= t('ord.title') ?></h2>
      <?php if ($orders): ?>
        <ul class="mini-list">
          <?php foreach (array_slice($orders, 0, 4) as $o): ?>
            <li><a href="<?= url('views/account/order_detail.php?id=' . (int) $o['id']) ?>"><b><?= e($o['order_ref']) ?></b> · <?= e($o['vehicle_name']) ?></a><?= status_pill($o['status'], $o['origin']) ?></li>
          <?php endforeach; ?>
        </ul>
        <a class="link-red" href="<?= url('views/account/my_orders.php') ?>"><?= t('acc.see_all') ?> <?= icon('arrow') ?></a>
      <?php else: ?><p class="muted"><?= t('ord.none') ?></p><a class="btn sm" href="<?= url('views/all_vehicles.php') ?>"><?= t('home.explore') ?></a><?php endif; ?>
    </div>
    <div class="card">
      <h2><?= t('req.mine') ?></h2>
      <?php if ($requests): ?>
        <ul class="mini-list">
          <?php foreach (array_slice($requests, 0, 4) as $r): ?>
            <li><span><b><?= e($r['request_ref']) ?></b> · <?= e($r['kind'] === 'advice' ? msg('req.tab_advice') . ' · ' . money((int) $r['budget']) : (string) $r['model_text']) ?></span><span class="pill rq-<?= e($r['status']) ?>"><?= t('rq.' . $r['status']) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <a class="link-red" href="<?= url('views/account/my_requests.php') ?>"><?= t('acc.see_all') ?> <?= icon('arrow') ?></a>
      <?php else: ?><p class="muted"><?= t('req.none') ?></p><a class="btn sm" href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= t('req.advice_title') ?></a><?php endif; ?>
    </div>
    <div class="card">
      <h2><?= t('acc.details') ?></h2>
      <p><?= e($me['full_name']) ?><br><span class="muted"><?= e($me['email']) ?> · <?= e($me['phone']) ?></span><?php if ($me['city']): ?><br><span class="muted"><?= e($me['city']) ?></span><?php endif; ?></p>
      <div class="row">
        <a class="btn ghost sm" href="<?= url('views/account/edit_account.php') ?>"><?= t('acc.edit') ?></a>
        <a class="btn ghost sm" href="<?= url('views/account/change_pass.php') ?>"><?= t('acc.pass_title') ?></a>
      </div>
      <p><a class="text-link danger" href="<?= url('views/account/delete_account.php') ?>"><?= t('acc.delete_title') ?></a></p>
    </div>
    <div class="card">
      <h2><?= t('rec.list') ?></h2>
      <?php if ($receipts): ?>
        <ul class="mini-list">
          <?php foreach (array_slice($receipts, 0, 5) as $rc): ?>
            <li><a href="<?= url('views/receipt.php?id=' . (int) $rc['id']) ?>"><b><?= e($rc['receipt_no']) ?></b> · <?= e($rc['order_ref']) ?></a><span class="num"><?= money((int) $rc['amount']) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?><p class="muted"><?= t('rec.none') ?></p><?php endif; ?>
    </div>
  </div>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

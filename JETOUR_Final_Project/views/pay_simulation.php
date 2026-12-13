<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/PaymentController.php';
require_once __DIR__ . '/layout/icons.php';

require_client();
$ref = is_string($_GET['ref'] ?? null) ? $_GET['ref'] : '';
$p = (new PaymentController())->getPendingForUser($ref, (int) $_SESSION['user_id']);
if ($p === null) {
    $_SESSION['error'] = msg('pay.err_not_payable');
    redirect('views/account/my_orders.php');
}
$page_title = msg('pay.sim_title');
require __DIR__ . '/layout/header.php';
?>
<section class="s form-page">
  <div class="card form-card">
    <p class="notice"><?= t('pay.test_mode') ?></p>
    <h1><?= t('pay.sim_title') ?></h1>
    <p class="sum-row"><span><?= e($p['reference']) ?></span><b><?= money((int) $p['amount']) ?></b></p>
    <form method="post" action="<?= url('actions/simulate_payment_action.php') ?>" novalidate data-validate>
      <?= csrf_field() ?><input type="hidden" name="ref" value="<?= e($p['reference']) ?>">
      <fieldset class="choice">
        <legend><?= t('pay.method') ?></legend>
        <label class="option"><input type="radio" name="method" value="card" checked data-paymethod><span><strong><?= t('foot.card') ?></strong>Visa · Mastercard</span></label>
        <label class="option"><input type="radio" name="method" value="mobile_money" data-paymethod><span><strong><?= t('foot.mobile') ?></strong><?= t('pay.mobile_text') ?></span></label>
      </fieldset>
      <div class="field">
        <label for="number" data-label-card="<?= t('pay.card_no') ?>" data-label-mobile="<?= t('pay.phone_no') ?>"><?= t('pay.card_no') ?></label>
        <input id="number" name="number" inputmode="numeric" autocomplete="off" required maxlength="23" data-rule="length" data-min="8" data-max="23" data-error="<?= t('pay.err_number') ?>">
      </div>
      <p class="hint"><?= t('pay.sim_hint') ?></p>
      <button class="btn wide" type="submit" data-loading="<?= t('pay.processing') ?>"><?= t('pay.pay_amount', ['amount' => money((int) $p['amount'])]) ?></button>
    </form>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/OrderController.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';
require_once __DIR__ . '/layout/icons.php';

require_client();
$vehicleId = (int) ($_GET['vehicle'] ?? 0);
$requestId = (int) ($_GET['request'] ?? 0);
$src = (new OrderController())->source($vehicleId, $requestId, (int) $_SESSION['user_id']);
if ($src === null) {
    $_SESSION['error'] = msg('chk.err_unavailable');
    redirect($requestId > 0 ? 'views/account/my_requests.php' : 'views/all_vehicles.php');
}
$me = (new UserController())->getUser((int) $_SESSION['user_id']);
$errors = $_SESSION['form_errors'] ?? [];
$old = ($_SESSION['old'] ?? []) + ['phone' => $me['phone'], 'delivery_address' => $me['address'] ?? '', 'delivery_method' => 'collect', 'pay_plan' => 'deposit'];
unset($_SESSION['form_errors'], $_SESSION['old']);
$v = fn (string $k): string => e((string) ($old[$k] ?? ''));
$a = OrderController::amounts($src, 'collect', false, 'deposit');
$page_title = msg('chk.title');
require __DIR__ . '/layout/header.php';
?>
<section class="s wrap">
  <h1><?= t('chk.title') ?></h1>
  <p class="sub"><?= t('chk.sub') ?></p>
  <form class="checkout" method="post" action="<?= url('actions/checkout_action.php') ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="vehicle_id" value="<?= (int) ($src['vehicle_id'] ?? 0) ?>">
    <input type="hidden" name="request_id" value="<?= $src['type'] === 'request' ? (int) $src['id'] : 0 ?>">
    <div class="card form">
      <?php if ($src['colours']): ?>
        <div class="<?= field_class($errors, 'colour') ?>"><label for="colour"><?= t('chk.colour') ?></label>
          <select id="colour" name="colour" required data-error="<?= t('chk.err_colour') ?>"><option value=""><?= t('req.choose') ?></option>
            <?php foreach ($src['colours'] as $c): ?><option value="<?= e($c) ?>"<?= ($old['colour'] ?? '') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
          </select><?= field_error($errors, 'colour') ?></div>
      <?php endif; ?>

      <fieldset class="<?= field_class($errors, 'delivery_method') ?> choice"><legend><?= t('chk.how_get') ?></legend>
        <label class="option"><input type="radio" name="delivery_method" value="collect" data-delivery <?= $old['delivery_method'] !== 'deliver' ? 'checked' : '' ?>><span><strong><?= t('chk.collect') ?></strong><?= t('chk.collect_t', ['place' => cfg('address') !== '' ? cfg('address') : 'Niamey']) ?></span><b><?= t('chk.free') ?></b></label>
        <label class="option"><input type="radio" name="delivery_method" value="deliver" data-delivery <?= $old['delivery_method'] === 'deliver' ? 'checked' : '' ?>><span><strong><?= t('chk.deliver') ?></strong><?= t('chk.deliver_t') ?></span><b><?= money(cfg_int('delivery_fee')) ?></b></label>
        <?= field_error($errors, 'delivery_method') ?></fieldset>
      <div class="<?= field_class($errors, 'delivery_address') ?>" id="address-block"><label for="delivery_address"><?= t('chk.address') ?></label>
        <textarea id="delivery_address" name="delivery_address" rows="2" maxlength="255" autocomplete="street-address" data-rule="length" data-min="8" data-max="255" data-error="<?= t('chk.err_address') ?>"><?= $v('delivery_address') ?></textarea><?= field_error($errors, 'delivery_address') ?></div>

      <label class="option single"><input type="checkbox" name="paperwork" value="1" data-paperwork <?= !empty($old['paperwork']) ? 'checked' : '' ?>><span><strong><?= t('chk.paperwork') ?></strong><?= t('chk.paperwork_t') ?></span><b><?= money(cfg_int('paperwork_fee')) ?></b></label>

      <fieldset class="<?= field_class($errors, 'pay_plan') ?> choice"><legend><?= t('chk.how_pay') ?></legend>
        <label class="option"><input type="radio" name="pay_plan" value="deposit" data-plan <?= $old['pay_plan'] !== 'full' ? 'checked' : '' ?>><span><strong><?= t('chk.plan_deposit', ['pct' => cfg_int('deposit_percent')]) ?></strong><?= t('chk.plan_deposit_t') ?></span></label>
        <label class="option"><input type="radio" name="pay_plan" value="full" data-plan <?= $old['pay_plan'] === 'full' ? 'checked' : '' ?>><span><strong><?= t('chk.plan_full') ?></strong><?= t('chk.plan_full_t') ?></span></label>
        <?= field_error($errors, 'pay_plan') ?></fieldset>

      <div class="two">
        <div class="<?= field_class($errors, 'phone') ?>"><label for="phone"><?= t('chk.phone') ?></label><input type="tel" id="phone" name="phone" value="<?= $v('phone') ?>" required maxlength="20" autocomplete="tel" data-rule="phone" data-error="<?= t('reg.err_phone') ?>"><?= field_error($errors, 'phone') ?></div>
        <div class="field"><label for="note"><?= t('chk.note') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label><input id="note" name="note" value="<?= $v('note') ?>" maxlength="500"></div>
      </div>
      <div class="<?= field_class($errors, 'terms') ?>"><label class="check"><input type="checkbox" name="terms" value="1" required data-error="<?= t('chk.err_terms') ?>"> <?= t('chk.terms') ?> <a href="<?= url('views/about.php#terms') ?>" target="_blank" rel="noopener"><?= t('chk.read_terms') ?></a></label><?= field_error($errors, 'terms') ?></div>
    </div>

    <aside class="card summary" data-summary data-price="<?= $a['unit_price'] ?>" data-import="<?= $a['import_fee'] ?>" data-delivery-fee="<?= cfg_int('delivery_fee') ?>"
           data-paperwork-fee="<?= cfg_int('paperwork_fee') ?>" data-pct="<?= max(1, min(100, cfg_int('deposit_percent'))) ?>" data-currency="<?= MONEY_SYMBOL ?>">
      <img src="<?= vehicle_photo($src['cover']) ?>" alt="" width="630" height="324">
      <h2><?= e($src['name']) ?></h2>
      <p class="muted small"><?= $src['type'] === 'request' ? t('chk.from_quote', ['ref' => $src['ref']]) . ' · ' : '' ?><?= t('route.' . $src['origin']) ?> · <?= t('veh.days', ['n' => $src['days']]) ?></p>
      <dl class="sum">
        <dt><?= t('chk.vehicle_price') ?></dt><dd><?= money($a['unit_price']) ?></dd>
        <?php if ($a['import_fee'] > 0): ?><dt><?= t('chk.import_fee') ?></dt><dd><?= money($a['import_fee']) ?></dd><?php endif; ?>
        <dt><?= t('chk.delivery_fee') ?></dt><dd data-out="delivery"><?= money(0) ?></dd>
        <dt><?= t('chk.paperwork_fee') ?></dt><dd data-out="paperwork"><?= money(0) ?></dd>
        <dt class="total"><?= t('chk.order_total') ?></dt><dd class="total" data-out="total"><?= money($a['total']) ?></dd>
        <dt class="now"><?= t('chk.pay_now') ?></dt><dd class="now" data-out="now"><?= money($a['due_now']) ?></dd>
        <dt><?= t('chk.pay_later') ?></dt><dd data-out="later"><?= money($a['total'] - $a['due_now']) ?></dd>
      </dl>
      <button class="btn wide" type="submit" data-loading="<?= t('chk.loading') ?>"><?= t('chk.submit') ?> <?= icon('arrow') ?></button>
      <p class="hint"><?= icon('shield') ?> <?= t('chk.secure') ?></p>
    </aside>
  </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

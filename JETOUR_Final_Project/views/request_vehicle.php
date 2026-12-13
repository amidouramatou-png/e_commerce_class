<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/RequestController.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';
require_once __DIR__ . '/layout/icons.php';

require_client();
$kind = ($_GET['kind'] ?? '') === 'advice' ? 'advice' : 'model';
$me = (new UserController())->getUser((int) $_SESSION['user_id']);
$errors = $_SESSION['form_errors'] ?? [];
$old = ($_SESSION['old'] ?? []) + ['vehicle_id' => (int) ($_GET['vehicle'] ?? 0), 'phone' => $me['phone']];
unset($_SESSION['form_errors'], $_SESSION['old']);
$v = fn (string $k): string => e((string) ($old[$k] ?? ''));
$sel = fn (string $k, string $val): string => (string) ($old[$k] ?? '') === $val ? ' selected' : '';
$models = (new VehicleController())->forSelect();
$page_title = msg($kind === 'advice' ? 'req.advice_title' : 'nav.request');
require __DIR__ . '/layout/header.php';
?>
<section class="s wrap">
  <h1><?= t($kind === 'advice' ? 'req.advice_title' : 'req.model_title') ?></h1>
  <p class="sub"><?= t($kind === 'advice' ? 'req.advice_sub' : 'req.model_sub') ?></p>
  <div class="switch" role="tablist">
    <a href="<?= url('views/request_vehicle.php') ?>" class="<?= $kind === 'model' ? 'on' : '' ?>" role="tab" aria-selected="<?= $kind === 'model' ? 'true' : 'false' ?>"><?= icon('car') ?> <?= t('req.tab_model') ?></a>
    <a href="<?= url('views/request_vehicle.php?kind=advice') ?>" class="<?= $kind === 'advice' ? 'on' : '' ?>" role="tab" aria-selected="<?= $kind === 'advice' ? 'true' : 'false' ?>"><?= icon('spark') ?> <?= t('req.tab_advice') ?></a>
  </div>
  <?php if ($kind === 'advice'): ?><a class="bot-banner" href="<?= url('views/assistant.php') ?>"><?= icon('spark') ?><span><b><?= t('bot.open') ?></b><small><?= t('bot.sub') ?></small></span><?= icon('arrow') ?></a><?php endif; ?>
  <form class="card form" method="post" action="<?= url('actions/send_request_action.php') ?>" novalidate data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="kind" value="<?= $kind ?>">
    <?php if ($kind === 'model'): ?>
      <div class="two">
        <div class="<?= field_class($errors, 'vehicle_id') ?>"><label for="vehicle_id"><?= t('req.model') ?></label>
          <select id="vehicle_id" name="vehicle_id" data-other-toggle="model-other">
            <?php foreach ($models as $m): ?><option value="<?= (int) $m['id'] ?>"<?= $sel('vehicle_id', (string) $m['id']) ?>><?= e($m['name']) ?></option><?php endforeach; ?>
            <option value="0"<?= ((int) ($old['vehicle_id'] ?? 0) === 0 || !$models) ? ' selected' : '' ?>><?= t('req.other_model') ?></option>
          </select><?= field_error($errors, 'vehicle_id') ?></div>
        <div class="<?= field_class($errors, 'model_text') ?>" id="model-other"><label for="model_text"><?= t('req.model_text') ?></label>
          <input id="model_text" name="model_text" value="<?= $v('model_text') ?>" maxlength="120" placeholder="Jetour X50, Chery Tiggo 8…" data-error="<?= t('req.err_model') ?>"><?= field_error($errors, 'model_text') ?></div>
      </div>
      <div class="two">
        <div class="<?= field_class($errors, 'colour') ?>"><label for="colour"><?= t('req.colour') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label><input id="colour" name="colour" value="<?= $v('colour') ?>" maxlength="60"></div>
        <div class="<?= field_class($errors, 'budget') ?>"><label for="budget"><?= t('req.budget') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label><input id="budget" name="budget" value="<?= $v('budget') ?>" inputmode="numeric" maxlength="12" data-rule="money" data-min="100000" data-error="<?= t('req.err_budget') ?>"><?= field_error($errors, 'budget') ?></div>
      </div>
    <?php else: ?>
      <div class="two">
        <div class="<?= field_class($errors, 'budget') ?>"><label for="budget"><?= t('req.budget') ?></label><input id="budget" name="budget" value="<?= $v('budget') ?>" inputmode="numeric" maxlength="12" required data-rule="money" data-min="100000" placeholder="300000" data-error="<?= t('req.err_budget') ?>"><?= field_error($errors, 'budget') ?></div>
        <div class="<?= field_class($errors, 'seats_needed') ?>"><label for="seats_needed"><?= t('req.seats') ?></label>
          <select id="seats_needed" name="seats_needed" required data-error="<?= t('req.err_seats') ?>"><option value=""><?= t('req.choose') ?></option><?php foreach ([2, 5, 7] as $n): ?><option value="<?= $n ?>"<?= $sel('seats_needed', (string) $n) ?>><?= $n ?>+</option><?php endforeach; ?></select><?= field_error($errors, 'seats_needed') ?></div>
      </div>
      <div class="<?= field_class($errors, 'usage_type') ?>"><span class="label"><?= t('req.usage') ?></span>
        <div class="chips">
          <?php foreach (RequestController::USAGES as $u): ?>
            <label class="chip"><input type="radio" name="usage_type" value="<?= $u ?>" <?= ($old['usage_type'] ?? '') === $u ? 'checked' : '' ?> required data-error="<?= t('req.err_usage') ?>"><span><?= t('usage.' . $u) ?></span></label>
          <?php endforeach; ?>
        </div><?= field_error($errors, 'usage_type') ?></div>
      <div class="two">
        <div class="field"><label for="fuel_pref"><?= t('req.fuel') ?></label>
          <select id="fuel_pref" name="fuel_pref"><?php foreach (RequestController::FUELS as $fu): ?><option value="<?= $fu ?>"<?= $sel('fuel_pref', $fu) ?>><?= t($fu === 'any' ? 'veh.any' : 'fuel.' . $fu) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="colour"><?= t('req.colour') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label><input id="colour" name="colour" value="<?= $v('colour') ?>" maxlength="60"></div>
      </div>
    <?php endif; ?>
    <div class="field"><span class="label"><?= t('req.origin') ?></span>
      <div class="chips">
        <?php foreach (RequestController::ORIGINS as $or): ?>
          <label class="chip"><input type="radio" name="origin_pref" value="<?= $or ?>" <?= ($old['origin_pref'] ?? 'any') === $or ? 'checked' : '' ?>><span><?= t('origin.' . $or) ?></span></label>
        <?php endforeach; ?>
      </div>
      <p class="hint"><?= t('req.origin_hint') ?></p></div>
    <div class="field"><label for="details"><?= t('req.details') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label>
      <textarea id="details" name="details" rows="4" maxlength="1500" placeholder="<?= t($kind === 'advice' ? 'req.details_ph_advice' : 'req.details_ph') ?>"><?= $v('details') ?></textarea></div>
    <div class="<?= field_class($errors, 'phone') ?>"><label for="phone"><?= t('reg.phone') ?></label><input type="tel" id="phone" name="phone" value="<?= $v('phone') ?>" required maxlength="20" autocomplete="tel" data-rule="phone" data-error="<?= t('reg.err_phone') ?>"><?= field_error($errors, 'phone') ?></div>
    <button class="btn" type="submit" data-loading="<?= t('req.sending') ?>"><?= t('req.send') ?> <?= icon('arrow') ?></button>
    <p class="hint"><?= t('req.after') ?></p>
  </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

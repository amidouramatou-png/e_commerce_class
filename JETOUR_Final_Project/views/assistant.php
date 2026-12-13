<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/VehicleController.php';
require_once dirname(__DIR__) . '/controllers/RequestController.php';
require_once dirname(__DIR__) . '/controllers/UserController.php';
require_once __DIR__ . '/layout/icons.php';

// Public details
[, $vehicles] = (new VehicleController())->shop([]);
$catalog = array_map(fn ($v) => [
    'id' => (int) $v['id'], 'name' => $v['name'], 'tagline' => loc($v, 'tagline'), 'price' => (int) $v['price'], 'priceText' => money((int) $v['price']),
    'seats' => (int) $v['seats'], 'fuel' => $v['fuel'], 'drive' => $v['drive'], 'stock' => (int) $v['stock'], 'days' => (int) $v['lead_days'],
    'link' => url('views/single_vehicle.php?id=' . (int) $v['id']), 'pic' => $v['cover'] ? url('images/vehicles/' . $v['cover']) : asset('images/site/no_photo.svg'),
], $vehicles);
if (!is_logged_in()) {
    $_SESSION['after_login'] = (string) ($_SERVER['REQUEST_URI'] ?? '');
}
$phone = is_client() ? (string) ((new UserController())->getUser((int) $_SESSION['user_id'])['phone'] ?? '') : '';
$who = is_client() ? 'client' : (is_admin() ? 'admin' : 'guest');
$keys = ['hello', 'q_budget', 'budget_other', 'budget_ph', 'budget_err', 'up_to', 'more_than', 'q_seats', 'seats_n', 'q_usage', 'q_fuel', 'q_origin', 'origin_hint',
         'thinking', 'found', 'none', 'price_note', 'in_stock', 'lead', 'over', 'see', 'q_send', 'yes', 'restart', 'q_phone', 'phone_err', 'q_details', 'details_ph',
         'skip', 'send', 'sending', 'other_phone', 'login_needed', 'login', 'register', 'admin', 'ok', 'details_auto', 'you', 'any'];
$texts = [];
foreach ($keys as $k) {
    $texts[$k] = msg('bot.' . $k);
}
foreach (RequestController::USAGES as $u) {
    $texts['usage_' . $u] = msg('usage.' . $u);
}
foreach (RequestController::FUELS as $f) {
    $texts['fuel_' . $f] = msg($f === 'any' ? 'veh.any' : 'fuel.' . $f);
}
foreach (RequestController::ORIGINS as $o) {
    $texts['origin_' . $o] = msg('origin.' . $o);
}
$page_title = msg('bot.title');
require __DIR__ . '/layout/header.php';
?>
<section class="s wrap bot-page">
  <div class="bot-head">
    <span class="bot-avatar" aria-hidden="true"><?= icon('spark') ?></span>
    <div><h1><?= t('bot.title') ?></h1><p class="sub"><?= t('bot.sub') ?></p></div>
  </div>
  <div class="card bot" id="bot" data-who="<?= $who ?>" data-phone="<?= e($phone) ?>"
       data-catalog="<?= e(json_encode($catalog, JSON_UNESCAPED_UNICODE)) ?>" data-texts="<?= e(json_encode($texts, JSON_UNESCAPED_UNICODE)) ?>"
       data-login="<?= url('views/login.php') ?>" data-nophoto="<?= asset('images/site/no_photo.svg') ?>" data-register="<?= url('views/register.php') ?>">
    <div class="bot-log" id="bot-log" hidden role="log" aria-live="polite" aria-label="<?= t('bot.title') ?>"></div>
    <div class="bot-input" id="bot-input" hidden></div>
    <noscript><p class="notice"><?= t('bot.no_js') ?> <a href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= t('req.advice_title') ?></a></p></noscript>
  </div>
  <!-- Request form -->
  <form id="bot-form" method="post" action="<?= url('actions/send_request_action.php') ?>" hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="kind" value="advice">
    <?php foreach (['budget', 'seats_needed', 'usage_type', 'fuel_pref', 'origin_pref', 'phone', 'details'] as $f): ?><input type="hidden" name="<?= $f ?>" value=""><?php endforeach; ?>
  </form>
  <p class="muted small center"><?= t('bot.prefer_form') ?> <a href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= t('req.advice_title') ?></a></p>
</section>
<script src="<?= asset('js/assistant.js') ?>"></script>
<?php require __DIR__ . '/layout/footer.php'; ?>

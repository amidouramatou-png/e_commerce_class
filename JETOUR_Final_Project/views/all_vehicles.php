<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/VehicleController.php';
require_once __DIR__ . '/layout/icons.php';

[$f, $cars] = (new VehicleController())->shop($_GET);
$page_title = msg('nav.vehicles');
require __DIR__ . '/layout/header.php';
$opt = fn (string $value, string $current): string => $value === $current ? ' selected' : '';
?>
<section class="s wrap">
  <h1><?= t('veh.title') ?></h1>
  <p class="sub"><?= t('home.models_sub') ?></p>
  <form class="filters" method="get" action="<?= url('views/all_vehicles.php') ?>" role="search">
    <div class="field grow"><label for="q"><?= t('veh.search') ?></label><input id="q" name="q" value="<?= e($f['q']) ?>" maxlength="60" placeholder="Dashing, T2, X70…"></div>
    <div class="field"><label for="seats"><?= t('veh.seats_min') ?></label>
      <select id="seats" name="seats"><option value=""><?= t('veh.any') ?></option><option value="5"<?= $opt('5', (string) $f['seats']) ?>>5+</option><option value="7"<?= $opt('7', (string) $f['seats']) ?>>7+</option></select></div>
    <div class="field"><label for="drive"><?= t('veh.drive') ?></label>
      <select id="drive" name="drive"><option value=""><?= t('veh.any') ?></option><?php foreach (VehicleController::DRIVES as $d): ?><option value="<?= $d ?>"<?= $opt($d, $f['drive']) ?>><?= t('drive.' . $d) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="fuel"><?= t('veh.fuel') ?></label>
      <select id="fuel" name="fuel"><option value=""><?= t('veh.any') ?></option><?php foreach (VehicleController::FUELS as $d): ?><option value="<?= $d ?>"<?= $opt($d, $f['fuel']) ?>><?= t('fuel.' . $d) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="max"><?= t('veh.max') ?></label><input id="max" name="max" inputmode="numeric" value="<?= $f['max'] ? (int) $f['max'] : '' ?>" placeholder="400000"></div>
    <div class="field"><label for="sort"><?= t('veh.sort') ?></label>
      <select id="sort" name="sort"><?php foreach (VehicleController::SORTS as $s): ?><option value="<?= $s ?>"<?= $opt($s, $f['sort']) ?>><?= t('sort.' . $s) ?></option><?php endforeach; ?></select></div>
    <div class="field btns"><button class="btn sm" type="submit"><?= icon('search') ?> <?= t('veh.filter') ?></button><a class="btn ghost sm" href="<?= url('views/all_vehicles.php') ?>"><?= t('veh.reset') ?></a></div>
  </form>
  <p class="count"><?= t('veh.count', ['n' => count($cars)]) ?></p>
  <?php if ($cars): ?>
    <div class="cars"><?php foreach ($cars as $v) { require __DIR__ . '/layout/vehicle_card.php'; } ?></div>
  <?php else: ?>
    <div class="empty"><p><?= t('veh.none') ?></p><a class="btn" href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= icon('spark') ?> <?= t('req.advice_title') ?></a></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

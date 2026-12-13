<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/VehicleController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$vc = new VehicleController();
$id = (int) ($_GET['id'] ?? 0);
$vehicle = $id > 0 ? $vc->get($id) : null;
if ($id > 0 && $vehicle === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect('views/admin/admin_vehicles.php');
}
$photos = $id > 0 ? $vc->photos($id) : [];
$errors = $_SESSION['form_errors'] ?? [];
$defaults = ['seats' => 5, 'stock' => 1, 'lead_days' => 21, 'drive' => '2wd', 'fuel' => 'petrol', 'transmission' => 'automatic', 'status' => 'online', 'is_featured' => 1];
$old = ($_SESSION['old'] ?? []) + ($vehicle ?? []) + $defaults;
unset($_SESSION['form_errors'], $_SESSION['old']);
// Model list
if (!isset($old['model'])) {
    [$old['model'], $old['version']] = VehicleController::splitName((string) ($old['name'] ?? ''));
}
$isOther = $old['model'] === 'other';
$v = fn (string $k): string => e((string) ($old[$k] ?? ''));
$sel = fn (string $k, string $val): string => (string) ($old[$k] ?? '') === $val ? ' selected' : '';
$page_title = msg($id ? 'veh.edit' : 'veh.add');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><p class="crumb"><a href="<?= url('views/admin/admin_vehicles.php') ?>"><?= t('adm.vehicles') ?></a> › <b><?= $id ? e($vehicle['name']) : t('veh.add') ?></b></p><h1><?= $id ? t('veh.edit') : t('veh.add') ?></h1></div></div>
<form class="card form wide-form" method="post" enctype="multipart/form-data" action="<?= url($id ? 'actions/update_vehicle_action.php' : 'actions/add_vehicle_action.php') ?>" novalidate data-validate>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="op" value="save">
  <div class="two">
    <div class="model-pick">
      <div class="<?= field_class($errors, 'model') ?>"><label for="model"><?= t('veh.model') ?></label>
        <select id="model" name="model" required data-error="<?= t('veh.err_model') ?>">
          <option value=""><?= t('veh.model_choose') ?></option>
          <?php foreach (VehicleController::MODELS as $m): ?><option value="<?= e($m) ?>"<?= $old['model'] === $m ? ' selected' : '' ?>>Jetour <?= e($m) ?></option><?php endforeach; ?>
          <option value="other"<?= $isOther ? ' selected' : '' ?>><?= t('veh.model_other') ?></option>
        </select><?= field_error($errors, 'model') ?></div>
      <div class="<?= field_class($errors, 'version') ?>" data-model-known><label for="version"><?= t('veh.version') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label><input id="version" name="version" value="<?= $v('version') ?>" maxlength="40" placeholder="Odyssey, Xplora, 1.6T…"><?= field_error($errors, 'version') ?></div>
      <div class="<?= field_class($errors, 'name') ?>" data-model-other><label for="name"><?= t('veh.name') ?> <span class="muted">(<?= t('veh.only_other') ?>)</span></label><input id="name" name="name" value="<?= $isOther ? $v('name') : '' ?>" maxlength="80" placeholder="Jetour Traveller"><?= field_error($errors, 'name') ?></div>
    </div>
    <div class="<?= field_class($errors, 'price') ?>"><label for="price"><?= t('veh.price') ?> (GH₵)</label><input id="price" name="price" value="<?= $v('price') ?>" required inputmode="numeric" maxlength="13" data-rule="money" data-min="1" data-error="<?= t('veh.err_price') ?>"><?= field_error($errors, 'price') ?></div>
  </div>
  <div class="two">
    <div class="<?= field_class($errors, 'tagline_fr') ?>"><label for="tagline_fr"><?= t('veh.tagline') ?> (FR)</label><input id="tagline_fr" name="tagline_fr" value="<?= $v('tagline_fr') ?>" required maxlength="120" data-rule="length" data-min="3" data-max="120" data-error="<?= t('veh.err_tagline') ?>"><?= field_error($errors, 'tagline_fr') ?></div>
    <div class="<?= field_class($errors, 'tagline_en') ?>"><label for="tagline_en"><?= t('veh.tagline') ?> (EN)</label><input id="tagline_en" name="tagline_en" value="<?= $v('tagline_en') ?>" required maxlength="120" data-rule="length" data-min="3" data-max="120" data-error="<?= t('veh.err_tagline') ?>"><?= field_error($errors, 'tagline_en') ?></div>
  </div>
  <div class="two">
    <div class="<?= field_class($errors, 'description_fr') ?>"><label for="description_fr"><?= t('veh.description') ?> (FR)</label><textarea id="description_fr" name="description_fr" rows="4" required maxlength="3000" data-rule="length" data-min="20" data-max="3000" data-error="<?= t('veh.err_description') ?>"><?= $v('description_fr') ?></textarea><?= field_error($errors, 'description_fr') ?></div>
    <div class="<?= field_class($errors, 'description_en') ?>"><label for="description_en"><?= t('veh.description') ?> (EN)</label><textarea id="description_en" name="description_en" rows="4" required maxlength="3000" data-rule="length" data-min="20" data-max="3000" data-error="<?= t('veh.err_description') ?>"><?= $v('description_en') ?></textarea><?= field_error($errors, 'description_en') ?></div>
  </div>
  <div class="four">
    <div class="<?= field_class($errors, 'seats') ?>"><label for="seats"><?= t('veh.seats_label') ?></label><input id="seats" name="seats" value="<?= $v('seats') ?>" required inputmode="numeric" maxlength="1" data-rule="length" data-min="1" data-max="1" data-error="<?= t('veh.err_seats') ?>"><?= field_error($errors, 'seats') ?></div>
    <div class="<?= field_class($errors, 'drive') ?>"><label for="drive"><?= t('veh.drive') ?></label><select id="drive" name="drive"><?php foreach (VehicleController::DRIVES as $x): ?><option value="<?= $x ?>"<?= $sel('drive', $x) ?>><?= t('drive.' . $x) ?></option><?php endforeach; ?></select><?= field_error($errors, 'drive') ?></div>
    <div class="<?= field_class($errors, 'fuel') ?>"><label for="fuel"><?= t('veh.fuel') ?></label><select id="fuel" name="fuel"><?php foreach (VehicleController::FUELS as $x): ?><option value="<?= $x ?>"<?= $sel('fuel', $x) ?>><?= t('fuel.' . $x) ?></option><?php endforeach; ?></select><?= field_error($errors, 'fuel') ?></div>
    <div class="<?= field_class($errors, 'transmission') ?>"><label for="transmission"><?= t('veh.gearbox') ?></label><select id="transmission" name="transmission"><?php foreach (VehicleController::GEARS as $x): ?><option value="<?= $x ?>"<?= $sel('transmission', $x) ?>><?= t('gear.' . $x) ?></option><?php endforeach; ?></select><?= field_error($errors, 'transmission') ?></div>
  </div>
  <div class="four">
    <div class="<?= field_class($errors, 'engine') ?>"><label for="engine"><?= t('veh.engine') ?></label><input id="engine" name="engine" value="<?= $v('engine') ?>" required maxlength="60" placeholder="2.0L Turbo" data-rule="length" data-min="2" data-max="60" data-error="<?= t('veh.err_engine') ?>"><?= field_error($errors, 'engine') ?></div>
    <div class="<?= field_class($errors, 'power') ?>"><label for="power"><?= t('veh.power') ?></label><input id="power" name="power" value="<?= $v('power') ?>" required maxlength="40" placeholder="254 HP" data-rule="length" data-min="2" data-max="40" data-error="<?= t('veh.err_power') ?>"><?= field_error($errors, 'power') ?></div>
    <div class="<?= field_class($errors, 'stock') ?>"><label for="stock"><?= t('veh.stock') ?></label><input id="stock" name="stock" value="<?= $v('stock') ?>" required inputmode="numeric" maxlength="3" data-rule="order" data-error="<?= t('veh.err_stock') ?>"><?= field_error($errors, 'stock') ?></div>
    <div class="<?= field_class($errors, 'lead_days') ?>"><label for="lead_days"><?= t('veh.delay') ?></label><input id="lead_days" name="lead_days" value="<?= $v('lead_days') ?>" required inputmode="numeric" maxlength="3" data-rule="positive" data-error="<?= t('veh.err_days') ?>"><?= field_error($errors, 'lead_days') ?></div>
  </div>
  <div class="two">
    <div class="<?= field_class($errors, 'cost_price') ?>"><label for="cost_price"><?= t('veh.cost') ?> <span class="muted">(<?= t('veh.cost_hint') ?>)</span></label><input id="cost_price" name="cost_price" value="<?= $v('cost_price') ?>" inputmode="numeric" maxlength="13" data-rule="money" data-min="1" data-error="<?= t('veh.err_cost') ?>"><?= field_error($errors, 'cost_price') ?></div>
    <div class="field"><label for="colours"><?= t('veh.colours') ?> <span class="muted">(<?= t('veh.colours_hint') ?>)</span></label><input id="colours" name="colours" value="<?= $v('colours') ?>" maxlength="255" placeholder="Noir, Gris, Blanc"></div>
  </div>
  <div class="two">
    <div class="field"><label for="features_fr"><?= t('veh.features') ?> (FR) <span class="muted">(<?= t('veh.one_per_line') ?>)</span></label><textarea id="features_fr" name="features_fr" rows="4"><?= $v('features_fr') ?></textarea></div>
    <div class="field"><label for="features_en"><?= t('veh.features') ?> (EN) <span class="muted">(<?= t('veh.one_per_line') ?>)</span></label><textarea id="features_en" name="features_en" rows="4"><?= $v('features_en') ?></textarea></div>
  </div>
  <div class="two">
    <div class="field"><label for="status"><?= t('ord.status') ?></label><select id="status" name="status"><option value="online"<?= $sel('status', 'online') ?>><?= t('veh.st_online') ?></option><option value="hidden"<?= $sel('status', 'hidden') ?>><?= t('veh.st_hidden') ?></option></select></div>
    <div class="field"><span class="label">&nbsp;</span><label class="check"><input type="checkbox" name="is_featured" value="1" <?= !empty($old['is_featured']) ? 'checked' : '' ?>> <?= t('veh.featured') ?></label></div>
  </div>
  <div class="<?= field_class($errors, 'photos') ?>"><label for="photos"><?= t('veh.photos') ?> <span class="muted">(<?= t('veh.photos_hint', ['max' => UPLOAD_MAX_PER_VEHICLE, 'mb' => UPLOAD_MAX_BYTES / 1048576]) ?>)</span></label>
    <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple <?= $photos ? '' : 'required' ?> data-error="<?= t('photo.err_needed', ['min' => 1]) ?>"><?= field_error($errors, 'photos') ?></div>
  <button class="btn" type="submit" data-loading="<?= t('acc.saving') ?>"><?= t('acc.save') ?></button>
</form>
<?php if ($photos): ?>
  <div class="card">
    <h2><?= t('veh.photos') ?></h2>
    <div class="photo-grid">
      <?php foreach ($photos as $i => $p): ?>
        <figure>
          <img src="<?= vehicle_photo($p['file_name']) ?>" alt="" width="200" height="103">
          <figcaption>
            <?php if ($i === 0): ?><span class="pill p-completed"><?= t('veh.cover') ?></span><?php else: ?>
              <form method="post" action="<?= url('actions/update_vehicle_action.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="op" value="cover_photo"><input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>"><button class="text-link" type="submit"><?= t('veh.make_cover') ?></button></form>
            <?php endif; ?>
            <?php if (count($photos) > 1): ?>
              <form method="post" action="<?= url('actions/update_vehicle_action.php') ?>" data-confirm="<?= t('veh.confirm_photo') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="op" value="delete_photo"><input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>"><button class="text-link danger" type="submit"><?= t('veh.delete') ?></button></form>
            <?php endif; ?>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

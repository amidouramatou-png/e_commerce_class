<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/VehicleController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$vehicles = (new VehicleController())->all();
$page_title = msg('adm.vehicles');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.vehicles') ?></h1><p class="sub"><?= t('adm.vehicles_sub') ?></p></div><a class="btn sm" href="<?= url('views/admin/admin_vehicle_form.php') ?>">+ <?= t('veh.add') ?></a></div>
<div class="card">
  <?php if ($vehicles): ?>
  <div class="tw"><table class="table stack">
    <thead><tr><th><?= t('track.vehicle') ?></th><th><?= t('veh.price') ?></th><th><?= t('veh.cost') ?></th><th><?= t('veh.stock') ?></th><th><?= t('adm.sold') ?></th><th><?= t('adm.views') ?></th><th><?= t('ord.status') ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($vehicles as $v): ?>
      <tr>
        <td><span class="with-pic"><img src="<?= vehicle_photo($v['cover']) ?>" alt="" width="72" height="37"><span><b><?= e($v['name']) ?></b><br><small class="muted"><?= (int) $v['seats'] ?> <?= t('veh.seats') ?> · <?= t('drive.' . $v['drive']) ?></small></span></span></td>
        <td class="num"><?= money((int) $v['price']) ?></td>
        <td class="num muted"><?= $v['cost_price'] !== null ? money((int) $v['cost_price']) : '—' ?></td>
        <td class="num"><?= (int) $v['stock'] === 0 ? '<span class="pill p-cancelled">0</span>' : (int) $v['stock'] ?></td>
        <td class="num"><?= (int) $v['sold'] ?></td>
        <td class="num"><?= (int) $v['view_count'] ?></td>
        <td><span class="pill <?= $v['status'] === 'online' ? 'p-completed' : 'p-pending_payment' ?>"><?= t('veh.st_' . $v['status']) ?></span></td>
        <td class="actions">
          <a class="btn ghost sm" href="<?= url('views/admin/admin_vehicle_form.php?id=' . (int) $v['id']) ?>"><?= t('veh.edit') ?></a>
          <form method="post" action="<?= url('actions/delete_vehicle_action.php') ?>" data-confirm="<?= t('veh.confirm_delete', ['name' => $v['name']]) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $v['id'] ?>"><button class="text-link danger" type="submit"><?= t('veh.delete') ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?>
    <div class="empty"><p><?= t('veh.none_admin') ?></p><a class="btn" href="<?= url('views/admin/admin_vehicle_form.php') ?>">+ <?= t('veh.add') ?></a></div>
  <?php endif; ?>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

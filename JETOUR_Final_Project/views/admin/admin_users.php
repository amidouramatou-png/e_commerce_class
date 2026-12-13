<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/AdminController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$clients = (new AdminController())->clients($q);
$page_title = msg('adm.customers');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.customers') ?></h1><p class="sub"><?= t('adm.customers_sub') ?></p></div>
  <form method="get" class="inline-search"><input name="q" value="<?= e($q) ?>" placeholder="<?= t('reg.name') ?>, <?= t('reg.email') ?>" aria-label="<?= t('veh.search') ?>"><button class="btn sm"><?= icon('search') ?></button></form></div>
<div class="card">
  <?php if ($clients): ?>
  <div class="tw"><table class="table stack">
    <thead><tr><th><?= t('reg.name') ?></th><th><?= t('reg.email') ?></th><th><?= t('reg.phone') ?></th><th><?= t('adm.orders') ?></th><th><?= t('adm.requests') ?></th><th><?= t('adm.paid_total') ?></th><th><?= t('adm.last_login') ?></th><th><?= t('ord.status') ?></th></tr></thead>
    <tbody>
    <?php foreach ($clients as $c): ?>
      <tr>
        <td><?= e($c['full_name']) ?><br><small class="muted"><?= t('adm.since', ['date' => date('d/m/Y', strtotime($c['created_at']))]) ?></small></td>
        <td><?= e($c['email']) ?></td><td><?= e($c['phone']) ?></td>
        <td class="num"><?= (int) $c['orders_n'] ?></td><td class="num"><?= (int) $c['requests_n'] ?></td>
        <td class="num"><?= money((int) $c['spent']) ?></td>
        <td><?= $c['last_login_at'] ? e(date('d/m/Y H:i', strtotime($c['last_login_at']))) : '—' ?></td>
        <td>
          <span class="pill <?= $c['status'] === 'active' ? 'p-completed' : 'p-cancelled' ?>"><?= t('usr.' . $c['status']) ?></span>
          <?php if (!str_starts_with($c['email'], 'deleted-')): $op = $c['status'] === 'active' ? 'suspend' : 'activate'; ?>
            <form method="post" action="<?= url('actions/admin_user_action.php') ?>" data-confirm="<?= t('usr.confirm_' . $op) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="op" value="<?= $op ?>"><button class="text-link <?= $op === 'suspend' ? 'danger' : '' ?>" type="submit"><?= t('usr.' . $op) ?></button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

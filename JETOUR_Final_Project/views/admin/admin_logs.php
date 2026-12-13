<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/AdminController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$logs = (new AdminController())->logs();
$page_title = msg('adm.logs');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.logs') ?></h1><p class="sub"><?= t('adm.logs_sub') ?></p></div></div>
<div class="card">
  <h2><?= t('adm.logs_actions') ?></h2>
  <?php if ($logs['actions']): ?>
  <div class="tw"><table class="table stack"><thead><tr><th><?= t('ord.date') ?></th><th><?= t('adm.action') ?></th><th><?= t('adm.details') ?></th><th>IP</th></tr></thead><tbody>
  <?php foreach ($logs['actions'] as $l): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></td><td><?= e($l['action']) ?><?= $l['target_id'] ? ' #' . (int) $l['target_id'] : '' ?></td><td><?= e((string) $l['details']) ?></td><td><?= e($l['ip_address']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
</div>
<div class="card">
  <h2><?= t('adm.logs_failed') ?></h2>
  <?php if ($logs['failed']): ?>
  <div class="tw"><table class="table stack"><thead><tr><th><?= t('ord.date') ?></th><th><?= t('reg.email') ?></th><th>IP</th></tr></thead><tbody>
  <?php foreach ($logs['failed'] as $x): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($x['attempted_at']))) ?></td><td><?= e($x['email']) ?></td><td><?= e($x['ip_address']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

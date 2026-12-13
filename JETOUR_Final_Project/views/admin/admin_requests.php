<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/RequestController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$rows = (new RequestController())->adminList($status);
$page_title = msg('adm.requests');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.requests') ?></h1><p class="sub"><?= t('adm.requests_sub') ?></p></div></div>
<nav class="tabs-row"><?php foreach (['' => 'adm.f_all', 'new' => 'rq.new', 'quoted' => 'rq.quoted', 'accepted' => 'rq.accepted', 'declined' => 'rq.declined', 'closed' => 'rq.closed'] as $k => $label): ?><a href="<?= url('views/admin/admin_requests.php' . ($k !== '' ? '?status=' . $k : '')) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= t($label) ?></a><?php endforeach; ?></nav>
<div class="card">
  <?php if ($rows): ?>
  <div class="tw"><table class="table stack">
    <thead><tr><th><?= t('ord.ref') ?></th><th><?= t('ord.date') ?></th><th><?= t('adm.client') ?></th><th><?= t('adm.wish') ?></th><th><?= t('req.budget') ?></th><th><?= t('req.origin') ?></th><th><?= t('ord.status') ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= url('views/admin/admin_request.php?id=' . (int) $r['id']) ?>"><b><?= e($r['request_ref']) ?></b></a></td>
        <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
        <td><?= e($r['full_name']) ?></td>
        <td><?= $r['kind'] === 'advice' ? icon('spark') . ' ' . t('req.tab_advice') . ' · ' . (int) $r['seats_needed'] . '+ · ' . t('usage.' . $r['usage_type']) : e((string) $r['model_text']) ?></td>
        <td class="num"><?= $r['budget'] ? money((int) $r['budget']) : '—' ?></td>
        <td><?= t('origin.' . $r['origin_pref']) ?></td>
        <td><span class="pill rq-<?= e($r['status']) ?>"><?= t('rq.' . $r['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

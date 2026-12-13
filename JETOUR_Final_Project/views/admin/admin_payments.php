<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$filter = is_string($_GET['filter'] ?? null) ? $_GET['filter'] : '';
$rows = (new PaymentController())->adminList($filter);
$page_title = msg('adm.payments');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.payments') ?></h1><p class="sub"><?= t('adm.payments_sub') ?></p></div></div>
<nav class="tabs-row"><?php foreach (['' => 'adm.f_all', 'succeeded' => 'pay.st_succeeded', 'pending' => 'pay.st_pending', 'failed' => 'pay.st_failed', 'refunds' => 'adm.f_refunds'] as $k => $label): ?><a href="<?= url('views/admin/admin_payments.php' . ($k !== '' ? '?filter=' . $k : '')) ?>" class="<?= $filter === $k ? 'on' : '' ?>"><?= t($label) ?></a><?php endforeach; ?></nav>
<div class="card">
  <?php if ($rows): ?>
  <div class="tw"><table class="table stack">
    <thead><tr><th><?= t('ord.date') ?></th><th><?= t('pay.ref') ?></th><th><?= t('ord.ref') ?></th><th><?= t('adm.client') ?></th><th><?= t('pay.kind') ?></th><th><?= t('pay.amount') ?></th><th><?= t('pay.how_paid') ?></th><th><?= t('ord.status') ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $p): $refundDue = str_starts_with((string) $p['failure_reason'], 'REFUND DUE'); ?>
      <tr>
        <td><?= e(date('d/m/Y H:i', strtotime($p['paid_at'] ?? $p['created_at']))) ?></td>
        <td><small><?= e($p['reference']) ?></small><?= $p['receipt_id'] ? '<br><a href="' . url('views/receipt.php?id=' . (int) $p['receipt_id']) . '">' . t('rec.title') . '</a>' : '' ?></td>
        <td><a href="<?= url('views/admin/admin_order.php?id=' . (int) $p['order_id']) ?>"><?= e($p['order_ref']) ?></a></td>
        <td><?= e($p['full_name']) ?></td>
        <td><?= t('pay.kind_' . $p['kind']) ?></td>
        <td class="num"><?= money((int) $p['amount']) ?></td>
        <td><?= e(str_replace('_', ' ', (string) ($p['channel'] ?: $p['provider']))) ?></td>
        <td><span class="pill pay-<?= e($p['status']) ?>"><?= t('pay.st_' . $p['status']) ?></span>
          <?php if ($refundDue): ?>
            <form class="refund" method="post" action="<?= url('actions/refund_payment_action.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input name="how" maxlength="200" required placeholder="<?= t('pay.how') ?>" aria-label="<?= t('pay.how') ?>"><button class="btn sm" type="submit"><?= t('pay.mark_refunded') ?></button></form>
          <?php elseif ($p['failure_reason'] && $p['status'] === 'succeeded'): ?><br><small class="muted"><?= e($p['failure_reason']) ?></small><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

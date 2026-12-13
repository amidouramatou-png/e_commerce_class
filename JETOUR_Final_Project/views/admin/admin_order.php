<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/OrderController.php';
require_once dirname(__DIR__, 2) . '/controllers/PaymentController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$oc = new OrderController();
$o = $oc->get((int) ($_GET['id'] ?? 0));
if ($o === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect('views/admin/admin_orders.php');
}
$events = $oc->events((int) $o['id']);
$payments = (new PaymentController())->listForOrder((int) $o['id']);
$next = OrderController::nextStatus($o);
$due = PaymentController::dueNow($o);
$page_title = $o['order_ref'];
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><p class="crumb"><a href="<?= url('views/admin/admin_orders.php') ?>"><?= t('adm.orders') ?></a> › <b><?= e($o['order_ref']) ?></b></p>
  <h1><?= e($o['order_ref']) ?> · <?= e($o['vehicle_name']) ?></h1>
  <p class="sub"><?= e($o['full_name']) ?> · <?= e($o['email']) ?> · <?= e($o['phone']) ?> · <?= t('route.' . $o['origin']) ?><?= $o['request_id'] ? ' · ' . t('adm.from_request') : '' ?></p></div>
  <p><?= status_pill($o['status'], $o['origin']) ?> <?= pay_pill($o['payment_status']) ?></p></div>
<div class="card"><?php require dirname(__DIR__) . '/layout/timeline.php'; ?></div>
<div class="split">
  <div class="card">
    <h2><?= t('adm.next_step') ?></h2>
    <?php if ($next !== null && $o['status'] !== 'pending_payment'): ?>
      <form class="form" method="post" action="<?= url('actions/update_order_action.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><input type="hidden" name="op" value="advance">
        <div class="field"><label for="note"><?= t('adm.note') ?> <span class="muted">(<?= t('reg.optional') ?>)</span></label><input id="note" name="note" maxlength="255" placeholder="<?= t('adm.note_ph') ?>"></div>
        <button class="btn" type="submit" <?= $next === 'completed' && $o['payment_status'] !== 'paid' ? 'disabled' : '' ?>><?= icon('arrow') ?> <?= t('adm.move_to', ['status' => status_label($next, $o['origin'])]) ?></button>
        <?php if ($next === 'completed' && $o['payment_status'] !== 'paid'): ?><p class="hint"><?= t('ord.err_not_paid') ?></p><?php endif; ?>
        <p class="hint"><?= t('adm.email_note') ?></p>
      </form>
    <?php elseif ($o['status'] === 'pending_payment'): ?>
      <p class="muted"><?= t('adm.wait_payment') ?></p>
    <?php else: ?>
      <p class="muted"><?= t('adm.nothing_next') ?></p>
    <?php endif; ?>
    <?php if (!in_array($o['status'], ['completed', 'cancelled'], true)): ?>
      <?php if ($oc->cancelRequested($events)): ?><p class="notice bad"><?= t('adm.cancel_asked') ?></p><?php endif; ?>
      <h3 id="cancel"><?= t('adm.cancel_title') ?></h3>
      <form class="form" method="post" action="<?= url('actions/update_order_action.php') ?>" data-confirm="<?= t('adm.cancel_confirm') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><input type="hidden" name="op" value="cancel">
        <div class="field"><label for="cnote"><?= t('adm.reason') ?></label><input id="cnote" name="note" maxlength="255"></div>
        <button class="text-link danger" type="submit"><?= t('adm.cancel_btn') ?></button>
        <?php if ((int) $o['amount_paid'] > 0): ?><p class="hint"><?= t('adm.cancel_refund') ?></p><?php endif; ?>
      </form>
    <?php endif; ?>
  </div>
  <div>
    <?php require dirname(__DIR__) . '/layout/order_money.php'; ?>
    <?php if ($o['cost_price'] !== null): ?><p class="card small"><?= t('adm.margin_line', ['m' => money((int) $o['unit_price'] - (int) $o['cost_price'])]) ?></p><?php endif; ?>
    <div class="card">
      <h2><?= t('pay.history') ?></h2>
      <?php if ($payments): ?>
        <div class="tw"><table class="table"><tbody>
          <?php foreach ($payments as $p): ?><tr><td><?= t('pay.kind_' . $p['kind']) ?><br><small class="muted"><?= e($p['reference']) ?> · <?= e($p['provider']) ?></small></td><td class="num"><?= money((int) $p['amount']) ?></td><td><span class="pill pay-<?= e($p['status']) ?>"><?= t('pay.st_' . $p['status']) ?></span><?= $p['receipt_id'] ? ' <a href="' . url('views/receipt.php?id=' . (int) $p['receipt_id']) . '">' . t('rec.title') . '</a>' : '' ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
      <?php else: ?><p class="muted"><?= t('pay.none') ?></p><?php endif; ?>
    </div>
  </div>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

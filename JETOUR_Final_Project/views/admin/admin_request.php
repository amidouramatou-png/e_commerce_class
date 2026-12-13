<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/RequestController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$r = (new RequestController())->get((int) ($_GET['id'] ?? 0));
if ($r === null) {
    $_SESSION['error'] = msg('msg.not_found');
    redirect('views/admin/admin_requests.php');
}
$errors = $_SESSION['form_errors'] ?? [];
$suggest = ['quote_model' => $r['quote_model'] ?? ($r['kind'] === 'model' ? $r['model_text'] : ''), 'quote_origin' => $r['quote_origin'] ?? ($r['origin_pref'] === 'china' ? 'china' : 'benin'),
            'quote_price' => $r['quote_price'] ?? $r['budget'], 'quote_fee' => $r['quote_fee'] ?? cfg_int('import_fee'), 'quote_days' => $r['quote_days'] ?? ($r['origin_pref'] === 'china' ? 60 : 21), 'quote_note' => $r['quote_note']];
$old = ($_SESSION['old'] ?? []) + $suggest;
unset($_SESSION['form_errors'], $_SESSION['old']);
$v = fn (string $k): string => e((string) ($old[$k] ?? ''));
$open = in_array($r['status'], ['new', 'quoted'], true);
$page_title = $r['request_ref'];
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><p class="crumb"><a href="<?= url('views/admin/admin_requests.php') ?>"><?= t('adm.requests') ?></a> › <b><?= e($r['request_ref']) ?></b></p>
  <h1><?= e($r['request_ref']) ?> · <?= t('req.tab_' . $r['kind']) ?></h1>
  <p class="sub"><?= e($r['full_name']) ?> · <?= e($r['email']) ?> · <?= e($r['phone']) ?></p></div>
  <span class="pill rq-<?= e($r['status']) ?>"><?= t('rq.' . $r['status']) ?></span></div>
<div class="split">
  <div class="card">
    <h2><?= t('adm.client_wish') ?></h2>
    <dl class="kv">
      <?php if ($r['kind'] === 'model'): ?><dt><?= t('req.model') ?></dt><dd><?= e((string) $r['model_text']) ?></dd><?php endif; ?>
      <dt><?= t('req.budget') ?></dt><dd><?= $r['budget'] ? money((int) $r['budget']) : '—' ?></dd>
      <?php if ($r['kind'] === 'advice'): ?>
        <dt><?= t('req.seats') ?></dt><dd><?= (int) $r['seats_needed'] ?>+</dd>
        <dt><?= t('req.usage') ?></dt><dd><?= t('usage.' . $r['usage_type']) ?></dd>
        <dt><?= t('req.fuel') ?></dt><dd><?= t($r['fuel_pref'] === 'any' ? 'veh.any' : 'fuel.' . $r['fuel_pref']) ?></dd>
      <?php endif; ?>
      <dt><?= t('req.origin') ?></dt><dd><?= t('origin.' . $r['origin_pref']) ?></dd>
      <dt><?= t('req.colour') ?></dt><dd><?= e($r['colour'] ?? '—') ?></dd>
      <dt><?= t('ord.date') ?></dt><dd><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></dd>
    </dl>
    <?php if ($r['details']): ?><p class="q-note"><?= nl2br(e($r['details'])) ?></p><?php endif; ?>
    <?php if ($r['order_id']): ?><p><a class="link-red" href="<?= url('views/admin/admin_order.php?id=' . (int) $r['order_id']) ?>"><?= t('adm.see_order') ?> <?= icon('arrow') ?></a></p><?php endif; ?>
    <?php if ($open): ?>
      <form method="post" action="<?= url('actions/quote_request_action.php') ?>" data-confirm="<?= t('adm.close_confirm') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="op" value="close"><button class="text-link danger" type="submit"><?= t('adm.close_request') ?></button>
      </form>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2><?= t('adm.your_answer') ?></h2>
    <?php if ($open): ?>
      <form class="form" method="post" action="<?= url('actions/quote_request_action.php') ?>" novalidate data-validate>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="op" value="quote">
        <div class="<?= field_class($errors, 'quote_model') ?>"><label for="quote_model"><?= t('adm.q_model') ?></label><input id="quote_model" name="quote_model" value="<?= $v('quote_model') ?>" required maxlength="120" data-rule="length" data-min="2" data-max="120" data-error="<?= t('req.err_model') ?>"><?= field_error($errors, 'quote_model') ?></div>
        <div class="<?= field_class($errors, 'quote_origin') ?>"><span class="label"><?= t('adm.q_origin') ?></span>
          <div class="chips"><?php foreach (['benin', 'china'] as $or): ?><label class="chip"><input type="radio" name="quote_origin" value="<?= $or ?>" <?= ($old['quote_origin'] ?? '') === $or ? 'checked' : '' ?>><span><?= t('route.' . $or) ?></span></label><?php endforeach; ?></div><?= field_error($errors, 'quote_origin') ?></div>
        <div class="two">
          <div class="<?= field_class($errors, 'quote_price') ?>"><label for="quote_price"><?= t('chk.vehicle_price') ?></label><input id="quote_price" name="quote_price" value="<?= $v('quote_price') ?>" required inputmode="numeric" data-rule="money" data-min="1" data-error="<?= t('veh.err_price') ?>"><?= field_error($errors, 'quote_price') ?></div>
          <div class="<?= field_class($errors, 'quote_fee') ?>"><label for="quote_fee"><?= t('chk.import_fee') ?></label><input id="quote_fee" name="quote_fee" value="<?= $v('quote_fee') ?>" required inputmode="numeric" data-rule="money" data-min="0" data-error="<?= t('set.err_fee') ?>"><?= field_error($errors, 'quote_fee') ?></div>
        </div>
        <div class="<?= field_class($errors, 'quote_days') ?>"><label for="quote_days"><?= t('veh.delay') ?></label><input id="quote_days" name="quote_days" value="<?= $v('quote_days') ?>" required inputmode="numeric" maxlength="3" data-rule="positive" data-error="<?= t('veh.err_days') ?>"><?= field_error($errors, 'quote_days') ?></div>
        <div class="field"><label for="quote_note"><?= t('adm.q_note') ?></label><textarea id="quote_note" name="quote_note" rows="4" maxlength="500" placeholder="<?= t('adm.q_note_ph') ?>"><?= $v('quote_note') ?></textarea></div>
        <button class="btn" type="submit"><?= t($r['status'] === 'quoted' ? 'adm.update_quote' : 'adm.send_quote') ?> <?= icon('arrow') ?></button>
      </form>
    <?php elseif ($r['quote_model']): ?>
      <h3><?= e($r['quote_model']) ?></h3>
      <dl class="sum"><dt><?= t('chk.vehicle_price') ?></dt><dd><?= money((int) $r['quote_price']) ?></dd><dt><?= t('chk.import_fee') ?></dt><dd><?= money((int) $r['quote_fee']) ?></dd><dt><?= t('req.route') ?></dt><dd><?= t('route.' . $r['quote_origin']) ?> · <?= t('veh.days', ['n' => (int) $r['quote_days']]) ?></dd></dl>
      <?php if ($r['quote_note']): ?><p class="q-note"><?= nl2br(e($r['quote_note'])) ?></p><?php endif; ?>
    <?php else: ?><p class="muted"><?= t('adm.no_data') ?></p><?php endif; ?>
  </div>
</div>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

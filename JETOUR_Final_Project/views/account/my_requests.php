<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_once dirname(__DIR__, 2) . '/controllers/RequestController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

require_client();
$requests = (new RequestController())->listForUser((int) $_SESSION['user_id']);
$page_title = msg('req.mine');
require dirname(__DIR__) . '/layout/header.php';
?>
<section class="s wrap">
  <p class="crumb"><a href="<?= url('views/account/my_account.php') ?>"><?= t('acc.title') ?></a> › <b><?= t('req.mine') ?></b></p>
  <div class="s-head"><h1><?= t('req.mine') ?></h1><a class="btn sm" href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= icon('spark') ?> <?= t('req.new') ?></a></div>
  <?php if ($requests): ?>
    <div class="order-list">
      <?php foreach ($requests as $r): ?>
        <article class="card req-card">
          <div class="req-top">
            <h2><?= e($r['request_ref']) ?> · <?= t('req.tab_' . $r['kind']) ?></h2>
            <span class="pill rq-<?= e($r['status']) ?>"><?= t('rq.' . $r['status']) ?></span>
          </div>
          <p class="muted small"><?= e(date('d/m/Y', strtotime($r['created_at']))) ?> ·
            <?php if ($r['kind'] === 'model'): ?><?= e((string) $r['model_text']) ?><?php else: ?><?= t('req.budget') ?> <?= money((int) $r['budget']) ?> · <?= (int) $r['seats_needed'] ?>+ <?= t('veh.seats') ?> · <?= t('usage.' . $r['usage_type']) ?><?php endif; ?>
            · <?= t('origin.' . $r['origin_pref']) ?></p>
          <?php if (in_array($r['status'], ['quoted', 'accepted'], true)): ?>
            <div class="quote">
              <p class="eye"><?= t('req.our_answer') ?></p>
              <h3><?= e($r['quote_model']) ?></h3>
              <dl class="sum">
                <dt><?= t('chk.vehicle_price') ?></dt><dd><?= money((int) $r['quote_price']) ?></dd>
                <dt><?= t('chk.import_fee') ?></dt><dd><?= money((int) $r['quote_fee']) ?></dd>
                <dt><?= t('req.route') ?></dt><dd><?= t('route.' . $r['quote_origin']) ?> · <?= t('veh.days', ['n' => (int) $r['quote_days']]) ?></dd>
              </dl>
              <?php if ($r['quote_note']): ?><p class="q-note"><?= nl2br(e($r['quote_note'])) ?></p><?php endif; ?>
              <?php if ($r['status'] === 'quoted'): ?>
                <div class="row">
                  <a class="btn sm" href="<?= url('views/checkout.php?request=' . (int) $r['id']) ?>"><?= icon('check') ?> <?= t('req.accept') ?></a>
                  <form method="post" action="<?= url('actions/decline_quote_action.php') ?>" data-confirm="<?= t('req.confirm_decline') ?>">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn ghost sm" type="submit"><?= t('req.decline') ?></button>
                  </form>
                </div>
              <?php elseif ($r['order_id']): ?>
                <a class="link-red" href="<?= url('views/account/order_detail.php?id=' . (int) $r['order_id']) ?>"><?= t('ord.see') ?> <?= icon('arrow') ?></a>
              <?php endif; ?>
            </div>
          <?php elseif ($r['status'] === 'new'): ?>
            <p class="hint"><?= t('req.waiting') ?></p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty"><p><?= t('req.none') ?></p><a class="btn" href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= t('req.advice_title') ?></a></div>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

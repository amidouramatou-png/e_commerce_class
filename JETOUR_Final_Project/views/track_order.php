<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/OrderController.php';
require_once __DIR__ . '/layout/icons.php';

$ref = strtoupper(mb_substr(trim((string) ($_GET['ref'] ?? '')), 0, 20));
$last4 = preg_replace('/\D/u', '', (string) ($_GET['phone4'] ?? ''));
$result = null;
$tried = $ref !== '' && $last4 !== '';
if ($tried) {
    // Search limit
    $_SESSION['track_tries'] = array_values(array_filter($_SESSION['track_tries'] ?? [], fn ($t) => $t > time() - 900));
    if (count($_SESSION['track_tries']) >= 20) {
        $_SESSION['error'] = msg('track.too_many');
        $tried = false;
    } else {
        $_SESSION['track_tries'][] = time();
        $result = (new OrderController())->track($ref, $last4);
    }
}
$page_title = msg('track.title');
require __DIR__ . '/layout/header.php';
?>
<section class="s wrap narrow-c">
  <h1><?= t('track.title') ?></h1>
  <p class="sub"><?= t('track.sub') ?></p>
  <form class="track-form" method="get" action="<?= url('views/track_order.php') ?>">
    <div class="field"><label for="ref"><?= t('track.ref') ?></label><input id="ref" name="ref" value="<?= e($ref) ?>" placeholder="JT-2026-001" maxlength="20" required autocomplete="off"></div>
    <div class="field"><label for="phone4"><?= t('track.phone4') ?></label><input id="phone4" name="phone4" value="<?= e($last4) ?>" placeholder="1234" inputmode="numeric" maxlength="4" pattern="\d{4}" required autocomplete="off"></div>
    <button class="btn" type="submit"><?= icon('search') ?> <?= t('track.go') ?></button>
  </form>
  <?php if ($tried && $result === null): ?>
    <p class="notice bad" role="alert"><?= t('track.not_found') ?></p>
  <?php elseif ($result !== null): $o = $result['order']; $events = $result['events']; ?>
    <div class="card track-card">
      <div class="track-head">
        <div><small><?= t('track.ref') ?></small><strong><?= e($o['order_ref']) ?></strong></div>
        <div class="veh"><div><small><?= t('track.vehicle') ?></small><strong><?= e($o['vehicle_name']) ?></strong></div><img src="<?= vehicle_photo($o['cover']) ?>" alt="" width="110" height="57"></div>
        <div><small><?= t('track.status') ?></small><strong><span class="dot"></span><?= status_label($o['status'], $o['origin']) ?></strong></div>
      </div>
      <p class="route"><?= icon($o['origin'] === 'china' ? 'ship' : 'truck') ?> <?= t('route.' . $o['origin']) ?></p>
      <?php require __DIR__ . '/layout/timeline.php'; ?>
    </div>
  <?php endif; ?>
  <?php if (is_client()): ?><p class="hint"><?= t('track.hint') ?> <a href="<?= url('views/account/my_orders.php') ?>"><?= t('ord.title') ?></a></p><?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

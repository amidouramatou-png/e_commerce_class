<?php
// Order journey
require_once dirname(__DIR__, 2) . '/controllers/OrderController.php';
$flow = OrderController::FLOW[$o['origin']] ?? OrderController::FLOW['benin'];
$steps = array_slice($flow, 0, -1);
$dates = [];
foreach ($events as $ev) {
    $dates[$ev['status']] = $ev['created_at'];
}
$pos = array_search($o['status'], $flow, true);
$stepIcons = ['placed' => 'box', 'confirmed' => 'check', 'shipping' => 'ship', 'transit' => 'truck', 'arrived' => 'pin', 'ready' => 'flag'];
?>
<?php if ($o['status'] === 'cancelled'): ?>
  <p class="notice bad"><?= t('st.cancelled') ?><?= isset($dates['cancelled']) ? ' · ' . e(date('d/m/Y', strtotime($dates['cancelled']))) : '' ?></p>
<?php else: ?>
<ol class="steps <?= count($steps) > 5 ? 'six' : '' ?>">
  <?php foreach ($steps as $i => $s): $cls = $pos === false ? '' : ($o['status'] === 'completed' || $i < $pos ? 'done' : ($i === $pos ? 'now' : '')); ?>
    <li class="st <?= $cls ?>">
      <i><?= icon($cls === 'done' ? 'check' : $stepIcons[$s]) ?></i>
      <span><?= status_label($s, $o['origin']) ?></span>
      <small><?= isset($dates[$s]) ? e(date('d/m/Y', strtotime($dates[$s]))) : '—' ?></small>
    </li>
  <?php endforeach; ?>
</ol>
<?php if ($o['status'] === 'completed'): ?><p class="notice good"><?= t('st.completed') ?><?= isset($dates['completed']) ? ' · ' . e(date('d/m/Y', strtotime($dates['completed']))) : '' ?></p><?php endif; ?>
<?php endif; ?>
<?php $notes = array_filter($events, fn ($ev) => $ev['note'] !== null && $ev['note'] !== ''); if ($notes): ?>
  <ul class="ev-notes">
    <?php foreach ($notes as $ev): ?><li><b><?= e(date('d/m/Y', strtotime($ev['created_at']))) ?></b> · <?= status_label($ev['status'], $o['origin']) ?> — <?= e($ev['note']) ?></li><?php endforeach; ?>
  </ul>
<?php endif; ?>

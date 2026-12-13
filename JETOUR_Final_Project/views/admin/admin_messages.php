<?php
require_once dirname(__DIR__, 2) . '/core/core.php';
require_admin();
require_once dirname(__DIR__, 2) . '/controllers/MessageController.php';
require_once dirname(__DIR__) . '/layout/icons.php';

$messages = (new MessageController())->all();
$page_title = msg('adm.messages');
$body_class = 'admin';
$no_footer = true;
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/admin_menu.php';
?>
<div class="phead"><div><h1><?= t('adm.messages') ?></h1><p class="sub"><?= t('adm.messages_sub') ?></p></div></div>
<?php if ($messages): ?>
  <div class="msg-list">
    <?php foreach ($messages as $m): ?>
      <article class="card msg <?= $m['is_read'] ? 'read' : 'unread' ?>">
        <header><b><?= e($m['full_name']) ?></b> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a><?= $m['phone'] ? ' · ' . e($m['phone']) : '' ?><span class="muted small"><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?> · IP <?= e($m['ip_address']) ?></span></header>
        <p><?= nl2br(e($m['body'])) ?></p>
        <div class="row">
          <form method="post" action="<?= url('actions/admin_message_action.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="op" value="<?= $m['is_read'] ? 'unread' : 'read' ?>"><button class="btn ghost sm" type="submit"><?= t($m['is_read'] ? 'con.mark_unread' : 'con.mark_read') ?></button></form>
          <form method="post" action="<?= url('actions/admin_message_action.php') ?>" data-confirm="<?= t('con.confirm_delete') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="op" value="delete"><button class="text-link danger" type="submit"><?= t('veh.delete') ?></button></form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?><div class="card"><p class="muted"><?= t('adm.no_data') ?></p></div><?php endif; ?>
</div></div>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>

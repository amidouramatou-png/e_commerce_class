</main>
<?php if (empty($no_footer)): ?>
<footer class="foot">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <p class="logo"><?= e(brand()) ?></p>
        <p class="muted"><?= e(loc(['tagline_fr' => cfg('tagline_fr'), 'tagline_en' => cfg('tagline_en')], 'tagline')) ?></p>
        <p class="muted small"><?= icon('pin') ?> <?= e(cfg('address') !== '' ? cfg('address') : 'Niamey, Niger') ?>
          <?php if (cfg('phone') !== ''): ?><br><?= e(cfg('phone')) ?><?php endif; ?>
          <?php if (cfg('email') !== ''): ?><br><?= e(cfg('email')) ?><?php endif; ?></p>
      </div>
      <div><h4><?= t('foot.showroom') ?></h4>
        <a href="<?= url('views/all_vehicles.php') ?>"><?= t('nav.vehicles') ?></a>
        <a href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= t('req.advice_title') ?></a>
        <a href="<?= url('views/request_vehicle.php') ?>"><?= t('nav.request') ?></a>
        <a href="<?= url('views/track_order.php') ?>"><?= t('nav.track') ?></a>
      </div>
      <div><h4><?= t('foot.company') ?></h4>
        <a href="<?= url('views/about.php') ?>"><?= t('nav.about') ?></a>
        <a href="<?= url('views/about.php#how') ?>"><?= t('about.how') ?></a>
        <a href="<?= url('views/about.php#money') ?>"><?= t('about.money_title') ?></a>
        <a href="<?= url('views/about.php#terms') ?>"><?= t('terms.title') ?></a>
        <a href="<?= url('views/about.php#privacy') ?>"><?= t('terms.privacy_title') ?></a>
        <a href="<?= url('views/contact.php') ?>"><?= t('nav.contact') ?></a>
      </div>
      <div>
        <h4><?= t('foot.pay') ?></h4>
        <?= pay_logos() ?>
      </div>
    </div>
    <p class="note"><?= e(cfg('note_' . current_lang())) ?></p>
    <p class="copy">© <?= date('Y') ?> <?= e(brand()) ?> · Niamey, Niger · <?= t('foot.rights') ?></p>
  </div>
</footer>
<?php endif; ?>
<?php if (!is_admin() && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'assistant.php'): ?>
<?php if (whatsapp_url() !== '' && !is_admin()): ?>
<a class="wa-float" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= t('wa.chat') ?>" title="<?= t('wa.chat') ?>"><?= icon('chat') ?><span>WhatsApp</span></a>
<?php endif; ?>
<a class="bot-launcher" href="<?= url('views/assistant.php') ?>" aria-label="<?= t('bot.launcher') ?>" title="<?= t('bot.launcher') ?>"><?= icon('spark') ?><span><?= t('bot.title') ?></span></a>
<?php endif; ?>
<script src="<?= asset('js/validate.js') ?>"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>

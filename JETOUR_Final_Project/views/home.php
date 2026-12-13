<?php
require_once dirname(__DIR__) . '/core/core.php';
require_once dirname(__DIR__) . '/controllers/VehicleController.php';
require_once __DIR__ . '/layout/icons.php';

$cars = (new VehicleController())->featured();
$hero = cfg('hero_image') !== '' ? url('images/site/' . cfg('hero_image')) : url('images/site/default_hero.jpg');
$body_class = 'home';
require __DIR__ . '/layout/header.php';
?>
<section class="hero">
  <?php if (cfg('hero_video') !== ''): ?>
    <video class="hero-pic" src="<?= url('images/media/' . cfg('hero_video')) ?>" poster="<?= e($hero) ?>" autoplay muted loop playsinline preload="metadata" aria-hidden="true" data-hero-video></video>
  <?php else: ?>
    <img class="hero-pic" src="<?= e($hero) ?>" alt="" width="1170" height="646">
  <?php endif; ?>
  <div class="wrap in">
    <p class="eye"><?= e(loc(['tagline_fr' => cfg('tagline_fr'), 'tagline_en' => cfg('tagline_en')], 'tagline')) ?></p>
    <h1><?= t('home.h1') ?></h1>
    <p class="lede"><?= t('home.lede') ?></p>
    <div class="cta">
      <a class="btn" href="<?= url('views/all_vehicles.php') ?>"><?= t('home.explore') ?> <?= icon('arrow') ?></a>
      <a class="btn ghost" href="<?= url('views/track_order.php') ?>"><?= icon('box') ?> <?= t('home.track') ?></a>
    </div>
    <ul class="perks">
      <li><?= icon('shield') ?><span><?= t('home.p1') ?></span></li>
      <li><?= icon('truck') ?><span><?= t('home.p2') ?></span></li>
      <li><?= icon('head') ?><span><?= t('home.p3') ?></span></li>
    </ul>
  </div>
</section>

<section class="s wrap">
  <div class="s-head">
    <div><h2><?= t('home.models') ?></h2><p class="sub"><?= t('home.models_sub') ?></p></div>
    <a class="link-red" href="<?= url('views/all_vehicles.php') ?>"><?= t('home.all') ?> <?= icon('arrow') ?></a>
  </div>
  <?php if ($cars): ?>
    <div class="cars"><?php foreach ($cars as $v) { require __DIR__ . '/layout/vehicle_card.php'; } ?></div>
  <?php else: ?>
    <p class="empty"><?= t('veh.none_yet') ?></p>
  <?php endif; ?>
</section>

<section class="band">
  <img class="band-pic" src="<?= url('images/site/default_request.jpg') ?>" alt="" width="1120" height="406" loading="lazy">
  <div class="tx">
    <p class="eye"><?= t('home.special') ?></p>
    <h2><?= t('home.cant') ?></h2>
    <p><?= t('home.cant_sub') ?></p>
    <div class="cta">
      <a class="btn" href="<?= url('views/request_vehicle.php') ?>"><?= t('nav.request') ?> <?= icon('arrow') ?></a>
      <a class="btn ghost" href="<?= url('views/request_vehicle.php?kind=advice') ?>"><?= icon('spark') ?> <?= t('req.advice_title') ?></a>
    </div>
  </div>
</section>

<section class="s wrap">
  <h2><?= t('about.how') ?></h2>
  <ol class="how">
    <li><b>1</b><h3><?= t('how.1') ?></h3><p><?= t('how.1t') ?></p></li>
    <li><b>2</b><h3><?= t('how.2') ?></h3><p><?= t('how.2t', ['pct' => cfg_int('deposit_percent')]) ?></p></li>
    <li><b>3</b><h3><?= t('how.3') ?></h3><p><?= t('how.3t') ?></p></li>
    <li><b>4</b><h3><?= t('how.4') ?></h3><p><?= t('how.4t') ?></p></li>
  </ol>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>

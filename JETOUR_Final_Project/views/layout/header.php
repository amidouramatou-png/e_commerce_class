<?php
require_once __DIR__ . '/icons.php';
$here = basename($_SERVER['SCRIPT_NAME'] ?? '');
$nav = [
    'index.php' => ['index.php', 'nav.home'],
    'all_vehicles.php' => ['views/all_vehicles.php', 'nav.vehicles'],
    'request_vehicle.php' => ['views/request_vehicle.php', 'nav.request'],
    'track_order.php' => ['views/track_order.php', 'nav.track'],
    'about.php' => ['views/about.php', 'nav.about'],
    'contact.php' => ['views/contact.php', 'nav.contact'],
];
$on = $here === 'single_vehicle.php' ? 'all_vehicles.php' : $here;
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($page_title ?? '') !== '' ? $page_title . ' · ' . brand() : brand() . ' · ' . loc(['tagline_fr' => cfg('tagline_fr'), 'tagline_en' => cfg('tagline_en')], 'tagline')) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Crect width=%2732%27 height=%2732%27 rx=%277%27 fill=%27%230b0b0e%27/%3E%3Cpath d=%27M7 21l3-10h12l3 10z%27 fill=%27%23d81f26%27/%3E%3C/svg%3E">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="<?= e($body_class ?? '') ?>">
<a class="skip" href="#main"><?= t('nav.skip') ?></a>
<header class="top">
  <div class="wrap bar">
    <a class="logo" href="<?= url('index.php') ?>"><?= e(brand()) ?></a>
    <span class="loc"><?= icon('pin') ?><?= e(cfg('address') !== '' ? cfg('address') : 'Niamey, Niger') ?></span>
    <nav class="main" id="mainnav" aria-label="<?= t('nav.main') ?>">
      <?php foreach ($nav as $file => [$link, $key]): ?>
        <a href="<?= url($link) ?>" class="<?= $on === $file ? 'on' : '' ?>"><?= t($key) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="tools">
      <a class="ico" href="<?= url('views/all_vehicles.php#q') ?>" aria-label="<?= t('nav.search') ?>"><?= icon('search') ?></a>
      <span class="langs"><?php foreach (LANGUAGES as $langCode => $langName): ?><a href="<?= lang_url($langCode) ?>" class="<?= current_lang() === $langCode ? 'on' : '' ?>" lang="<?= $langCode ?>" aria-label="<?= e($langName) ?>"><?= strtoupper($langCode) ?></a><?php endforeach; ?></span>
      <?php if (is_logged_in()): ?>
        <a class="ico plain" href="<?= url(is_admin() ? 'views/admin/admin_dashboard.php' : 'views/account/my_account.php') ?>" aria-label="<?= t(is_admin() ? 'nav.admin' : 'nav.account') ?>" title="<?= t(is_admin() ? 'nav.admin' : 'nav.account') ?>"><?= icon('user') ?></a>
        <a class="ico plain" href="<?= url('logout.php') ?>" aria-label="<?= t('nav.logout') ?>" title="<?= t('nav.logout') ?>"><?= icon('logout') ?></a>
      <?php else: ?>
        <a class="ico plain" href="<?= url('views/login.php') ?>" aria-label="<?= t('nav.login') ?>" title="<?= t('nav.login') ?>"><?= icon('user') ?></a>
      <?php endif; ?>
      <?php if (is_admin()): ?>
        <a class="btn sm" href="<?= url('views/admin/admin_dashboard.php') ?>"><?= t('nav.admin') ?></a>
      <?php else: ?>
        <a class="btn sm book" href="<?= url('views/all_vehicles.php') ?>"><?= t('nav.book') ?></a>
      <?php endif; ?>
      <button class="ico menu" type="button" data-menu aria-expanded="false" aria-controls="mainnav" aria-label="<?= t('nav.menu') ?>"><?= icon('menu') ?></button>
    </div>
  </div>
</header>
<main id="main">
<?php $flash = show_messages(); if ($flash !== ''): ?><div class="wrap flash"><?= $flash ?></div><?php endif; ?>

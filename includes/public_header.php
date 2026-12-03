<?php
// Customer and partner site header. Set $pageTitle and $active before including.
require_once __DIR__ . '/art.php';
$pageTitle = $pageTitle ?? COMPANY;
$active = $active ?? '';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($pageTitle) ?> · <?= h(COMPANY) ?></title>
<meta name="description" content="Surf lessons and board rentals on Waikiki Beach, Honolulu.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body>
<header class="site-header">
  <div class="wrap">
    <a class="brand" href="<?= url('index.php') ?>">
      <?= art_logo() ?>
      <span><span class="brand-name"><?= h(COMPANY) ?></span><span class="brand-sub">Waikīkī · Hawaiʻi</span></span>
    </a>
    <nav class="site-nav" aria-label="Main">
      <a class="cta" href="<?= url('index.php#join') ?>">Sign in / Join</a>
      <a href="<?= url('open-times.php') ?>" class="<?= $active === 'times' ? 'active' : '' ?>">Open Times</a>
      <a href="<?= url('my-bookings.php') ?>" class="<?= $active === 'bookings' ? 'active' : '' ?>">My Bookings</a>
      <a href="<?= url('my-videos.php') ?>" class="<?= $active === 'videos' ? 'active' : '' ?>">My Lesson Videos</a>
    </nav>
  </div>
</header>
<?php if (user() && ($staffBanner ?? false)): ?>
<div class="note-band" style="background:var(--gold-soft);color:#5a3f0e"><div class="wrap">Signed in as <?= h(user()['FullName']) ?>. You are booking on behalf of a customer. <a href="<?= url(role() === 'Owner' ? 'manager/index.php' : 'staff/index.php') ?>">Back to SurfOps</a></div></div>
<?php endif; ?>
<main id="main">
<?php if (!empty($_SESSION['flash'])): ?><div class="wrap" style="padding-top:1.2rem"><?= flashes() ?></div><?php endif; ?>

<?php
// Staff and manager interface header (Figures 2.5 and 2.6). Set $area ('staff' or 'manager') and $active.
require_once __DIR__ . '/art.php';
$u = user();
$isOwner = $u && $u['StaffRole'] === 'Owner';
$isInstr = $u && $u['StaffRole'] === 'Instructor';
$area = $area ?? 'staff';
$active = $active ?? '';
$staffNav = $isInstr
    ? ['today' => ['staff/index.php', 'My lessons']]
    : ['today' => ['staff/index.php', 'Today'], 'reservations' => ['staff/reservations.php', 'Reservations'],
       'customers' => ['staff/customers.php', 'Customers'], 'rentals' => ['staff/rentals.php', 'Boards & Rentals'],
       'filming' => ['staff/filming.php', 'Filming']];
$managerNav = ['overview' => ['manager/index.php', 'Overview'], 'schedule' => ['manager/schedule.php', 'Schedule'],
    'instructors' => ['manager/instructors.php', 'Instructors'], 'inventory' => ['manager/inventory.php', 'Board Inventory'],
    'reports' => ['manager/reports.php', 'Reports'], 'database' => ['manager/database.php', 'Database']];
$nav = $area === 'manager' ? $managerNav : $staffNav;
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($pageTitle ?? 'SurfOps') ?> · SurfOps</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
</head>
<body>
<header class="app-header">
  <div class="wrap">
    <a class="brand" href="<?= url($area === 'manager' ? 'manager/index.php' : 'staff/index.php') ?>">
      <?= art_logo(40) ?>
      <span><span class="brand-name">SurfOps · <?= $area === 'manager' ? 'Manager' : 'Staff' ?></span><span class="brand-sub">South Shore Surf Co.</span></span>
    </a>
    <nav class="app-nav" aria-label="SurfOps">
      <?php foreach ($nav as $navKey => [$navHref, $navLabel]): ?>
        <a href="<?= url($navHref) ?>" class="<?= $navKey === $active ? 'active' : '' ?>"><?= h($navLabel) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="who">
      <span style="text-align:right"><?= h($u['FullName'] ?? '') ?><br>
        <?php if ($isOwner): ?><a href="<?= url($area === 'manager' ? 'staff/index.php' : 'manager/index.php') ?>"><?= $area === 'manager' ? 'Staff view' : 'Manager view' ?></a> · <?php endif; ?>
        <a href="<?= url('logout.php') ?>">Sign out</a></span>
      <span class="av"><?= h(initials($u['FullName'] ?? '?')) ?></span>
    </div>
  </div>
</header>
<main class="app-main">
  <div class="wrap">
    <?= flashes() ?>

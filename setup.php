<?php
// One-click installer: builds the surfops database from database/surfops.sql.
// Run once after copying the folder into XAMPP's htdocs (and again any time you want fresh demo data).
require __DIR__ . '/config.php';
date_default_timezone_set('Pacific/Honolulu');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
mysqli_report(MYSQLI_REPORT_OFF);

$status = null; $error = null; $installed = false;
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
$canConnect = !$conn->connect_errno;
if ($canConnect) {
    $conn->set_charset('utf8mb4');
    $r = $conn->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . DB_NAME . "'");
    $installed = $r && (int)$r->fetch_row()[0] > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canConnect) {
    $sql = file_get_contents(__DIR__ . '/database/surfops.sql');
    $conn->query("SET time_zone = '" . date('P') . "'");
    if ($conn->multi_query($sql)) {
        do { if ($res = $conn->store_result()) $res->free(); } while ($conn->more_results() && $conn->next_result());
    }
    if ($conn->errno) {
        $error = 'MySQL stopped with: ' . $conn->error;
    } else {
        $status = 'SurfOps is installed with fresh sample data dated around today.';
        $installed = true;
        session_destroy();
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install SurfOps</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Lora:wght@500;600;700&display=swap">
<link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<main class="wrap" style="max-width:720px;padding-block:3rem">
  <p class="eyebrow">Data Dawgs · SurfOps prototype</p>
  <h1>Install the SurfOps database</h1>
  <p class="muted">This creates the <code>surfops</code> database in XAMPP's MySQL: 13 tables, 6 views, indexes, constraints and fictional sample data for South Shore Surf Co.</p>

  <?php if (isset($_GET['missing']) && !$installed): ?><div class="flash flash-info">The site needs its database first. Click Install below.</div><?php endif; ?>
  <?php if ($status): ?><div class="flash flash-ok"><?= htmlspecialchars($status) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="flash flash-bad"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <?php if (!$canConnect): ?>
    <div class="flash flash-bad">Can't reach MySQL at <?= htmlspecialchars(DB_HOST) ?>: <?= htmlspecialchars($conn->connect_error) ?></div>
    <div class="card"><h3>Fix it in two steps</h3>
      <ol><li>Open the XAMPP Control Panel and click <b>Start</b> next to both <b>Apache</b> and <b>MySQL</b>.</li>
        <li>If you gave MySQL's root user a password, enter it in <code>config.php</code> as <code>DB_PASS</code>.</li></ol>
      <a class="btn btn-navy" href="setup.php">Try again</a></div>
  <?php else: ?>
    <div class="card" style="margin-bottom:1.3rem">
      <div class="card-head"><h3><?= $installed ? 'Database is installed' : 'Ready to install' ?></h3><?= $installed ? '<span class="pill pill-ok">Installed</span>' : '<span class="pill pill-warn">Not installed</span>' ?></div>
      <p class="small muted"><?= $installed ? 'Reinstalling drops the surfops database and reloads the sample data, which resets every booking made during testing.' : 'Takes a few seconds.' ?></p>
      <form method="post"><button class="btn btn-red" type="submit"><?= $installed ? 'Reinstall with fresh sample data' : 'Install SurfOps' ?></button></form>
    </div>
    <?php if ($installed): ?>
    <div class="card">
      <h3>Open the site</h3>
      <ul class="list">
        <li><span><b>Customer and partner site</b><br><span class="small muted">Book lessons, open times, bookings, videos</span></span><a class="btn btn-navy btn-sm" href="index.php">Open</a></li>
        <li><span><b>Hotel desk assistant</b><br><span class="small muted">Username <code>assistant</code> · password <code>surfops</code></span></span><a class="btn btn-line btn-sm" href="login.php?as=assistant">Sign in</a></li>
        <li><span><b>Owner / manager</b><br><span class="small muted">Username <code>owner</code> · password <code>surfops</code></span></span><a class="btn btn-line btn-sm" href="login.php?as=owner">Sign in</a></li>
        <li><span><b>Instructor (Kai)</b><br><span class="small muted">Username <code>kai</code> · password <code>surfops</code></span></span><a class="btn btn-line btn-sm" href="login.php?as=kai">Sign in</a></li>
      </ul>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</main>
</body></html>

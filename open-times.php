<?php
// Open Times: lesson availability (Query 1) and boards on the rack right now (Query 3).
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/booking.php';
$pageTitle = 'Open times';
$active = 'times';

$today = date('Y-m-d');
$date = get('date', $today);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $today) $date = $today;
$type = lesson_type(get('type'));
$surfers = max(1, min(LESSON_CAP[$type], (int)get('surfers', 1)));
$slots = slot_availability($date, $type, $surfers);

// Query 3: which boards of a given type and length are available right now
$btype = get('btype');
$blen = (int)get('blen');
$sql = "SELECT BoardType, LengthIn, RentalRate, COUNT(*) AS Available
          FROM vw_board_status
         WHERE CurrentStatus = 'Available'";
$p = [];
if (in_array($btype, ['Soft-top', 'Longboard', 'Funboard', 'Shortboard'], true)) { $sql .= ' AND BoardType = ?'; $p[] = $btype; }
if ($blen) { $sql .= ' AND LengthIn BETWEEN ? AND ?'; $p[] = $blen - 6; $p[] = $blen + 6; }
$sql .= ' GROUP BY BoardType, LengthIn, RentalRate ORDER BY BoardType, LengthIn';
$rack = rows($sql, $p);

include __DIR__ . '/includes/public_header.php';
?>
<section class="page-head">
  <div class="wrap">
    <p class="eyebrow">Open times</p>
    <h1>Find your time in the water</h1>
    <p>Times show only when an instructor and enough boards are free, so anything you can book here is ready for you.</p>
  </div>
</section>
<section class="section" style="padding-top:2rem">
  <div class="wrap">
    <form method="get" class="toolbar">
      <input type="hidden" name="date" value="<?= h($date) ?>">
      <div class="field"><label for="t-type">Lesson</label>
        <select id="t-type" name="type" onchange="this.form.submit()">
          <option value="Group"<?= sel($type, 'Group') ?>>Group · $85 per surfer</option>
          <option value="Private"<?= sel($type, 'Private') ?>>Private · $185 per surfer</option>
          <option value="Keiki"<?= sel($type, 'Keiki') ?>>Keiki kids (5-12) · $65 per child</option>
        </select></div>
      <div class="field"><label for="t-n">Surfers</label>
        <select id="t-n" name="surfers" onchange="this.form.submit()">
          <?php for ($i = 1; $i <= LESSON_CAP[$type]; $i++): ?><option<?= sel($i, $surfers) ?>><?= $i ?></option><?php endfor; ?>
        </select></div>
      <noscript><button class="btn btn-navy btn-sm">Update</button></noscript>
    </form>
    <nav class="daypick" aria-label="Choose a day">
      <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime("+$i day")); ?>
        <a class="<?= $d === $date ? 'on' : '' ?>" href="?date=<?= $d ?>&type=<?= $type ?>&surfers=<?= $surfers ?>">
          <span><?= $i === 0 ? 'Today' : date('D', strtotime($d)) ?></span><b><?= date('j', strtotime($d)) ?></b><span><?= date('M', strtotime($d)) ?></span>
        </a>
      <?php endfor; ?>
    </nav>
    <h2 style="font-size:1.4rem"><?= h(dlong($date)) ?></h2>
    <div class="slots">
      <?php foreach ($slots as $s): $ok = $s['available']; ?>
        <div class="slot<?= $ok ? '' : ' off' ?>">
          <span class="t"><?= h($s['label']) ?></span>
          <span class="muted small"><?= $type ?> lesson · 2 hours</span>
          <?php if ($ok): ?>
            <span><?= pill($s['spots'] <= 2 ? $s['spots'] . ' spot' . ($s['spots'] == 1 ? '' : 's') . ' left' : $s['spots'] . ' spots') ?></span>
            <span class="small muted"><?= count($s['instructors']) ?> instructor<?= count($s['instructors']) == 1 ? '' : 's' ?> available</span>
            <a class="btn btn-red btn-sm" href="<?= url('book.php?date=' . $date . '&time=' . substr($s['time'], 0, 5) . '&type=' . $type . '&surfers=' . $surfers) ?>">Book <?= h($s['label']) ?></a>
          <?php else: ?>
            <span><?= pill($s['reason'] === 'Past' ? 'Started' : $s['reason']) ?></span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-sand" id="rentals">
  <div class="wrap">
    <div class="section-head">
      <p class="eyebrow">Board rentals</p>
      <h2>On the rack right now</h2>
      <p>Walk up to our stand at Kūhiō Beach and we will check out a board to you. Rentals run two hours; longer sessions are 1.5×.</p>
    </div>
    <form method="get" class="toolbar" action="#rentals">
      <input type="hidden" name="date" value="<?= h($date) ?>"><input type="hidden" name="type" value="<?= h($type) ?>"><input type="hidden" name="surfers" value="<?= $surfers ?>">
      <div class="field"><label for="b-type">Board type</label>
        <select id="b-type" name="btype"><option value="">Any type</option>
          <?php foreach (['Soft-top', 'Longboard', 'Funboard', 'Shortboard'] as $bt): ?><option<?= sel($bt, $btype) ?>><?= $bt ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="b-len">Length</label>
        <select id="b-len" name="blen"><option value="">Any length</option>
          <?php foreach ([74 => "6'2\" and under", 90 => "7'6\"", 96 => "8'0\"", 108 => "9'0\"", 114 => "9'6\"", 120 => "10'0\""] as $v => $lbl): ?><option value="<?= $v ?>"<?= sel($v, $blen) ?>><?= h($lbl) ?></option><?php endforeach; ?>
        </select></div>
      <button class="btn btn-navy btn-sm">Find boards</button>
    </form>
    <?php if ($rack): ?>
    <div class="card"><div class="table-wrap">
      <table class="data">
        <thead><tr><th>Board</th><th>Length</th><th class="r">Per rental</th><th class="r">Available now</th></tr></thead>
        <tbody>
        <?php foreach ($rack as $r): ?>
          <tr><td><b><?= h($r['BoardType']) ?></b></td><td><?= h(board_len((int)$r['LengthIn'])) ?></td><td class="r"><?= money($r['RentalRate']) ?></td><td class="r"><?= pill($r['Available'] . ' on the rack') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>
    <?php else: ?>
      <p class="empty">No boards of that type and length are free right now. Try another length, or ask at the stand.</p>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>

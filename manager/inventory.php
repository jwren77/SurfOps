<?php
// Surfboard inventory (Process 4.0): condition, status and purchases from suppliers.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner');
$area = 'manager'; $active = 'inventory'; $pageTitle = 'Board inventory';
$types = ['Soft-top', 'Longboard', 'Funboard', 'Shortboard'];
$conds = ['Good', 'Fair', 'Needs repair', 'Retired'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('add')) {
        $type = in_array(post('type'), $types, true) ? post('type') : null;
        $len = (int)post('ft') * 12 + (int)post('in');
        $rate = (float)post('rate');
        $qty = max(1, min(10, (int)post('qty')));
        if (!$type || $len < 60 || $len > 132 || $rate <= 0) {
            flash('Enter a board type, a length between 5\'0" and 11\'0", and a rental rate.', 'bad');
        } else {
            for ($i = 0; $i < $qty; $i++) {
                q('INSERT INTO Surfboard (BoardType, LengthIn, RentalRate, PurchaseDate, Supplier) VALUES (?,?,?,?,?)',
                  [$type, $len, $rate, post('date') ?: date('Y-m-d'), post('supplier') ?: null]);
            }
            flash("Added $qty " . board_len($len) . ' ' . strtolower($type) . ($qty > 1 ? 's' : '') . ' to inventory.');
        }
    } elseif ($id = (int)post('board')) {
        $c = in_array(post('condition'), $conds, true) ? post('condition') : 'Good';
        q('UPDATE Surfboard SET BoardCondition = ? WHERE BoardID = ?', [$c, $id]);
        flash("Board $id marked " . h($c) . '.');
    }
    redirect(url('manager/inventory.php?' . http_build_query($_GET)));
}

$f = get('show');
$sql = "SELECT v.*, b.PurchaseDate, b.Supplier FROM vw_board_status v JOIN Surfboard b ON b.BoardID = v.BoardID";
if ($f === 'repair') $sql .= " WHERE v.BoardCondition = 'Needs repair'";
elseif ($f === 'out') $sql .= " WHERE v.CurrentStatus = 'On rental'";
$boards = rows($sql . ' ORDER BY v.BoardType, v.LengthIn, v.BoardID');
$summary = rows("SELECT BoardType, COUNT(*) AS n, SUM(CurrentStatus = 'Available') AS a FROM vw_board_status WHERE BoardCondition <> 'Retired' GROUP BY BoardType");
$maxUse = max(1, max(array_map(fn($b) => $b['TimesRented'] + $b['TimesUsedInLessons'], $boards) ?: [1]));
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Process 4.0 · Surfboard inventory</p><h1>Board inventory</h1></div>
  <div class="actions"><a class="btn btn-sm <?= $f === '' ? 'btn-navy' : 'btn-line' ?>" href="?">All boards</a><a class="btn btn-sm <?= $f === 'repair' ? 'btn-navy' : 'btn-line' ?>" href="?show=repair">Needs repair</a><a class="btn btn-sm <?= $f === 'out' ? 'btn-navy' : 'btn-line' ?>" href="?show=out">On rental</a></div>
</div>
<div class="kpis"><?php foreach ($summary as $s): ?><div class="kpi"><div class="l"><?= h($s['BoardType']) ?>s</div><div class="n"><?= (int)$s['a'] ?> <span style="font-size:1rem;color:var(--muted)">/ <?= (int)$s['n'] ?></span></div><div class="s">available now</div></div><?php endforeach; ?></div>
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3><?= count($boards) ?> boards</h3><span class="meta">Status is calculated from rentals and condition, never typed in</span></div>
    <div class="table-wrap"><table class="data">
      <thead><tr><th>Board</th><th>Type</th><th>Status</th><th>Uses</th><th>Purchased</th><th>Condition</th></tr></thead>
      <tbody><?php foreach ($boards as $b): $uses = $b['TimesRented'] + $b['TimesUsedInLessons']; ?>
        <tr><td><b><?= (int)$b['BoardID'] ?></b></td><td><?= h(board_len((int)$b['LengthIn'])) ?> <?= h(strtolower($b['BoardType'])) ?><br><span class="small muted"><?= money($b['RentalRate']) ?> rental</span></td>
          <td><?= pill($b['CurrentStatus']) ?></td>
          <td><div style="display:flex;align-items:center;gap:.4rem"><span class="bar"><i style="width:<?= round($uses / $maxUse * 100) ?>%"></i></span><span class="num small"><?= $uses ?></span></div></td>
          <td class="small"><?= $b['PurchaseDate'] ? h(date('M Y', strtotime($b['PurchaseDate']))) : '—' ?><br><span class="muted"><?= h($b['Supplier']) ?></span></td>
          <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="board" value="<?= (int)$b['BoardID'] ?>">
            <select name="condition" onchange="this.form.submit()" aria-label="Condition of board <?= (int)$b['BoardID'] ?>"><?php foreach ($conds as $c): ?><option<?= sel($c, $b['BoardCondition']) ?>><?= $c ?></option><?php endforeach; ?></select>
            <noscript><button class="btn btn-line btn-xs">Save</button></noscript></form></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>
  <form class="card" method="post">
    <?= csrf_field() ?>
    <h3>Record a board purchase</h3>
    <p class="small muted">Replaces the informal purchase tracking (problem P4).</p>
    <div class="field"><label for="t">Type</label><select id="t" name="type"><?php foreach ($types as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
    <div class="row"><div class="field"><label for="ft">Length (ft)</label><input id="ft" name="ft" type="number" min="5" max="11" value="9"></div><div class="field"><label for="in">in</label><input id="in" name="in" type="number" min="0" max="11" value="0"></div></div>
    <div class="row"><div class="field"><label for="r">Rental rate ($)</label><input id="r" name="rate" type="number" min="1" step="1" value="25"></div><div class="field"><label for="q">Quantity</label><input id="q" name="qty" type="number" min="1" max="10" value="1"></div></div>
    <div class="field"><label for="s">Supplier</label><input id="s" name="supplier" placeholder="Island Soft Boards"></div>
    <div class="field"><label for="d">Purchase date</label><input id="d" name="date" type="date" value="<?= date('Y-m-d') ?>"></div>
    <button class="btn btn-navy btn-block" name="add" value="1">Add to inventory</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

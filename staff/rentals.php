<?php
// Boards & Rentals (Process 5.0): check boards out and back in, with Query 3 (available boards) and Query 4 (overdue).
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant');
$area = 'staff'; $active = 'rentals'; $pageTitle = 'Boards & rentals';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if ($rid = (int)post('return')) {
        q('UPDATE Rental SET ActualReturn = NOW() WHERE RentalID = ? AND ActualReturn IS NULL', [$rid]);
        $r = row('SELECT BoardID FROM Rental WHERE RentalID = ?', [$rid]);
        flash('Board ' . (int)$r['BoardID'] . ' is back on the rack and available again.');
        redirect(url('staff/rentals.php'));
    }
    // Check out
    $find = trim(post('customer'));
    $bid = (int)post('board');
    $hours = in_array((int)post('hours'), [2, 3, 4], true) ? (int)post('hours') : 2;
    $c = null;
    if ($find !== '') {
        $digits = preg_replace('/\D/', '', $find);
        $c = row("SELECT CustomerID, CustomerName, Email FROM Customer WHERE Email = ? OR (? <> '' AND REPLACE(Phone,'-','') LIKE ?) LIMIT 1",
                 [strtolower($find), $digits, '%' . $digits]);
    }
    if (!$c && post('new_name') !== '' && filter_var(post('new_email'), FILTER_VALIDATE_EMAIL)) {
        q("INSERT INTO Customer (CustomerName, Email, Phone, Residency, ReferralSource) VALUES (?,?,?,?, 'Walk-in')",
          [post('new_name'), strtolower(post('new_email')), post('new_phone') ?: null, post('new_res') === 'Resident' ? 'Resident' : 'Visitor']);
        $c = ['CustomerID' => db()->lastInsertId(), 'CustomerName' => post('new_name'), 'Email' => strtolower(post('new_email'))];
    }
    $board = row("SELECT * FROM vw_board_status WHERE BoardID = ? AND CurrentStatus = 'Available'", [$bid]);
    if (!$c) {
        flash('Find the customer by email or phone, or fill in the walk-in name and email.', 'bad');
    } elseif (!$board) {
        flash('That board is not available. Pick another from the list.', 'bad');
    } else {
        $price = $board['RentalRate'] * ($hours <= 2 ? 1 : 1.5);
        q('INSERT INTO Rental (CustomerID, BoardID, StartDateTime, ExpectedReturn, RentalPrice) VALUES (?,?,NOW(), NOW() + INTERVAL ? HOUR, ?)',
          [$c['CustomerID'], $bid, $hours, $price]);
        flash('Board ' . $bid . ' checked out to ' . h($c['CustomerName']) . ' until ' . date('g:i A', strtotime("+$hours hours")) .
              ' (' . money($price) . '). Rental confirmation sent to ' . h($c['Email']) . '.');
    }
    redirect(url('staff/rentals.php'));
}

$pre = (int)get('customer');
$preEmail = $pre ? (string)val('SELECT Email FROM Customer WHERE CustomerID = ?', [$pre]) : '';
$out = rows("SELECT r.RentalID, r.BoardID, b.BoardType, b.LengthIn, c.CustomerName, c.Phone, r.StartDateTime, r.ExpectedReturn,
                    TIMESTAMPDIFF(MINUTE, r.ExpectedReturn, NOW()) AS Late
               FROM Rental r JOIN Surfboard b ON b.BoardID = r.BoardID JOIN Customer c ON c.CustomerID = r.CustomerID
              WHERE r.ActualReturn IS NULL ORDER BY r.ExpectedReturn");
$overdue = rows('SELECT * FROM vw_overdue_rentals ORDER BY MinutesOverdue DESC');
$btype = get('btype'); $blen = (int)get('blen');
$sql = "SELECT * FROM vw_board_status WHERE CurrentStatus = 'Available'"; $p = [];
if (in_array($btype, ['Soft-top', 'Longboard', 'Funboard', 'Shortboard'], true)) { $sql .= ' AND BoardType = ?'; $p[] = $btype; }
if ($blen) { $sql .= ' AND LengthIn BETWEEN ? AND ?'; $p[] = $blen - 6; $p[] = $blen + 6; }
$avail = rows($sql . ' ORDER BY BoardType, LengthIn, BoardID', $p);
$returned = rows("SELECT r.BoardID, c.CustomerName, r.ActualReturn, r.ExpectedReturn, r.RentalPrice FROM Rental r JOIN Customer c ON c.CustomerID = r.CustomerID
                   WHERE DATE(r.ActualReturn) = CURDATE() ORDER BY r.ActualReturn DESC LIMIT 8");
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Process 4.0 and 5.0 · Boards and rentals</p><h1>Boards &amp; rentals</h1></div>
</div>
<?php if ($overdue): ?>
  <div class="flash flash-bad"><b>Query 4 · Overdue:</b> <?php foreach ($overdue as $o): ?>Board <?= (int)$o['BoardID'] ?> with <?= h($o['CustomerName']) ?> (<?= h($o['Phone']) ?>) is <?= (int)$o['MinutesOverdue'] ?> min late. <?php endforeach; ?></div>
<?php endif; ?>
<div class="grid-2">
  <div class="stack">
    <div class="card">
      <div class="card-head"><h3>Out on rental</h3><span class="meta"><?= count($out) ?> boards</span></div>
      <?php if (!$out): ?><p class="empty small">Nothing out right now.</p><?php else: ?>
      <div class="table-wrap"><table class="data">
        <thead><tr><th>Board</th><th>Customer</th><th>Out since</th><th>Due back</th><th></th></tr></thead>
        <tbody><?php foreach ($out as $r): ?>
          <tr class="<?= $r['Late'] > 0 ? 'hl' : '' ?>"><td><b>Board <?= str_pad((string)$r['BoardID'], 2, '0', STR_PAD_LEFT) ?></b><br><span class="small muted"><?= h(board_len((int)$r['LengthIn'])) ?> <?= h(strtolower($r['BoardType'])) ?></span></td>
            <td><?= h($r['CustomerName']) ?><br><span class="small muted"><?= h($r['Phone']) ?></span></td>
            <td class="small"><?= h(date('g:i A', strtotime($r['StartDateTime']))) ?></td>
            <td><?= $r['Late'] > 0 ? pill('Overdue ' . $r['Late'] . ' min') : h(date('g:i A', strtotime($r['ExpectedReturn']))) ?></td>
            <td><form method="post" class="inline-form"><?= csrf_field() ?><button class="btn btn-navy btn-xs" name="return" value="<?= (int)$r['RentalID'] ?>">Return</button></form></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </div>
    <div class="card">
      <div class="card-head"><h3>Available boards</h3><span class="meta">Query 3 · <?= count($avail) ?> on the rack</span></div>
      <form class="toolbar" method="get">
        <div class="field"><label for="bt">Type</label><select id="bt" name="btype"><option value="">Any</option><?php foreach (['Soft-top', 'Longboard', 'Funboard', 'Shortboard'] as $t): ?><option<?= sel($t, $btype) ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="bl">Length</label><select id="bl" name="blen"><option value="">Any</option><?php foreach ([74 => "6'2\"", 90 => "7'6\"", 96 => "8'0\"", 108 => "9'0\"", 114 => "9'6\"", 120 => "10'0\""] as $v => $l): ?><option value="<?= $v ?>"<?= sel($v, $blen) ?>><?= h($l) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-line btn-sm">Find</button>
      </form>
      <div class="table-wrap"><table class="data">
        <thead><tr><th>Board</th><th>Type</th><th>Length</th><th>Condition</th><th class="r">Rate</th></tr></thead>
        <tbody><?php foreach ($avail as $b): ?><tr><td><b><?= (int)$b['BoardID'] ?></b></td><td><?= h($b['BoardType']) ?></td><td><?= h(board_len((int)$b['LengthIn'])) ?></td><td><?= pill($b['BoardCondition']) ?></td><td class="r num"><?= money($b['RentalRate']) ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </div>
  </div>
  <div class="stack">
    <form class="card" method="post">
      <?= csrf_field() ?>
      <h3>Board check-out</h3>
      <div class="field"><label for="cu">Customer email or phone</label><input id="cu" name="customer" value="<?= h($preEmail) ?>" placeholder="mia.rivera@example.com"></div>
      <details style="margin:-.2rem 0 1rem"><summary>New walk-in customer</summary>
        <div style="margin-top:.7rem">
          <div class="field"><label for="nn">Name</label><input id="nn" name="new_name"></div>
          <div class="row"><div class="field"><label for="ne">Email</label><input id="ne" name="new_email" type="email"></div><div class="field"><label for="np">Phone</label><input id="np" name="new_phone" type="tel"></div></div>
          <div class="toggle"><input type="radio" name="new_res" id="rv" value="Visitor" checked><label for="rv">Visitor</label><input type="radio" name="new_res" id="rr" value="Resident"><label for="rr">Resident</label></div>
        </div>
      </details>
      <div class="field"><label for="bd">Board</label><select id="bd" name="board" required>
        <?php foreach (rows("SELECT * FROM vw_board_status WHERE CurrentStatus = 'Available' ORDER BY BoardType, LengthIn") as $b): ?>
          <option value="<?= (int)$b['BoardID'] ?>">Board <?= (int)$b['BoardID'] ?> · <?= h(board_len((int)$b['LengthIn'])) ?> <?= h(strtolower($b['BoardType'])) ?> · <?= money($b['RentalRate']) ?></option>
        <?php endforeach; ?></select></div>
      <div class="field"><label for="hr">Rental length</label><select id="hr" name="hours"><option value="2">2 hours · standard rate</option><option value="3">3 hours · 1.5× rate</option><option value="4">4 hours · 1.5× rate</option></select></div>
      <button class="btn btn-red btn-block">Check out board</button>
      <p class="hint">Expected return is set automatically. The customer gets a rental confirmation by email.</p>
    </form>
    <div class="card"><div class="card-head"><h3>Returned today</h3></div>
      <?php if (!$returned): ?><p class="empty small">No returns yet today.</p><?php else: ?>
      <ul class="list"><?php foreach ($returned as $r): ?><li><span>Board <?= (int)$r['BoardID'] ?> · <?= h($r['CustomerName']) ?></span><span class="r small"><?= h(date('g:i A', strtotime($r['ActualReturn']))) ?> <?= $r['ActualReturn'] > $r['ExpectedReturn'] ? pill('Late') : '' ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

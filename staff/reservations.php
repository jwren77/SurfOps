<?php
// Reservations list (Process 2.0): upcoming bookings, search, and cancellations.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant');
$area = 'staff'; $active = 'reservations'; $pageTitle = 'Reservations';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('cancel')) {
    check_csrf();
    $rid = (int)post('cancel');
    $r = row('SELECT ReservationID, LessonID, FareHarborRef FROM Reservation WHERE ReservationID = ?', [$rid]);
    if ($r) {
        db()->beginTransaction();
        q("UPDATE Reservation SET ReservationStatus = 'Cancelled' WHERE ReservationID = ?", [$rid]);
        q('DELETE FROM Lesson_Participant WHERE ReservationID = ?', [$rid]);   // frees the spots and boards
        // A lesson with nobody left on it is cancelled, which also frees the instructor
        q("UPDATE Lesson l SET l.LessonStatus = 'Cancelled'
            WHERE l.LessonID = ? AND NOT EXISTS (SELECT * FROM Reservation r WHERE r.LessonID = l.LessonID AND r.ReservationStatus <> 'Cancelled')", [$r['LessonID']]);
        q("UPDATE Lesson_Assignment la SET la.AssignmentStatus = 'Declined'
            WHERE la.LessonID = ? AND EXISTS (SELECT * FROM Lesson l WHERE l.LessonID = la.LessonID AND l.LessonStatus = 'Cancelled')", [$r['LessonID']]);
        db()->commit();
        flash('Cancelled reservation ' . h($r['FareHarborRef']) . '. Remember to refund it in FareHarbor.');
    }
    redirect(url('staff/reservations.php?' . http_build_query($_GET)));
}

$from = get('from', date('Y-m-d'));
$to = get('to', date('Y-m-d', strtotime('+13 days')));
$qtext = get('q');
$status = get('status');
$sql = "SELECT r.ReservationID, r.FareHarborRef, r.BookingMethod, r.ReservationStatus, r.NumSurfers, r.TotalPrice, r.BookedAt,
               c.CustomerName, c.Phone, c.CustomerID, h.HotelName, l.LessonDate, l.StartTime, l.LessonType, s.Instructor, s.AssignmentStatus
          FROM Reservation r JOIN Customer c ON c.CustomerID = r.CustomerID JOIN Lesson l ON l.LessonID = r.LessonID
          LEFT JOIN Hotel h ON h.HotelID = c.HotelID LEFT JOIN vw_daily_schedule s ON s.LessonID = l.LessonID
         WHERE l.LessonDate BETWEEN ? AND ?";
$p = [$from, $to];
if ($qtext !== '') { $sql .= ' AND (c.CustomerName LIKE ? OR r.FareHarborRef LIKE ? OR c.Phone LIKE ?)'; array_push($p, "%$qtext%", "%$qtext%", "%$qtext%"); }
if (in_array($status, ['Confirmed', 'Checked in', 'Completed', 'Cancelled'], true)) { $sql .= ' AND r.ReservationStatus = ?'; $p[] = $status; }
$sql .= ' ORDER BY l.LessonDate, l.StartTime, r.ReservationID LIMIT 300';
$list = rows($sql, $p);
$total = array_sum(array_map(fn($r) => $r['ReservationStatus'] === 'Cancelled' ? 0 : $r['TotalPrice'], $list));
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Process 2.0 · Manage reservations</p><h1>Reservations</h1></div>
  <div class="actions"><a class="btn btn-red btn-sm" href="<?= url('book.php') ?>">+ New Reservation</a></div>
</div>
<form class="toolbar card" method="get" style="padding:1rem 1.2rem">
  <div class="field"><label for="from">From</label><input id="from" type="date" name="from" value="<?= h($from) ?>"></div>
  <div class="field"><label for="to">To</label><input id="to" type="date" name="to" value="<?= h($to) ?>"></div>
  <div class="field" style="flex:1;min-width:180px"><label for="q">Customer, phone or FareHarbor ref</label><input id="q" type="search" name="q" value="<?= h($qtext) ?>"></div>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">Any</option><?php foreach (['Confirmed', 'Checked in', 'Completed', 'Cancelled'] as $s): ?><option<?= sel($s, $status) ?>><?= $s ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-navy btn-sm">Filter</button>
</form>
<div class="card">
  <div class="card-head"><h3><?= count($list) ?> reservations</h3><span class="meta">Booked value <?= money($total) ?></span></div>
  <?php if (!$list): ?><p class="empty">No reservations match these filters.</p><?php else: ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Lesson</th><th>Customer</th><th>Surfers</th><th>Instructor</th><th>Booked via</th><th class="r">Total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $r): ?>
      <tr><td><b><?= h(dshort($r['LessonDate'])) ?></b> · <?= h(t12($r['StartTime'])) ?><br><span class="small muted"><?= h($r['LessonType']) ?> · <?= h($r['FareHarborRef']) ?></span></td>
        <td><a href="<?= url('staff/customer.php?id=' . $r['CustomerID']) ?>"><?= h($r['CustomerName']) ?></a><br><span class="small muted"><?= h($r['HotelName'] ?? $r['Phone']) ?></span></td>
        <td class="num"><?= (int)$r['NumSurfers'] ?></td>
        <td><?= $r['AssignmentStatus'] === 'Confirmed' ? h(strtok((string)$r['Instructor'], ' ')) : pill('Awaiting instructor') ?></td>
        <td class="small"><?= h($r['BookingMethod']) ?></td>
        <td class="r num"><?= money($r['TotalPrice']) ?></td>
        <td><?= pill($r['ReservationStatus']) ?></td>
        <td><?php if (in_array($r['ReservationStatus'], ['Confirmed'], true) && $r['LessonDate'] >= date('Y-m-d')): ?>
          <form method="post" class="inline-form"><?= csrf_field() ?><button class="btn btn-line btn-xs" name="cancel" value="<?= (int)$r['ReservationID'] ?>" data-confirm="Click again to cancel">Cancel</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

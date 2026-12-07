<?php
// One customer's record: details, lessons, rentals and surfer profiles (Process 1.0).
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant');
$area = 'staff'; $active = 'customers';
$id = (int)get('id');
$c = row('SELECT c.*, h.HotelName FROM Customer c LEFT JOIN Hotel h ON h.HotelID = c.HotelID WHERE c.CustomerID = ?', [$id]);
if (!$c) { flash('Customer not found.', 'bad'); redirect(url('staff/customers.php')); }
$hotels = rows('SELECT HotelID, HotelName FROM Hotel ORDER BY HotelName');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(post('email'));
    if (post('name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Name and a valid email are required.', 'bad');
    } elseif (val('SELECT COUNT(*) FROM Customer WHERE Email = ? AND CustomerID <> ?', [$email, $id])) {
        flash('Another customer already uses that email.', 'bad');
    } else {
        $src = in_array(post('source'), ['Hotel', 'Online', 'Walk-in', 'Friend', 'Chat'], true) ? post('source') : $c['ReferralSource'];
        q('UPDATE Customer SET CustomerName = ?, Email = ?, Phone = ?, Residency = ?, ReferralSource = ?, HotelID = ? WHERE CustomerID = ?',
          [post('name'), $email, post('phone') ?: null, post('residency') === 'Resident' ? 'Resident' : 'Visitor', $src,
           $src === 'Hotel' ? ((int)post('hotel') ?: null) : null, $id]);
        flash('Customer record updated.');
    }
    redirect(url('staff/customer.php?id=' . $id));
}

$act = row('SELECT * FROM vw_customer_activity WHERE CustomerID = ?', [$id]);
$lessons = rows("SELECT r.FareHarborRef, r.NumSurfers, r.TotalPrice, r.ReservationStatus, l.LessonDate, l.StartTime, l.LessonType, s.Instructor
                   FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID LEFT JOIN vw_daily_schedule s ON s.LessonID = l.LessonID
                  WHERE r.CustomerID = ? ORDER BY l.LessonDate DESC, l.StartTime DESC", [$id]);
$rentals = rows('SELECT r.*, b.BoardType, b.LengthIn FROM Rental r JOIN Surfboard b ON b.BoardID = r.BoardID WHERE r.CustomerID = ? ORDER BY r.StartDateTime DESC', [$id]);
$surfers = rows('SELECT * FROM Participant WHERE CustomerID = ?', [$id]);
$loyal = loyalty_status($id);
$inquiries = rows('SELECT * FROM Inquiry WHERE CustomerID = ? ORDER BY CreatedAt DESC', [$id]);
$pageTitle = $c['CustomerName'];
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Customer record · since <?= h(date('M j, Y', strtotime($c['CreatedAt']))) ?></p><h1><?= h($c['CustomerName']) ?></h1></div>
  <div class="actions"><a class="btn btn-red btn-sm" href="<?= url('book.php?email=' . urlencode($c['Email'])) ?>">+ Book a lesson</a><a class="btn btn-line btn-sm" href="<?= url('staff/rentals.php?customer=' . $id) ?>">Rent a board</a></div>
</div>
<div class="kpis five">
  <div class="kpi"><div class="l">Lessons</div><div class="n"><?= (int)$act['Lessons'] ?></div><div class="s"><?= (int)$act['Lessons'] + (int)$act['Rentals'] > 1 ? 'Repeat customer' : ((int)$act['Lessons'] + (int)$act['Rentals'] ? 'First visit' : 'Lead, not booked yet') ?></div></div>
  <div class="kpi"><div class="l">Punch card</div><div style="margin:.55rem 0 .35rem"><?= punch_card($loyal, true) ?></div><div class="s"><?= $loyal['next_free'] ? 'Next booking: 1 surfer free' : $loyal['left'] . ' to a free lesson' ?><?= $loyal['saved'] > 0 ? ' · saved ' . money($loyal['saved']) : '' ?></div></div>
  <div class="kpi"><div class="l">Rentals</div><div class="n"><?= (int)$act['Rentals'] ?></div><div class="s">Board check-outs</div></div>
  <div class="kpi"><div class="l">Total spent</div><div class="n"><?= money($act['TotalSpent']) ?></div><div class="s">Lessons and rentals</div></div>
  <div class="kpi"><div class="l">Last visit</div><div class="n" style="font-size:1.5rem"><?= $act['LastVisit'] > '1000-01-01' ? h(date('M j', strtotime($act['LastVisit']))) : '—' ?></div><div class="s"><?= h($c['Residency']) ?> · <?= h($c['HotelName'] ?? $c['ReferralSource']) ?></div></div>
</div>
<div class="grid-2">
  <div class="stack">
    <div class="card"><div class="card-head"><h3>Lessons</h3></div>
      <?php if (!$lessons): ?><p class="empty small">No lessons yet.</p><?php else: ?>
      <div class="table-wrap"><table class="data"><thead><tr><th>Date</th><th>Lesson</th><th>Instructor</th><th class="r">Total</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($lessons as $l): ?><tr><td><?= h(dshort($l['LessonDate'])) ?> · <?= h(t12($l['StartTime'])) ?></td><td><?= h($l['LessonType']) ?> × <?= (int)$l['NumSurfers'] ?></td><td><?= h(strtok((string)$l['Instructor'], ' ')) ?></td><td class="r num"><?= money($l['TotalPrice']) ?></td><td><?= pill($l['ReservationStatus']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div><?php endif; ?></div>
    <?php if ($inquiries): ?>
    <div class="card"><div class="card-head"><h3>Chat messages</h3><a class="meta" href="<?= url('staff/inquiries.php') ?>">All inquiries</a></div>
      <ul class="list"><?php foreach ($inquiries as $iq): ?><li><span><?= h($iq['Message']) ?><br><span class="small muted"><?= h(date('M j, g:i A', strtotime($iq['CreatedAt']))) ?> · <?= h($iq['Topic']) ?></span></span><span class="r"><?= pill($iq['InquiryStatus']) ?></span></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <div class="card"><div class="card-head"><h3>Rentals</h3></div>
      <?php if (!$rentals): ?><p class="empty small">No rentals yet.</p><?php else: ?>
      <ul class="list"><?php foreach ($rentals as $r): ?><li><span>Board <?= (int)$r['BoardID'] ?> · <?= h(board_len((int)$r['LengthIn'])) ?> <?= h(strtolower($r['BoardType'])) ?> · <?= h(date('M j, g:i A', strtotime($r['StartDateTime']))) ?></span><span class="r"><?= $r['ActualReturn'] ? pill('Returned') : pill('On rental') ?> <?= money($r['RentalPrice']) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
    <div class="card"><div class="card-head"><h3>Surfer profiles</h3><span class="meta">Used for board sizing</span></div>
      <?php if (!$surfers): ?><p class="empty small">Added automatically when they book.</p><?php else: ?>
      <ul class="list"><?php foreach ($surfers as $p): $sg = suggest_board((int)$p['HeightIn'], (int)$p['WeightLb'], (int)$p['TimesSurfed']); ?><li><span><b><?= h($p['ParticipantName']) ?></b> · <?= h(feet((int)$p['HeightIn'])) ?>, <?= (int)$p['WeightLb'] ?> lb, surfed <?= (int)$p['TimesSurfed'] ?>×</span><span class="r small muted"><?= h($sg['label']) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
  </div>
  <form class="card" method="post">
    <?= csrf_field() ?>
    <h3>Customer details</h3>
    <div class="field"><label for="n">Name</label><input id="n" name="name" value="<?= h($c['CustomerName']) ?>" required></div>
    <div class="field"><label for="e">Email</label><input id="e" name="email" type="email" value="<?= h($c['Email']) ?>" required></div>
    <div class="field"><label for="ph">Phone</label><input id="ph" name="phone" type="tel" value="<?= h($c['Phone']) ?>"></div>
    <div class="field"><div class="toggle"><input type="radio" name="residency" id="nv" value="Visitor"<?= chk('Visitor', $c['Residency']) ?>><label for="nv">Visitor</label><input type="radio" name="residency" id="nr" value="Resident"<?= chk('Resident', $c['Residency']) ?>><label for="nr">Resident</label></div></div>
    <div class="row">
      <div class="field"><label for="src">Referral source</label><select id="src" name="source"><?php foreach (['Hotel', 'Online', 'Walk-in', 'Friend', 'Chat'] as $s): ?><option<?= sel($s, $c['ReferralSource']) ?>><?= $s ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="ht">Hotel</label><select id="ht" name="hotel"><option value="">None</option><?php foreach ($hotels as $ht): ?><option value="<?= (int)$ht['HotelID'] ?>"<?= sel($ht['HotelID'], $c['HotelID']) ?>><?= h($ht['HotelName']) ?></option><?php endforeach; ?></select></div>
    </div>
    <button class="btn btn-navy btn-block">Save changes</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

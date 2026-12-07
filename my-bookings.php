<?php
// My Bookings: a customer finds their reservations by email, phone or FareHarbor reference.
// Uses the same lookup as Query 5, and lets the customer update surfer sizing before the lesson.
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'My bookings';
$active = 'bookings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $cid = (int)post('cid');
    $email = post('email');
    // Only update surfers that belong to this customer
    if (val('SELECT COUNT(*) FROM Customer WHERE CustomerID = ? AND Email = ?', [$cid, $email])) {
        foreach ((array)post('pid', []) as $i => $pid) {
            $h = (int)($_POST['ft'][$i] ?? 0) * 12 + (int)($_POST['in'][$i] ?? 0);
            $w = (int)($_POST['w'][$i] ?? 0);
            if ($h >= 36 && $h <= 90 && $w >= 30 && $w <= 400) {
                q('UPDATE Participant SET HeightIn = ?, WeightLb = ? WHERE ParticipantID = ? AND CustomerID = ?', [$h, $w, (int)$pid, $cid]);
            }
        }
        flash('Surfer details saved. Your instructor will size boards from these.');
    }
    redirect(url('my-bookings.php?find=' . urlencode($email)));
}

$find = get('find');
$customer = null; $upcoming = []; $past = []; $surfers = [];
if ($find !== '') {
    // Only treat the search as a phone number when it looks like one (so an email with digits never matches a phone)
    $digits = str_contains($find, '@') ? '' : preg_replace('/\D/', '', $find);
    if (strlen($digits) < 7) $digits = '';
    $customer = row("SELECT c.*, h.HotelName FROM Customer c LEFT JOIN Hotel h ON h.HotelID = c.HotelID
                      WHERE c.Email = ? OR (? <> '' AND REPLACE(REPLACE(c.Phone,'-',''),' ','') LIKE ?)
                         OR c.CustomerID = (SELECT CustomerID FROM Reservation WHERE FareHarborRef = ?)
                      ORDER BY c.Email = ? DESC LIMIT 1", [strtolower($find), $digits, $digits !== '' ? '%' . $digits : '', strtoupper($find), strtolower($find)]);
    if ($customer) {
        $all = rows("SELECT r.FareHarborRef, r.NumSurfers, r.TotalPrice, r.ReservationStatus, r.FilmingRequested,
                            l.LessonDate, l.StartTime, l.LessonType, s.Instructor, s.AssignmentStatus
                       FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
                       LEFT JOIN vw_daily_schedule s ON s.LessonID = l.LessonID
                      WHERE r.CustomerID = ? ORDER BY l.LessonDate DESC, l.StartTime DESC", [$customer['CustomerID']]);
        foreach ($all as $r) ($r['LessonDate'] >= date('Y-m-d') ? $upcoming[] = $r : $past[] = $r);
        $upcoming = array_reverse($upcoming);
        $surfers = rows('SELECT * FROM Participant WHERE CustomerID = ? ORDER BY ParticipantID', [$customer['CustomerID']]);
        $loyal = loyalty_status((int)$customer['CustomerID']);
    }
}
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-head">
  <div class="wrap">
    <p class="eyebrow">My bookings</p>
    <h1><?= $customer ? 'Aloha, ' . h(strtok($customer['CustomerName'], ' ')) . '.' : 'Find your booking' ?></h1>
    <p><?= $customer ? 'Here is everything on the schedule for you.' : 'Enter the email or mobile number you booked with, or your FareHarbor reference.' ?></p>
  </div>
</section>
<section class="section" style="padding-top:2rem">
  <div class="wrap">
    <form method="get" class="lookup" style="margin-bottom:2rem">
      <label for="find">Email, mobile number or FareHarbor ref</label>
      <div class="lookup-row"><input id="find" name="find" type="search" value="<?= h($find) ?>" placeholder="mia.rivera@example.com"><button class="btn btn-navy">Find my bookings</button></div>
    </form>

    <?php if ($find !== '' && !$customer): ?>
      <p class="empty">We could not find a booking for “<?= h($find) ?>”. Check the spelling, or <a href="<?= url('book.php') ?>">book a lesson</a>.</p>
    <?php elseif ($customer): ?>
      <div class="grid-2">
        <div class="stack">
          <div class="card">
            <div class="card-head"><h3>Upcoming lessons</h3><a class="btn btn-red btn-sm" href="<?= url('book.php?email=' . urlencode($customer['Email'])) ?>">Book another</a></div>
            <?php if (!$upcoming): ?><p class="empty">No upcoming lessons yet.</p><?php else: ?>
            <div class="table-wrap"><table class="data">
              <thead><tr><th>When</th><th>Lesson</th><th>Instructor</th><th>Status</th><th>Ref</th></tr></thead>
              <tbody><?php foreach ($upcoming as $r): ?>
                <tr><td><b><?= h(dshort($r['LessonDate'])) ?></b><br><span class="muted small"><?= h(t12($r['StartTime'])) ?></span></td>
                  <td><?= h($r['LessonType']) ?> · <?= (int)$r['NumSurfers'] ?> surfer<?= $r['NumSurfers'] > 1 ? 's' : '' ?></td>
                  <td><?= $r['AssignmentStatus'] === 'Confirmed' ? h(strtok($r['Instructor'], ' ')) : '<span class="muted">Being confirmed</span>' ?></td>
                  <td><?= pill($r['ReservationStatus']) ?></td><td class="small"><?= h($r['FareHarborRef']) ?></td></tr>
              <?php endforeach; ?></tbody></table></div>
            <?php endif; ?>
          </div>
          <?php if ($past): ?>
          <div class="card">
            <div class="card-head"><h3>Past lessons</h3><a class="small" href="<?= url('my-videos.php?find=' . urlencode($customer['Email'])) ?>">See my lesson videos</a></div>
            <ul class="list"><?php foreach (array_slice($past, 0, 8) as $r): ?>
              <li><span><b><?= h(dshort($r['LessonDate'])) ?></b> · <?= h($r['LessonType']) ?> lesson with <?= h(strtok((string)$r['Instructor'], ' ')) ?></span><span class="r"><?= pill($r['ReservationStatus']) ?></span></li>
            <?php endforeach; ?></ul>
          </div>
          <?php endif; ?>
        </div>
        <div class="stack">
          <div class="card loyal-box">
            <div class="card-head"><h3>Punch card</h3><span class="meta"><?= (int)$loyal['bookings'] ?> lesson<?= $loyal['bookings'] == 1 ? '' : 's' ?> booked</span></div>
            <?= punch_card($loyal) ?>
            <p class="small" style="margin:.8rem 0 0"><?php if ($loyal['next_free']): ?><b>Your next booking is on us:</b> one surfer free, taken off automatically.<?php else: ?>Every <?= LOYALTY_EVERY ?>th lesson, one surfer surfs free. <b><?= $loyal['left'] ?> to go.</b><?php endif; ?>
            <?php if ($loyal['saved'] > 0): ?><br><span class="muted">You have saved <?= money($loyal['saved']) ?> with your card so far.</span><?php endif; ?></p>
          </div>
          <div class="card">
            <h3>Surfer details</h3>
            <p class="small muted">Keep heights and weights current so your board is ready when you arrive.</p>
            <form method="post">
              <?= csrf_field() ?><input type="hidden" name="cid" value="<?= (int)$customer['CustomerID'] ?>"><input type="hidden" name="email" value="<?= h($customer['Email']) ?>">
              <?php foreach ($surfers as $i => $p): ?>
                <div class="surfer"><b style="color:var(--navy)"><?= h($p['ParticipantName']) ?></b>
                  <input type="hidden" name="pid[]" value="<?= (int)$p['ParticipantID'] ?>">
                  <div class="row" style="grid-template-columns:1fr 1fr 1.2fr;margin-top:.5rem">
                    <input type="number" name="ft[]" value="<?= intdiv($p['HeightIn'], 12) ?>" aria-label="Feet" min="3" max="7">
                    <input type="number" name="in[]" value="<?= $p['HeightIn'] % 12 ?>" aria-label="Inches" min="0" max="11">
                    <input type="number" name="w[]" value="<?= (int)$p['WeightLb'] ?>" aria-label="Weight in pounds" min="30" max="400">
                  </div><p class="hint" style="margin:.3rem 0 0">ft · in · lb</p></div>
              <?php endforeach; ?>
              <?php if ($surfers): ?><button class="btn btn-navy btn-sm">Update surfer details</button><?php else: ?><p class="empty small">Surfers appear here after your first booking.</p><?php endif; ?>
            </form>
          </div>
          <div class="card">
            <h3>Your details</h3>
            <ul class="list">
              <li><span class="muted">Email</span><span class="r"><?= h($customer['Email']) ?></span></li>
              <li><span class="muted">Mobile</span><span class="r"><?= h($customer['Phone'] ?: 'Not given') ?></span></li>
              <li><span class="muted">Status</span><span class="r"><?= h($customer['Residency']) ?></span></li>
              <?php if ($customer['HotelName']): ?><li><span class="muted">Hotel</span><span class="r"><?= h($customer['HotelName']) ?></span></li><?php endif; ?>
            </ul>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>

<?php
// Employee operational interface, "Today on the beach" (Figure 2.5).
// Assistant: full day. Instructors: only their own lessons through the vw_instructor_schedule security view.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant', 'Instructor');
$area = 'staff'; $active = 'today';
$date = get('date', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$prev = date('Y-m-d', strtotime("$date -1 day")); $next = date('Y-m-d', strtotime("$date +1 day"));
$isToday = $date === date('Y-m-d');

if ($u['StaffRole'] === 'Instructor') {
    $pageTitle = 'My lessons';
    $mine = rows('SELECT * FROM vw_instructor_schedule WHERE InstructorID = ? AND LessonDate = ? ORDER BY StartTime, ParticipantName',
                 [$u['InstructorID'], $date]);
    $byLesson = [];
    foreach ($mine as $m) $byLesson[$m['LessonID']][] = $m;
    $offers = rows("SELECT l.LessonID, l.LessonDate, l.StartTime, l.LessonType,
                           (SELECT COUNT(*) FROM Lesson_Participant lp WHERE lp.LessonID = l.LessonID) AS Surfers
                      FROM Lesson_Assignment la JOIN Lesson l ON l.LessonID = la.LessonID
                     WHERE la.InstructorID = ? AND la.AssignmentStatus = 'Offered' AND l.LessonDate >= CURDATE()
                     ORDER BY l.LessonDate, l.StartTime", [$u['InstructorID']]);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $lid = (int)post('lesson');
        $accept = post('answer') === 'yes';
        q("UPDATE Lesson_Assignment SET AssignmentStatus = ? WHERE LessonID = ? AND InstructorID = ? AND AssignmentStatus = 'Offered'",
          [$accept ? 'Confirmed' : 'Declined', $lid, $u['InstructorID']]);
        if ($accept) q("UPDATE Lesson SET LessonStatus = 'Scheduled' WHERE LessonID = ? AND LessonStatus = 'Open'", [$lid]);
        flash($accept ? 'Lesson confirmed. It is on your schedule.' : 'Lesson declined. The owner will offer it to the next instructor.');
        redirect(url('staff/index.php?date=' . $date));
    }
    include __DIR__ . '/../includes/app_header.php'; ?>
    <div class="app-title">
      <div><p class="eyebrow"><?= h(strtoupper(dlong($date))) ?></p><h1>Your lessons, <?= h(strtok($u['FullName'], ' ')) ?></h1></div>
      <div class="datenav"><a class="btn btn-line btn-sm" href="?date=<?= $prev ?>">← <?= h(dshort($prev)) ?></a><a class="btn btn-line btn-sm" href="?date=<?= date('Y-m-d') ?>">Today</a><a class="btn btn-line btn-sm" href="?date=<?= $next ?>"><?= h(dshort($next)) ?> →</a></div>
    </div>
    <div class="grid-2">
      <div class="stack">
        <?php if (!$byLesson): ?><div class="card"><p class="empty">No confirmed lessons on this day.</p></div><?php endif; ?>
        <?php foreach ($byLesson as $lid => $ps): $f = $ps[0]; ?>
          <div class="card">
            <div class="card-head"><h3><?= h(t12($f['StartTime'])) ?> · <?= h($f['LessonType']) ?> lesson</h3><span class="meta"><?= count($ps) ?> surfer<?= count($ps) > 1 ? 's' : '' ?></span></div>
            <div class="table-wrap"><table class="data">
              <thead><tr><th>Surfer</th><th>Height</th><th>Weight</th><th>Surfed before</th><th>Board</th><th>Check-in</th></tr></thead>
              <tbody><?php foreach ($ps as $p): $sg = suggest_board((int)$p['HeightIn'], (int)$p['WeightLb'], (int)$p['TimesSurfed']); ?>
                <tr><td><b><?= h($p['ParticipantName']) ?></b></td><td><?= h(feet((int)$p['HeightIn'])) ?></td><td><?= (int)$p['WeightLb'] ?> lb</td>
                  <td><?= (int)$p['TimesSurfed'] ?>×</td><td><?= $p['BoardID'] ? 'Board ' . (int)$p['BoardID'] : '<span class="muted">' . h($sg['label']) . '</span>' ?></td>
                  <td><?= $p['CheckedIn'] ? pill('Checked in') : pill('Not yet') ?></td></tr>
              <?php endforeach; ?></tbody></table></div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="card">
        <div class="card-head"><h3>Lessons offered to you</h3><span class="meta">Process 3.0</span></div>
        <?php if (!$offers): ?><p class="empty small">No open offers right now.</p><?php else: ?>
        <ul class="list"><?php foreach ($offers as $o): ?>
          <li><span><b><?= h(dshort($o['LessonDate'])) ?> · <?= h(t12($o['StartTime'])) ?></b><br><span class="small muted"><?= h($o['LessonType']) ?> · <?= (int)$o['Surfers'] ?> surfers</span></span>
            <span class="r"><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="lesson" value="<?= (int)$o['LessonID'] ?>">
              <button class="btn btn-navy btn-xs" name="answer" value="yes">Accept</button><button class="btn btn-line btn-xs" name="answer" value="no">Decline</button></form></span></li>
        <?php endforeach; ?></ul><?php endif; ?>
        <p class="small muted" style="margin:1rem 0 0">You see surfers' height, weight and experience for board sizing. Customer phone numbers and emails stay with the front desk.</p>
      </div>
    </div>
    <?php $footNote = 'Instructor view reads only from the vw_instructor_schedule security view.';
    include __DIR__ . '/../includes/app_footer.php';
    exit;
}

// ---------- assistant / owner view ----------
$pageTitle = 'Today on the beach';
$lessons = rows('SELECT * FROM vw_daily_schedule WHERE LessonDate = ? ORDER BY StartTime, LessonType', [$date]);
$surfers = array_sum(array_column($lessons, 'Surfers'));
$rentalsOut = rows("SELECT r.RentalID, r.BoardID, b.BoardType, b.LengthIn, c.CustomerName, r.ExpectedReturn,
                           TIMESTAMPDIFF(MINUTE, r.ExpectedReturn, NOW()) AS Late
                      FROM Rental r JOIN Surfboard b ON b.BoardID = r.BoardID JOIN Customer c ON c.CustomerID = r.CustomerID
                     WHERE r.ActualReturn IS NULL ORDER BY r.ExpectedReturn");
$videos = rows("SELECT f.FilmingID, f.RecordingStatus, f.DeliveryStatus, l.LessonDate, l.StartTime, s.Customers
                  FROM Filming f JOIN Lesson l ON l.LessonID = f.LessonID JOIN vw_daily_schedule s ON s.LessonID = l.LessonID
                 WHERE f.DeliveryStatus <> 'Delivered' AND l.LessonDate BETWEEN DATE_SUB(?, INTERVAL 3 DAY) AND ?
                 ORDER BY l.LessonDate DESC, l.StartTime LIMIT 6", [$date, $date]);
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow"><?= h(strtoupper(dlong($date))) ?></p><h1><?= $isToday ? 'Today on the beach' : h(dlong($date)) ?></h1></div>
  <div class="actions">
    <a class="btn btn-red btn-sm" href="<?= url('book.php?date=' . $date) ?>">+ New Reservation</a>
    <a class="btn btn-line btn-sm" href="#schedule">Check In</a>
    <a class="btn btn-line btn-sm" href="<?= url('staff/rentals.php') ?>">Board Check-out / Return</a>
  </div>
</div>
<div class="grid-2">
  <div class="card" id="schedule">
    <div class="card-head"><h3>Lesson schedule</h3>
      <div class="datenav no-print"><a class="btn btn-line btn-xs" href="?date=<?= $prev ?>" aria-label="Previous day">←</a><a class="btn btn-line btn-xs" href="?date=<?= date('Y-m-d') ?>">Today</a><a class="btn btn-line btn-xs" href="?date=<?= $next ?>" aria-label="Next day">→</a>
      <span class="meta" style="margin-left:.4rem"><?= count($lessons) ?> lessons · <?= $surfers ?> surfers</span></div></div>
    <?php if (!$lessons): ?><p class="empty">No lessons booked on this day yet.</p><?php else: ?>
    <div class="table-wrap"><table class="data">
      <thead><tr><th>Time</th><th>Lesson</th><th>Customer</th><th>Surfers</th><th>Instructor</th><th>Boards</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($lessons as $l):
        $needs = $l['AssignmentStatus'] !== 'Confirmed';
        $allIn = $l['Surfers'] > 0 && $l['CheckedIn'] == $l['Surfers']; ?>
        <tr class="<?= $needs ? 'hl' : '' ?>">
          <td><b><?= h(t12s($l['StartTime'])) ?></b></td>
          <td><?= h($l['LessonType']) ?></td>
          <td><?= h($l['Customers'] ?: '—') ?></td>
          <td class="num"><?= (int)$l['Surfers'] ?></td>
          <td><?= $needs ? '<span class="muted">—</span>' : h(strtok($l['Instructor'], ' ')) ?></td>
          <td class="num"><?= (int)$l['BoardsHeld'] ?> held</td>
          <td><?php if ($needs): ?><?= pill('Awaiting instructor') ?>
            <?php elseif ($l['LessonStatus'] === 'Completed'): ?><?= pill('Completed') ?>
            <?php elseif ($allIn): ?><a href="<?= url('staff/lesson.php?id=' . $l['LessonID']) ?>"><?= pill('Checked in') ?></a>
            <?php else: ?><a class="btn btn-line btn-xs" href="<?= url('staff/lesson.php?id=' . $l['LessonID']) ?>">Check in</a><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
  <div class="stack">
    <div class="card">
      <div class="card-head"><h3>Rentals out</h3><span class="meta"><?= count($rentalsOut) ?> boards</span></div>
      <?php if (!$rentalsOut): ?><p class="empty small">Every rental board is back on the rack.</p><?php else: ?>
      <ul class="list"><?php foreach ($rentalsOut as $r): ?>
        <li><span><b>Board <?= str_pad((string)$r['BoardID'], 2, '0', STR_PAD_LEFT) ?></b> · <?= h(board_len((int)$r['LengthIn'])) ?> <?= h(strtolower($r['BoardType'])) ?> · <?= h(explode(' ', $r['CustomerName'])[1] ?? $r['CustomerName']) ?></span>
          <span class="r"><?= $r['Late'] > 0 ? pill('Overdue ' . $r['Late'] . ' min') : 'Due ' . h(date('g:i', strtotime($r['ExpectedReturn']))) ?></span></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </div>
    <div class="card">
      <div class="card-head"><h3>Videos to deliver</h3><a class="meta" href="<?= url('staff/filming.php') ?>">Filming queue →</a></div>
      <?php if (!$videos): ?><p class="empty small">All caught up.</p><?php else: ?>
      <ul class="list"><?php foreach ($videos as $vd): ?>
        <li><span><?= h(explode(',', (string)$vd['Customers'])[0] ?: 'Lesson') ?> · <?= $vd['LessonDate'] === $date ? h(t12s($vd['StartTime'])) : h(date('M j', strtotime($vd['LessonDate']))) ?></span>
          <span class="r"><?php if ($vd['RecordingStatus'] === 'Ready' && $vd['DeliveryStatus'] === 'Not sent'): ?><a class="btn btn-line btn-xs" href="<?= url('staff/filming.php') ?>">Send link</a><?php else: ?><?= pill($vd['DeliveryStatus'] === 'Sent' ? 'Sent' : $vd['RecordingStatus']) ?><?php endif; ?></span></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </div>
  </div>
</div>
<?php $footNote = 'Employee operational interface for the hotel-based assistant. Instructors see only their own lessons and surfers\' height and weight, not customer contact details.';
include __DIR__ . '/../includes/app_footer.php'; ?>

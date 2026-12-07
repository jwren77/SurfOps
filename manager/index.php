<?php
// Manager interface, "How the business is doing" (Figure 2.6). Owner only.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner');
$area = 'manager'; $active = 'overview'; $pageTitle = 'Overview';
$m0 = date('Y-m-d', strtotime('-29 days')); $today = date('Y-m-d');   // rolling 30 days

// Last 30 days: new vs returning customers (a returning customer booked before the period)
$newC = row("SELECT COUNT(*) AS n, SUM(Residency = 'Visitor') AS v, SUM(Residency = 'Resident') AS r
               FROM Customer WHERE CreatedAt >= ?", [$m0]);
$bookingsMtd = (int)val("SELECT COUNT(*) FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
                          WHERE l.LessonDate BETWEEN ? AND ? AND r.ReservationStatus <> 'Cancelled'", [$m0, $today]);
$returning = (int)val("SELECT COUNT(DISTINCT r.CustomerID) FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
                        WHERE l.LessonDate BETWEEN ? AND ? AND r.ReservationStatus <> 'Cancelled'
                          AND EXISTS (SELECT * FROM Reservation r2 JOIN Lesson l2 ON l2.LessonID = r2.LessonID
                                       WHERE r2.CustomerID = r.CustomerID AND l2.LessonDate < ? AND r2.ReservationStatus <> 'Cancelled')", [$m0, $today, $m0]);
$lessonRev = row("SELECT COALESCE(SUM(r.TotalPrice),0) AS rev,
                         COALESCE(SUM(CASE WHEN l.LessonType = 'Group' THEN r.NumSurfers END),0) AS gs,
                         COUNT(CASE WHEN l.LessonType = 'Private' THEN 1 END) AS pv,
                         COALESCE(SUM(CASE WHEN l.LessonType = 'Keiki' THEN r.NumSurfers END),0) AS kk
                    FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
                   WHERE l.LessonDate BETWEEN ? AND ? AND r.ReservationStatus <> 'Cancelled'", [$m0, $today]);
$rentRev = row('SELECT COALESCE(SUM(RentalPrice),0) AS rev, COUNT(*) AS n FROM Rental WHERE DATE(StartDateTime) BETWEEN ? AND ?', [$m0, $today]);

$needs = rows('SELECT * FROM vw_lessons_needing_instructor ORDER BY LessonDate, StartTime LIMIT 5');
$hotels = rows("SELECT COALESCE(h.HotelName, CONCAT(c.ReferralSource, ' / walk-in')) AS Source, h.HotelID IS NULL AS Other, COUNT(*) AS Bookings
                  FROM Reservation r JOIN Customer c ON c.CustomerID = r.CustomerID LEFT JOIN Hotel h ON h.HotelID = c.HotelID
                  JOIN Lesson l ON l.LessonID = r.LessonID
                 WHERE l.LessonDate BETWEEN ? AND ? AND r.ReservationStatus <> 'Cancelled'
                 GROUP BY h.HotelID, h.HotelName, Source ORDER BY Other, Bookings DESC", [$m0, $today]);
$top = array_values(array_filter($hotels, fn($x) => !$x['Other']));
$otherBookings = array_sum(array_column(array_filter($hotels, fn($x) => $x['Other']), 'Bookings'));
$inv = row("SELECT COUNT(*) AS total, SUM(CurrentStatus = 'Available') AS avail, SUM(CurrentStatus = 'On rental') AS rented,
                   SUM(BoardCondition = 'Needs repair') AS repair FROM vw_board_status WHERE BoardCondition <> 'Retired'");
$onLesson = (int)val("SELECT COUNT(*) FROM Lesson_Participant lp JOIN Lesson l ON l.LessonID = lp.LessonID
                       WHERE lp.BoardID IS NOT NULL AND l.LessonDate = CURDATE() AND CURTIME() BETWEEN l.StartTime AND l.EndTime");
$most = row("SELECT CONCAT(FLOOR(LengthIn/12), '''', MOD(LengthIn,12), '\" ', LOWER(BoardType), 's') AS label, SUM(TimesRented + TimesUsedInLessons) AS uses
               FROM vw_board_status GROUP BY BoardType, LengthIn ORDER BY uses DESC LIMIT 1");
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Last 30 days · <?= h(strtoupper(date('M j', strtotime($m0)) . ' to ' . date('M j', strtotime($today)))) ?></p><h1>How the business is doing</h1></div>
  <div class="actions"><a class="btn btn-line btn-sm" href="<?= url('manager/schedule.php') ?>">Approve Week's Schedule</a><a class="btn btn-navy btn-sm" href="<?= url('manager/reports.php') ?>">Run a Report</a></div>
</div>
<div class="kpis">
  <div class="kpi"><div class="l">New customers</div><div class="n"><?= (int)$newC['n'] ?></div><div class="s"><?= (int)$newC['v'] ?> visitors · <?= (int)$newC['r'] ?> residents</div></div>
  <div class="kpi"><div class="l">Returning customers</div><div class="n"><?= $returning ?></div><div class="s"><?= $bookingsMtd ? round($returning / $bookingsMtd * 100) : 0 ?>% of <?= $bookingsMtd ?> bookings</div></div>
  <div class="kpi"><div class="l">Lesson revenue</div><div class="n"><?= money($lessonRev['rev']) ?></div><div class="s"><?= (int)$lessonRev['gs'] ?> group · <?= (int)$lessonRev['pv'] ?> private · <?= (int)$lessonRev['kk'] ?> keiki</div></div>
  <div class="kpi"><div class="l">Rental revenue</div><div class="n"><?= money($rentRev['rev']) ?></div><div class="s"><?= (int)$rentRev['n'] ?> board rentals</div></div>
</div>
<div class="grid-3" style="margin-bottom:1.3rem">
  <div class="card">
    <div class="card-head"><h3>Needs an instructor</h3><span class="meta">Query 2</span></div>
    <?php if (!$needs): ?><p class="empty small">Every upcoming lesson has a confirmed instructor.</p><?php else: ?>
    <ul class="list"><?php foreach ($needs as $n): ?>
      <li><span><b><?= h(date('D', strtotime($n['LessonDate']))) ?> <?= h(t12s($n['StartTime'])) ?></b> · <?= h($n['LessonType']) ?> · <?= (int)$n['Surfers'] ?> surfer<?= $n['Surfers'] == 1 ? '' : 's' ?></span>
        <span class="r"><?= $n['OfferedTo'] ? tag('Offered to ' . strtok($n['OfferedTo'], ' '), 'warn') : '<a class="btn btn-line btn-xs" href="' . url('manager/schedule.php?lesson=' . $n['LessonID']) . '">Assign</a>' ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </div>
  <div class="card">
    <div class="card-head"><h3>Top referring hotels</h3><span class="meta">R5</span></div>
    <ul class="list">
      <?php foreach (array_slice($top, 0, 3) as $hrow): ?><li><span><?= h($hrow['Source']) ?></span><span class="r num"><b><?= (int)$hrow['Bookings'] ?></b> bookings</span></li><?php endforeach; ?>
      <li><span>Online / walk-in</span><span class="r num"><b><?= (int)$otherBookings ?></b> bookings</span></li>
    </ul>
  </div>
  <div class="card">
    <div class="card-head"><h3>Board inventory</h3><span class="meta">R7</span></div>
    <ul class="list">
      <li><span>Available now</span><span class="r num"><b><?= (int)$inv['avail'] ?></b> of <?= (int)$inv['total'] ?></span></li>
      <li><span>Out on rental or lesson</span><span class="r num"><b><?= (int)$inv['rented'] + $onLesson ?></b></span></li>
      <li><span>Needs repair</span><span class="r"><?= (int)$inv['repair'] ? pill($inv['repair'] . ' boards') : '0' ?></span></li>
      <li><span>Most used</span><span class="r"><?= h($most['label'] ?? '—') ?></span></li>
    </ul>
  </div>
</div>
<div class="card">
  <div class="card-head"><h3>Reports</h3><span class="meta">One-page, printable</span></div>
  <div class="report-buttons">
    <?php $reports = ['R1' => 'Customer activity', 'R2' => 'Marketing', 'R3' => 'Revenue', 'R4' => 'Lesson & rental activity',
                      'R5' => 'Hotel referrals', 'R6' => 'Instructor workload', 'R7' => 'Board inventory', 'R8' => 'Filming status'];
    foreach ($reports as $k => $label): ?>
      <a class="btn <?= $k === 'R1' ? 'btn-red' : 'btn-line' ?> btn-sm" href="<?= url('manager/reports.php?r=' . $k) ?>"><?= $k ?> <?= h($label) ?></a>
    <?php endforeach; ?>
  </div>
  <p class="small muted" style="margin:1rem 0 0">Need a different cut of the data? Build an <a href="<?= url('manager/custom.php') ?>">ad hoc report</a>.</p>
</div>
<?php $footNote = 'Manager interface for the owner. Revenue uses sample prices of $85 per group surfer, $185 per private surfer and $25 to $35 per board rental.';
include __DIR__ . '/../includes/app_footer.php'; ?>

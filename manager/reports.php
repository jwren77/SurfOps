<?php
// Process 7.0 Generate Operational Reports: R1–R8 from Table 2.1, as one-page printable views.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner');
$area = 'manager'; $active = 'reports'; $pageTitle = 'Reports';

$from = get('from', date('Y-m-d', strtotime('-60 days')));
$to = get('to', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-60 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');

// Each report: title, who uses it, purpose, SQL, parameters, money and number columns
$R = [
 'R1' => ['Customer activity', 'Owner', 'Lessons, rentals, total spent and last visit per customer, with repeat customers flagged. The critical report.',
   "SELECT CustomerName AS Customer, Residency, COALESCE(HotelName, ReferralSource) AS Source,
           Lessons, Rentals, TotalSpent, LastVisit,
           IF(Lessons + Rentals > 1, 'Repeat', '') AS Flag
      FROM vw_customer_activity
     WHERE LastVisit BETWEEN ? AND ?
     ORDER BY TotalSpent DESC
     LIMIT 40", [$from, $to], ['TotalSpent'], ['Lessons', 'Rentals']],
 'R2' => ['Marketing: new vs returning', 'Owner', 'Customers who booked each month, split by new or returning, visitor or resident, and referral source.',
   "SELECT DATE_FORMAT(l.LessonDate, '%Y-%m') AS Month,
           COUNT(DISTINCT r.CustomerID) AS Customers,
           COUNT(DISTINCT CASE WHEN NOT EXISTS (SELECT * FROM Reservation r2 JOIN Lesson l2 ON l2.LessonID = r2.LessonID
                                                 WHERE r2.CustomerID = r.CustomerID AND l2.LessonDate < DATE_FORMAT(l.LessonDate, '%Y-%m-01'))
                               THEN r.CustomerID END) AS New,
           COUNT(DISTINCT CASE WHEN c.Residency = 'Visitor' THEN r.CustomerID END) AS Visitors,
           COUNT(DISTINCT CASE WHEN c.Residency = 'Resident' THEN r.CustomerID END) AS Residents,
           COUNT(DISTINCT CASE WHEN c.ReferralSource = 'Hotel' THEN r.CustomerID END) AS Hotel,
           COUNT(DISTINCT CASE WHEN c.ReferralSource = 'Online' THEN r.CustomerID END) AS Online,
           COUNT(DISTINCT CASE WHEN c.ReferralSource IN ('Walk-in','Friend') THEN r.CustomerID END) AS WalkInOrFriend
      FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID JOIN Customer c ON c.CustomerID = r.CustomerID
     WHERE l.LessonDate BETWEEN ? AND ? AND r.ReservationStatus <> 'Cancelled'
     GROUP BY Month ORDER BY Month", [$from, $to], [], ['Customers', 'New', 'Visitors', 'Residents', 'Hotel', 'Online', 'WalkInOrFriend']],
 'R3' => ['Revenue', 'Owner', 'Monthly lesson revenue by lesson type and rental revenue by board type.',
   "SELECT Month, Category, Item, Revenue FROM (
      SELECT DATE_FORMAT(l.LessonDate, '%Y-%m') AS Month, 'Lessons' AS Category, l.LessonType AS Item, SUM(r.TotalPrice) AS Revenue
        FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
       WHERE l.LessonDate BETWEEN ? AND ? AND r.ReservationStatus <> 'Cancelled'
       GROUP BY Month, l.LessonType
      UNION ALL
      SELECT DATE_FORMAT(t.StartDateTime, '%Y-%m'), 'Rentals', b.BoardType, SUM(t.RentalPrice)
        FROM Rental t JOIN Surfboard b ON b.BoardID = t.BoardID
       WHERE DATE(t.StartDateTime) BETWEEN ? AND ?
       GROUP BY DATE_FORMAT(t.StartDateTime, '%Y-%m'), b.BoardType) x
     ORDER BY Month, Category, Revenue DESC", [$from, $to, $from, $to], ['Revenue'], []],
 'R4' => ['Lesson and rental activity', 'Owner', 'Number of lessons, surfers and rentals per week.',
   "SELECT YEARWEEK(l.LessonDate, 3) AS WeekKey, MIN(l.LessonDate) AS WeekOf,
           COUNT(*) AS Lessons,
           SUM((SELECT COUNT(*) FROM Lesson_Participant lp WHERE lp.LessonID = l.LessonID)) AS Surfers,
           (SELECT COUNT(*) FROM Rental t WHERE YEARWEEK(t.StartDateTime, 3) = YEARWEEK(l.LessonDate, 3)) AS Rentals
      FROM Lesson l
     WHERE l.LessonDate BETWEEN ? AND ? AND l.LessonStatus <> 'Cancelled'
     GROUP BY WeekKey ORDER BY WeekKey", [$from, $to], [], ['Lessons', 'Surfers', 'Rentals']],
 'R5' => ['Hotel partner referrals', 'Owner', 'Bookings and revenue per referring hotel.',
   "SELECT h.HotelName AS Hotel, COUNT(r.ReservationID) AS Bookings, COALESCE(SUM(r.NumSurfers),0) AS Surfers,
           COALESCE(SUM(r.TotalPrice),0) AS Revenue
      FROM Hotel h
      LEFT JOIN Customer c ON c.HotelID = h.HotelID
      LEFT JOIN Reservation r ON r.CustomerID = c.CustomerID AND r.ReservationStatus <> 'Cancelled'
                              AND r.LessonID IN (SELECT LessonID FROM Lesson WHERE LessonDate BETWEEN ? AND ?)
     GROUP BY h.HotelID, h.HotelName ORDER BY Revenue DESC", [$from, $to], ['Revenue'], ['Bookings', 'Surfers']],
 'R6' => ['Instructor workload', 'Owner', 'Lessons taught per instructor per week, compared with the team average.',
   "SELECT i.InstructorName AS Instructor, YEARWEEK(l.LessonDate, 3) AS WeekKey, MIN(l.LessonDate) AS WeekOf, COUNT(*) AS Lessons
      FROM Instructor i JOIN Lesson_Assignment la ON la.InstructorID = i.InstructorID AND la.AssignmentStatus = 'Confirmed'
      JOIN Lesson l ON l.LessonID = la.LessonID
     WHERE l.LessonDate BETWEEN ? AND ? AND l.LessonStatus <> 'Cancelled'
     GROUP BY i.InstructorID, i.InstructorName, WeekKey ORDER BY i.PriorityOrder, WeekKey", [$from, $to], [], ['Lessons']],
 'R7' => ['Surfboard inventory, condition and utilization', 'Owner', 'Each board type and length with condition, current status and how often it is used.',
   "SELECT BoardType, CONCAT(FLOOR(LengthIn/12), '''', MOD(LengthIn,12), '\"') AS Length, COUNT(*) AS Boards,
           SUM(CurrentStatus = 'Available') AS Available, SUM(CurrentStatus = 'On rental') AS OnRental,
           SUM(BoardCondition = 'Needs repair') AS NeedsRepair,
           SUM(TimesRented) AS Rentals, SUM(TimesUsedInLessons) AS LessonUses,
           ROUND(SUM(TimesRented + TimesUsedInLessons) / COUNT(*), 1) AS UsesPerBoard
      FROM vw_board_status WHERE BoardCondition <> 'Retired'
     GROUP BY BoardType, LengthIn ORDER BY UsesPerBoard DESC", [], [], ['Boards', 'Available', 'OnRental', 'NeedsRepair', 'Rentals', 'LessonUses']],
 'R8' => ['Filming and video delivery status', 'Owner, assistant', 'Every filmed lesson in the period with recording and delivery status.',
   "SELECT l.LessonDate AS Date, TIME_FORMAT(l.StartTime, '%l:%i %p') AS Time, l.LessonType AS Lesson, s.Customers,
           f.RecordingStatus AS Recording, f.DeliveryStatus AS Delivery,
           IF(f.DeliveredAt IS NULL, NULL, DATEDIFF(f.DeliveredAt, l.LessonDate)) AS DaysToDeliver
      FROM Filming f JOIN Lesson l ON l.LessonID = f.LessonID JOIN vw_daily_schedule s ON s.LessonID = l.LessonID
     WHERE l.LessonDate BETWEEN ? AND ?
     ORDER BY FIELD(f.DeliveryStatus, 'Not sent', 'Sent', 'Delivered'), l.LessonDate DESC", [$from, $to], [], []],
];
$key = get('r', 'R1');
if (!isset($R[$key])) $key = 'R1';
[$title, $who, $purpose, $sql, $params, $moneyCols, $sumCols] = $R[$key];
$data = rows($sql, $params);

// R6 reads better as a pivot: instructors down, weeks across
if ($key === 'R6' && $data) {
    $weeks = []; $grid = [];
    foreach ($data as $d) { $weeks[$d['WeekKey']] = min($weeks[$d['WeekKey']] ?? '9999', $d['WeekOf']); $grid[$d['Instructor']][$d['WeekKey']] = $d['Lessons']; }
    ksort($weeks);
    $data = [];
    foreach ($grid as $ins => $wk) {
        $row = ['Instructor' => $ins];
        foreach ($weeks as $wkey => $wof) $row['Wk of ' . date('M j', strtotime($wof))] = $wk[$wkey] ?? 0;
        $row['Total'] = array_sum($wk);
        $data[] = $row;
    }
    $avg = array_sum(array_column($data, 'Total')) / max(1, count($data));
    foreach ($data as &$row) $row['VsAverage'] = $row['Total'] >= $avg * 1.15 ? 'Above average' : ($row['Total'] <= $avg * .85 ? 'Below average' : 'Near average');
    unset($row);
    $sumCols = array_merge(array_keys(array_diff_key($data[0], ['Instructor' => 1, 'VsAverage' => 1])));
}
foreach ($data as &$d) { unset($d['WeekKey']); }
unset($d);
$cols = $data ? array_keys($data[0]) : [];
$label = fn($c) => trim(preg_replace('/(?<!^)([A-Z])/', ' $1', str_replace('WalkInOrFriend', 'Walk-in or friend', $c)));
include __DIR__ . '/../includes/app_header.php';
?>
<div class="no-print" style="margin-bottom:1.2rem">
  <div class="report-buttons" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">
    <?php foreach ($R as $k => $r): ?><a class="btn btn-sm <?= $k === $key ? 'btn-navy' : 'btn-line' ?>" href="?r=<?= $k ?>&from=<?= $from ?>&to=<?= $to ?>"><?= $k ?> <?= h(explode(':', $r[0])[0]) ?></a><?php endforeach; ?>
    <a class="btn btn-sm btn-red" href="<?= url('manager/custom.php') ?>">Ad hoc report</a>
  </div>
</div>
<div class="card">
  <div class="report-head">
    <div><p class="eyebrow"><?= $key ?> · <?= h($who) ?> · South Shore Surf Co.</p><h1 style="font-size:1.9rem;margin:0"><?= h($title) ?></h1>
      <p class="muted small" style="margin:.3rem 0 0"><?= h($purpose) ?></p></div>
    <div style="text-align:right">
      <?php if ($key !== 'R7'): ?><p class="small" style="margin:0"><b><?= h(date('M j, Y', strtotime($from))) ?></b> to <b><?= h(date('M j, Y', strtotime($to))) ?></b></p><?php else: ?><p class="small" style="margin:0">As of <b><?= date('M j, Y g:i A') ?></b></p><?php endif; ?>
      <p class="small muted" style="margin:0"><?= count($data) ?> rows · printed <?= date('M j, Y') ?></p>
    </div>
  </div>
  <form class="toolbar no-print" method="get">
    <input type="hidden" name="r" value="<?= $key ?>">
    <div class="field"><label for="from">From</label><input id="from" type="date" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label for="to">To</label><input id="to" type="date" name="to" value="<?= h($to) ?>"></div>
    <button class="btn btn-line btn-sm">Update</button>
    <button class="btn btn-navy btn-sm" type="button" onclick="window.print()">Print</button>
  </form>
  <?php if (!$data): ?><p class="empty">No data for this period.</p><?php else: ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><?php foreach ($cols as $c): ?><th class="<?= in_array($c, $moneyCols, true) || in_array($c, $sumCols, true) || $c === 'UsesPerBoard' || $c === 'DaysToDeliver' ? 'r' : '' ?>"><?= h($label($c)) ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($data as $row): ?><tr>
      <?php foreach ($row as $c => $val): $num = in_array($c, $moneyCols, true) || in_array($c, $sumCols, true) || $c === 'UsesPerBoard' || $c === 'DaysToDeliver'; ?>
        <td class="<?= $num ? 'r num' : '' ?>"><?php
          if (in_array($c, $moneyCols, true)) echo money($val);
          elseif (in_array($c, ['Flag', 'Recording', 'Delivery', 'VsAverage'], true) && $val) echo $val === 'Repeat' ? pill('Repeat') : ($c === 'VsAverage' ? tag($val, $val === 'Above average' ? 'warn' : ($val === 'Below average' ? 'info' : 'ok')) : pill($val));
          elseif (in_array($c, ['LastVisit', 'WeekOf', 'Date'], true)) echo h(date('M j', strtotime($val)));
          elseif ($c === 'Month') echo h(date('F Y', strtotime($val . '-01')));
          else echo h($val ?? '—'); ?></td>
      <?php endforeach; ?></tr><?php endforeach; ?></tbody>
    <?php if ($moneyCols || $sumCols): ?><tfoot><tr><?php foreach ($cols as $i => $c): ?><td class="<?= in_array($c, $moneyCols, true) || in_array($c, $sumCols, true) ? 'r num' : '' ?>"><?php
      if ($i === 0) echo 'Total';
      elseif (in_array($c, $moneyCols, true)) echo money(array_sum(array_column($data, $c)));
      elseif (in_array($c, $sumCols, true)) echo number_format(array_sum(array_column($data, $c))); ?></td><?php endforeach; ?></tr></tfoot><?php endif; ?>
  </table></div><?php endif; ?>
  <?php if ($key === 'R6'): ?><p class="small muted" style="margin-top:.8rem">“Vs average” flags instructors more than 15% above or below the team average, so the owner can rebalance the next week.</p><?php endif; ?>
  <details class="no-print" style="margin-top:1.2rem"><summary>The SQL behind this report</summary><pre class="sqlbox"><?= h(preg_replace('/^ {3}/m', '', $sql)) ?></pre></details>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

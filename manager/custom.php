<?php
// Ad hoc report builder for the owner: pick filters and a grouping, SurfOps writes the SQL.
// Every column and table name comes from a fixed list; user values are passed as prepared-statement parameters.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner');
$area = 'manager'; $active = 'reports'; $pageTitle = 'Ad hoc report';
$hotels = rows('SELECT HotelID, HotelName FROM Hotel ORDER BY HotelName');

$subject = get('subject') === 'Rentals' ? 'Rentals' : 'Lessons';
$from = get('from', date('Y-m-d', strtotime('-30 days')));
$to = get('to', date('Y-m-d'));
$f = ['type' => get('type'), 'res' => get('res'), 'src' => get('src'), 'hotel' => (int)get('hotel'), 'method' => get('method'), 'btype' => get('btype')];
$group = get('group', 'Month');

if ($subject === 'Lessons') {
    $groups = ['None' => null, 'Month' => "DATE_FORMAT(l.LessonDate, '%Y-%m')", 'Week' => "DATE_FORMAT(l.LessonDate, '%x-W%v')",
        'Day of week' => "DAYNAME(l.LessonDate)", 'Start time' => "TIME_FORMAT(l.StartTime, '%l:%i %p')", 'Lesson type' => 'l.LessonType',
        'Hotel' => "COALESCE(h.HotelName, 'No hotel')", 'Referral source' => 'c.ReferralSource', 'Residency' => 'c.Residency',
        'Booking method' => 'r.BookingMethod', 'Instructor' => "COALESCE(s.Instructor, 'Unassigned')"];
    $from_sql = "FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID JOIN Customer c ON c.CustomerID = r.CustomerID
        LEFT JOIN Hotel h ON h.HotelID = c.HotelID LEFT JOIN vw_daily_schedule s ON s.LessonID = l.LessonID";
    $where = ["l.LessonDate BETWEEN ? AND ?", "r.ReservationStatus <> 'Cancelled'"];
    $p = [$from, $to];
    if (in_array($f['type'], ['Group', 'Private', 'Keiki'], true)) { $where[] = 'l.LessonType = ?'; $p[] = $f['type']; }
    if (in_array($f['method'], ['Online', 'Phone', 'Walk-in', 'Hotel desk'], true)) { $where[] = 'r.BookingMethod = ?'; $p[] = $f['method']; }
    $metrics = "COUNT(*) AS Bookings, SUM(r.NumSurfers) AS Surfers, SUM(r.TotalPrice) AS Revenue, ROUND(AVG(r.TotalPrice), 2) AS AvgBooking";
} else {
    $groups = ['None' => null, 'Month' => "DATE_FORMAT(t.StartDateTime, '%Y-%m')", 'Week' => "DATE_FORMAT(t.StartDateTime, '%x-W%v')",
        'Day of week' => 'DAYNAME(t.StartDateTime)', 'Board type' => 'b.BoardType', 'Hotel' => "COALESCE(h.HotelName, 'No hotel')",
        'Referral source' => 'c.ReferralSource', 'Residency' => 'c.Residency'];
    $from_sql = "FROM Rental t JOIN Surfboard b ON b.BoardID = t.BoardID JOIN Customer c ON c.CustomerID = t.CustomerID LEFT JOIN Hotel h ON h.HotelID = c.HotelID";
    $where = ['DATE(t.StartDateTime) BETWEEN ? AND ?'];
    $p = [$from, $to];
    if (in_array($f['btype'], ['Soft-top', 'Longboard', 'Funboard', 'Shortboard'], true)) { $where[] = 'b.BoardType = ?'; $p[] = $f['btype']; }
    $metrics = "COUNT(*) AS Rentals, SUM(t.RentalPrice) AS Revenue,
                SUM(t.ActualReturn > t.ExpectedReturn) AS LateReturns,
                ROUND(AVG(TIMESTAMPDIFF(MINUTE, t.StartDateTime, COALESCE(t.ActualReturn, NOW())) / 60), 1) AS AvgHours";
}
if (in_array($f['res'], ['Visitor', 'Resident'], true)) { $where[] = 'c.Residency = ?'; $p[] = $f['res']; }
if (in_array($f['src'], ['Hotel', 'Online', 'Walk-in', 'Friend', 'Chat'], true)) { $where[] = 'c.ReferralSource = ?'; $p[] = $f['src']; }
if ($f['hotel']) { $where[] = 'c.HotelID = ?'; $p[] = $f['hotel']; }
if (!array_key_exists($group, $groups)) $group = 'Month';
$gexpr = $groups[$group];
$sql = 'SELECT ' . ($gexpr ? "$gexpr AS `$group`, " : '') . $metrics . "\n  " . $from_sql . "\n WHERE " . implode("\n   AND ", $where)
     . ($gexpr ? "\n GROUP BY `$group`\n ORDER BY " . (in_array($group, ['Month', 'Week'], true) ? "`$group`" : 'Revenue DESC') : '');
$data = rows($sql, $p);
$cols = $data ? array_keys($data[0]) : [];
$shown = $sql;
foreach ($p as $val) $shown = preg_replace('/\?/', is_int($val) ? (string)$val : "'" . addslashes((string)$val) . "'", $shown, 1);
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title"><div><p class="eyebrow">Process 7.0 · Ad hoc query</p><h1>Build a report</h1></div>
  <div class="actions"><a class="btn btn-line btn-sm" href="<?= url('manager/reports.php') ?>">Standard reports</a></div></div>
<form class="card" method="get" style="margin-bottom:1.3rem">
  <div class="toolbar" style="margin:0">
    <div class="field"><label for="subject">Report on</label><select id="subject" name="subject" onchange="this.form.submit()"><option<?= sel('Lessons', $subject) ?>>Lessons</option><option<?= sel('Rentals', $subject) ?>>Rentals</option></select></div>
    <div class="field"><label for="from">From</label><input id="from" type="date" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label for="to">To</label><input id="to" type="date" name="to" value="<?= h($to) ?>"></div>
    <div class="field"><label for="group">Group by</label><select id="group" name="group"><?php foreach (array_keys($groups) as $g): ?><option<?= sel($g, $group) ?>><?= $g ?></option><?php endforeach; ?></select></div>
    <?php if ($subject === 'Lessons'): ?>
      <div class="field"><label for="type">Lesson type</label><select id="type" name="type"><option value="">Any</option><option<?= sel('Group', $f['type']) ?>>Group</option><option<?= sel('Private', $f['type']) ?>>Private</option><option<?= sel('Keiki', $f['type']) ?>>Keiki</option></select></div>
      <div class="field"><label for="method">Booked via</label><select id="method" name="method"><option value="">Any</option><?php foreach (['Online', 'Phone', 'Walk-in', 'Hotel desk'] as $m): ?><option<?= sel($m, $f['method']) ?>><?= $m ?></option><?php endforeach; ?></select></div>
    <?php else: ?>
      <div class="field"><label for="btype">Board type</label><select id="btype" name="btype"><option value="">Any</option><?php foreach (['Soft-top', 'Longboard', 'Funboard', 'Shortboard'] as $m): ?><option<?= sel($m, $f['btype']) ?>><?= $m ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="field"><label for="res">Customers</label><select id="res" name="res"><option value="">Visitors and residents</option><option<?= sel('Visitor', $f['res']) ?>>Visitor</option><option<?= sel('Resident', $f['res']) ?>>Resident</option></select></div>
    <div class="field"><label for="src">Referral</label><select id="src" name="src"><option value="">Any source</option><?php foreach (['Hotel', 'Online', 'Walk-in', 'Friend', 'Chat'] as $m): ?><option<?= sel($m, $f['src']) ?>><?= $m ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="hotel">Hotel</label><select id="hotel" name="hotel"><option value="">Any hotel</option><?php foreach ($hotels as $ht): ?><option value="<?= (int)$ht['HotelID'] ?>"<?= sel($ht['HotelID'], $f['hotel']) ?>><?= h($ht['HotelName']) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-red btn-sm">Run report</button>
  </div>
</form>
<div class="card">
  <div class="card-head"><h3><?= h($subject) ?> by <?= h(strtolower($group)) ?></h3><span class="meta"><?= h(date('M j', strtotime($from))) ?> to <?= h(date('M j, Y', strtotime($to))) ?> · <?= count($data) ?> rows</span></div>
  <?php if (!$data || ($data[0][$cols[$gexpr ? 1 : 0]] ?? 0) == 0 && count($data) === 1): ?><p class="empty">Nothing matches these filters. Widen the dates or remove a filter.</p><?php else: ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><?php foreach ($cols as $c): ?><th class="<?= $c === $group ? '' : 'r' ?>"><?= h(trim(preg_replace('/(?<!^)([A-Z])/', ' $1', $c))) ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($data as $row): ?><tr><?php foreach ($row as $c => $v): ?>
      <td class="<?= $c === $group ? '' : 'r num' ?>"><?= in_array($c, ['Revenue', 'AvgBooking'], true) ? money($v, $c === 'AvgBooking' ? 2 : 0) : ($c === 'Month' ? h(date('F Y', strtotime($v . '-01'))) : h($v)) ?></td>
    <?php endforeach; ?></tr><?php endforeach; ?></tbody>
  </table></div><?php endif; ?>
  <details style="margin-top:1.2rem" open><summary>SQL that SurfOps generated</summary><pre class="sqlbox"><?= h($shown) ?></pre></details>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

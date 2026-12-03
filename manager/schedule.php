<?php
// Instructor scheduling (Process 3.0): offer lessons in priority order, record answers, approve the week.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/booking.php';
$u = require_role('Owner');
$area = 'manager'; $active = 'schedule'; $pageTitle = 'Schedule';
$start = get('start', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = date('Y-m-d');
$end = date('Y-m-d', strtotime("$start +6 days"));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $lid = (int)post('lesson');
    $act = post('act');
    $lesson = $lid ? row('SELECT * FROM Lesson WHERE LessonID = ?', [$lid]) : null;
    if ($act === 'approve') {
        $n = q("UPDATE Lesson l SET l.LessonStatus = 'Scheduled'
                 WHERE l.LessonDate BETWEEN ? AND ? AND l.LessonStatus = 'Open'
                   AND EXISTS (SELECT * FROM Lesson_Assignment la WHERE la.LessonID = l.LessonID AND la.AssignmentStatus = 'Confirmed')", [$start, $end])->rowCount();
        flash("Approved the week's schedule. $n lesson" . ($n == 1 ? '' : 's') . ' moved to Scheduled.');
    } elseif ($lesson && in_array($act, ['offer', 'confirm'], true)) {
        $iid = (int)post('instructor');
        // Block double booking: the instructor must still be free in this slot (Query 1)
        $free = array_map('intval', array_column(free_instructors($lesson['LessonDate'], $lesson['StartTime']), 'InstructorID'));
        $already = val("SELECT AssignmentStatus FROM Lesson_Assignment WHERE LessonID = ? AND InstructorID = ?", [$lid, $iid]);
        if (!in_array($iid, $free, true) && $already !== 'Offered') {
            flash('That instructor already has a lesson at ' . h(t12($lesson['StartTime'])) . '. SurfOps blocked the double booking.', 'bad');
        } else {
            q("UPDATE Lesson_Assignment SET AssignmentStatus = 'Declined' WHERE LessonID = ? AND InstructorID <> ? AND AssignmentStatus = 'Offered'", [$lid, $iid]);
            q("INSERT INTO Lesson_Assignment (LessonID, InstructorID, AssignmentStatus) VALUES (?,?,?)
               ON DUPLICATE KEY UPDATE AssignmentStatus = VALUES(AssignmentStatus), OfferedAt = NOW()", [$lid, $iid, $act === 'confirm' ? 'Confirmed' : 'Offered']);
            $name = val('SELECT InstructorName FROM Instructor WHERE InstructorID = ?', [$iid]);
            flash($act === 'confirm' ? h($name) . ' is confirmed for the ' . h(t12($lesson['StartTime'])) . ' lesson.'
                                     : 'Offered the ' . h(t12($lesson['StartTime'])) . ' lesson to ' . h($name) . '.');
        }
    } elseif ($lesson && $act === 'declined') {
        q("UPDATE Lesson_Assignment SET AssignmentStatus = 'Declined' WHERE LessonID = ? AND AssignmentStatus = 'Offered'", [$lid]);
        flash('Marked as declined. Offer it to the next instructor in priority order.');
    }
    redirect(url('manager/schedule.php?start=' . $start . ($lid ? '&lesson=' . $lid : '') . '#l' . $lid));
}

$lessons = rows('SELECT * FROM vw_daily_schedule WHERE LessonDate BETWEEN ? AND ? ORDER BY LessonDate, StartTime, LessonType', [$start, $end]);
$focus = (int)get('lesson');
$unapproved = count(array_filter($lessons, fn($l) => $l['LessonStatus'] === 'Open' && $l['AssignmentStatus'] === 'Confirmed'));
$needing = count(array_filter($lessons, fn($l) => $l['AssignmentStatus'] !== 'Confirmed'));
$byDay = [];
foreach ($lessons as $l) $byDay[$l['LessonDate']][] = $l;
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Process 3.0 · Instructor scheduling</p><h1>Week of <?= h(date('M j', strtotime($start))) ?></h1></div>
  <div class="actions">
    <a class="btn btn-line btn-sm" href="?start=<?= date('Y-m-d', strtotime("$start -7 days")) ?>">← Previous week</a>
    <a class="btn btn-line btn-sm" href="?start=<?= date('Y-m-d', strtotime("$start +7 days")) ?>">Next week →</a>
    <form method="post" class="inline-form"><?= csrf_field() ?><button class="btn btn-navy btn-sm" name="act" value="approve"<?= $unapproved ? '' : ' disabled' ?>>Approve week's schedule (<?= $unapproved ?>)</button></form>
  </div>
</div>
<div class="legend" style="margin-bottom:1rem"><span><?= pill('Scheduled') ?> approved</span><span><?= pill('Open') ?> confirmed, waiting for approval</span><span><?= pill('Offered') ?> waiting on the instructor</span><span><b><?= $needing ?></b> lesson<?= $needing == 1 ? '' : 's' ?> still need an instructor</span></div>
<?php if (!$byDay): ?><div class="card"><p class="empty">No lessons booked this week.</p></div><?php endif; ?>
<div class="stack">
<?php foreach ($byDay as $d => $ls): ?>
  <div class="card">
    <div class="card-head"><h3><?= h(dlong($d)) ?></h3><span class="meta"><?= count($ls) ?> lessons · <?= array_sum(array_column($ls, 'Surfers')) ?> surfers</span></div>
    <div class="table-wrap"><table class="data">
      <thead><tr><th>Time</th><th>Lesson</th><th>Surfers</th><th>Instructor</th><th>Status</th><th>Assign (priority order, free only)</th></tr></thead>
      <tbody>
      <?php foreach ($ls as $l): $needs = $l['AssignmentStatus'] !== 'Confirmed'; ?>
        <tr id="l<?= (int)$l['LessonID'] ?>" class="<?= $needs || $focus === (int)$l['LessonID'] ? 'hl' : '' ?>">
          <td><b><?= h(t12($l['StartTime'])) ?></b></td><td><?= h($l['LessonType']) ?></td><td class="num"><?= (int)$l['Surfers'] ?></td>
          <td><?= $l['Instructor'] ? h($l['Instructor']) : '<span class="muted">None yet</span>' ?></td>
          <td><?= $l['AssignmentStatus'] === 'Offered' ? pill('Offered') : ($needs ? pill('Awaiting instructor') : pill($l['LessonStatus'])) ?></td>
          <td>
            <?php if ($needs && $l['LessonDate'] >= date('Y-m-d')): $free = free_instructors($l['LessonDate'], $l['StartTime']); ?>
              <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="lesson" value="<?= (int)$l['LessonID'] ?>">
                <select name="instructor" aria-label="Instructor">
                  <?php if ($l['AssignmentStatus'] === 'Offered'): $oid = val("SELECT InstructorID FROM Lesson_Assignment WHERE LessonID = ? AND AssignmentStatus = 'Offered'", [$l['LessonID']]); ?>
                    <option value="<?= (int)$oid ?>"><?= h($l['Instructor']) ?> (offered)</option>
                  <?php endif; ?>
                  <?php foreach ($free as $f): ?><option value="<?= (int)$f['InstructorID'] ?>">#<?= (int)$f['PriorityOrder'] ?> <?= h($f['InstructorName']) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn-line btn-xs" name="act" value="offer">Offer</button>
                <button class="btn btn-navy btn-xs" name="act" value="confirm">Confirm</button>
                <?php if ($l['AssignmentStatus'] === 'Offered'): ?><button class="btn btn-line btn-xs" name="act" value="declined">Declined</button><?php endif; ?>
              </form>
            <?php else: ?><span class="small muted">—</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

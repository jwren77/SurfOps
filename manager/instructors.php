<?php
// Instructors (Process 3.0): priority order used when offering lessons, workload, and new instructors.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner');
$area = 'manager'; $active = 'instructors'; $pageTitle = 'Instructors';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('add')) {
        $name = post('name'); $phone = post('phone');
        if ($name === '' || $phone === '') {
            flash('An instructor needs a name and phone number.', 'bad');
        } else {
            $next = (int)val('SELECT COALESCE(MAX(PriorityOrder),0) + 1 FROM Instructor');
            q('INSERT INTO Instructor (InstructorName, Phone, Specialty, PriorityOrder) VALUES (?,?,?,?)', [$name, $phone, post('specialty') ?: null, $next]);
            flash(h($name) . " added as #$next in priority order.");
        }
    } elseif ($id = (int)post('toggle')) {
        q('UPDATE Instructor SET IsActive = 1 - IsActive WHERE InstructorID = ?', [$id]);
        flash('Instructor status updated.');
    } elseif ($id = (int)post('up')) {
        // Swap with the instructor one place higher in priority
        $me = row('SELECT InstructorID, PriorityOrder FROM Instructor WHERE InstructorID = ?', [$id]);
        $above = row('SELECT InstructorID, PriorityOrder FROM Instructor WHERE PriorityOrder < ? ORDER BY PriorityOrder DESC LIMIT 1', [$me['PriorityOrder']]);
        if ($above) {
            db()->beginTransaction();
            q('UPDATE Instructor SET PriorityOrder = 120 WHERE InstructorID = ?', [$id]);
            q('UPDATE Instructor SET PriorityOrder = ? WHERE InstructorID = ?', [$me['PriorityOrder'], $above['InstructorID']]);
            q('UPDATE Instructor SET PriorityOrder = ? WHERE InstructorID = ?', [$above['PriorityOrder'], $id]);
            db()->commit();
            flash('Priority order updated.');
        }
    }
    redirect(url('manager/instructors.php'));
}

$list = rows("SELECT i.*,
                (SELECT COUNT(*) FROM Lesson_Assignment la JOIN Lesson l ON l.LessonID = la.LessonID
                  WHERE la.InstructorID = i.InstructorID AND la.AssignmentStatus = 'Confirmed'
                    AND l.LessonDate BETWEEN CURDATE() - INTERVAL 6 DAY AND CURDATE()) AS LastWeek,
                (SELECT COUNT(*) FROM Lesson_Assignment la JOIN Lesson l ON l.LessonID = la.LessonID
                  WHERE la.InstructorID = i.InstructorID AND la.AssignmentStatus IN ('Confirmed','Offered')
                    AND l.LessonDate BETWEEN CURDATE() AND CURDATE() + INTERVAL 6 DAY) AS NextWeek,
                (SELECT COUNT(*) FROM Lesson_Assignment la WHERE la.InstructorID = i.InstructorID AND la.AssignmentStatus = 'Declined') AS Declines
              FROM Instructor i ORDER BY i.PriorityOrder");
$max = max(1, max(array_column($list, 'LastWeek') ?: [1]));
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title"><div><p class="eyebrow">Process 3.0 · Instructors</p><h1>Instructors</h1></div></div>
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Priority order</h3><span class="meta">Lessons are offered to #1 first, then down the list</span></div>
    <div class="table-wrap"><table class="data">
      <thead><tr><th>#</th><th>Instructor</th><th>Specialty</th><th>Last 7 days</th><th class="r">Next 7 days</th><th></th></tr></thead>
      <tbody><?php foreach ($list as $i): ?>
        <tr class="<?= $i['IsActive'] ? '' : 'hl' ?>"><td><b><?= (int)$i['PriorityOrder'] ?></b></td>
          <td><b><?= h($i['InstructorName']) ?></b><br><span class="small muted"><?= h($i['Phone']) ?><?= $i['IsActive'] ? '' : ' · inactive' ?></span></td>
          <td class="small"><?= h($i['Specialty']) ?></td>
          <td><div style="display:flex;align-items:center;gap:.5rem"><span class="bar"><i style="width:<?= round($i['LastWeek'] / $max * 100) ?>%"></i></span><span class="num"><?= (int)$i['LastWeek'] ?></span></div></td>
          <td class="r num"><?= (int)$i['NextWeek'] ?></td>
          <td><form method="post" class="inline-form"><?= csrf_field() ?>
            <?php if ($i['PriorityOrder'] > 1): ?><button class="btn btn-line btn-xs" name="up" value="<?= (int)$i['InstructorID'] ?>" aria-label="Move up">↑</button><?php endif; ?>
            <button class="btn btn-line btn-xs" name="toggle" value="<?= (int)$i['InstructorID'] ?>"><?= $i['IsActive'] ? 'Set inactive' : 'Set active' ?></button></form></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>
  <form class="card" method="post" data-validate>
    <?= csrf_field() ?>
    <h3>Add an instructor</h3>
    <div class="field"><label for="n">Name</label><input id="n" name="name" required></div>
    <div class="field"><label for="p">Phone</label><input id="p" name="phone" type="tel" required></div>
    <div class="field"><label for="s">Specialty</label><select id="s" name="specialty"><option>Beginner specialist</option><option>Kids and families</option><option>Longboard</option><option>Private coaching</option></select></div>
    <button class="btn btn-navy btn-block" name="add" value="1">Add instructor</button>
    <p class="hint">New instructors join at the end of the priority order. Move them up with ↑.</p>
  </form>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

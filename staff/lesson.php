<?php
// Lesson check-in and board assignment (Process 2.0 check-in, Process 4.0 board allocation).
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant');
$area = 'staff'; $active = 'today';
$id = (int)get('id');
$lesson = row('SELECT * FROM vw_daily_schedule WHERE LessonID = ?', [$id]);
if (!$lesson) { flash('That lesson no longer exists.', 'bad'); redirect(url('staff/index.php')); }

// Boards free for this slot: usable, not held by another surfer at the same time, not out on rental
$freeBoards = function () use ($lesson, $id) {
    return rows("SELECT b.BoardID, b.BoardType, b.LengthIn, b.BoardCondition FROM Surfboard b
                  WHERE b.BoardCondition IN ('Good','Fair')
                    AND NOT EXISTS (SELECT * FROM Lesson_Participant lp JOIN Lesson l ON l.LessonID = lp.LessonID
                                     WHERE lp.BoardID = b.BoardID AND l.LessonDate = ? AND l.StartTime = ? AND l.LessonID <> ?)
                    AND NOT EXISTS (SELECT * FROM Rental r WHERE r.BoardID = b.BoardID AND r.ActualReturn IS NULL)
                  ORDER BY b.BoardType, b.LengthIn, b.BoardID", [$lesson['LessonDate'], $lesson['StartTime'], $id]);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $allowed = array_map('intval', array_column($freeBoards(), 'BoardID'));
    $boards = (array)post('board', []);
    $checked = (array)post('checkin', []);
    $chosen = array_filter(array_map('intval', $boards));
    if (count($chosen) !== count(array_unique($chosen))) {
        flash('Two surfers can\'t share a board. Pick a different board for one of them.', 'bad');
        redirect(url('staff/lesson.php?id=' . $id));
    }
    if (post('all')) foreach ($boards as $pid => $_) $checked[$pid] = 1;
    foreach ($boards as $pid => $bid) {
        $bid = (int)$bid;
        if ($bid && !in_array($bid, $allowed, true)) continue;
        q('UPDATE Lesson_Participant SET BoardID = ?, CheckedIn = ? WHERE LessonID = ? AND ParticipantID = ?',
          [$bid ?: null, isset($checked[$pid]) ? 1 : 0, $id, (int)$pid]);
    }
    // A reservation is "Checked in" once every surfer on it has arrived
    q("UPDATE Reservation r SET r.ReservationStatus = 'Checked in'
        WHERE r.LessonID = ? AND r.ReservationStatus = 'Confirmed'
          AND NOT EXISTS (SELECT * FROM Lesson_Participant lp WHERE lp.ReservationID = r.ReservationID AND lp.CheckedIn = 0)", [$id]);
    flash('Saved check-in and boards for the ' . h(t12($lesson['StartTime'])) . ' lesson.');
    redirect(url('staff/index.php?date=' . $lesson['LessonDate']));
}

$people = rows("SELECT lp.ParticipantID, lp.BoardID, lp.CheckedIn, p.ParticipantName, p.HeightIn, p.WeightLb, p.TimesSurfed,
                       c.CustomerName, c.Phone, r.FareHarborRef
                  FROM Lesson_Participant lp JOIN Participant p ON p.ParticipantID = lp.ParticipantID
                  JOIN Reservation r ON r.ReservationID = lp.ReservationID JOIN Customer c ON c.CustomerID = r.CustomerID
                 WHERE lp.LessonID = ? ORDER BY r.ReservationID, p.ParticipantName", [$id]);
$boards = $freeBoards();
$pageTitle = 'Check in · ' . t12($lesson['StartTime']);
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow"><?= h(strtoupper(dlong($lesson['LessonDate']))) ?> · <?= h(t12($lesson['StartTime'])) ?> to <?= h(t12($lesson['EndTime'])) ?></p>
    <h1><?= h($lesson['LessonType']) ?> lesson check-in</h1></div>
  <div class="actions"><a class="btn btn-line btn-sm" href="<?= url('staff/index.php?date=' . $lesson['LessonDate']) ?>">Back to schedule</a></div>
</div>
<div class="grid-2">
  <form class="card" method="post">
    <?= csrf_field() ?>
    <div class="card-head"><h3>Surfers and boards</h3><span class="meta"><?= count($people) ?> surfers · instructor <?= h($lesson['Instructor'] ?? 'not assigned') ?></span></div>
    <div class="table-wrap"><table class="data">
      <thead><tr><th>Surfer</th><th>Size</th><th>Suggested</th><th>Board</th><th>Arrived</th></tr></thead>
      <tbody><?php foreach ($people as $p): $sg = suggest_board((int)$p['HeightIn'], (int)$p['WeightLb'], (int)$p['TimesSurfed']); ?>
        <tr><td><b><?= h($p['ParticipantName']) ?></b><br><span class="small muted"><?= h($p['CustomerName']) ?> · <?= h($p['FareHarborRef']) ?></span></td>
          <td class="small"><?= h(feet((int)$p['HeightIn'])) ?> · <?= (int)$p['WeightLb'] ?> lb<br><span class="muted">surfed <?= (int)$p['TimesSurfed'] ?>×</span></td>
          <td class="small"><?= h($sg['label']) ?></td>
          <td><select name="board[<?= (int)$p['ParticipantID'] ?>]" style="min-width:11rem" aria-label="Board for <?= h($p['ParticipantName']) ?>">
            <option value="">No board yet</option>
            <?php
              $opts = $boards;
              if ($p['BoardID'] && !in_array((int)$p['BoardID'], array_map('intval', array_column($opts, 'BoardID')), true)) {
                  $opts[] = row('SELECT BoardID, BoardType, LengthIn, BoardCondition FROM Surfboard WHERE BoardID = ?', [$p['BoardID']]);
              }
              usort($opts, fn($a, $b) => abs($a['LengthIn'] - $sg['length']) <=> abs($b['LengthIn'] - $sg['length']));
              foreach ($opts as $b): ?>
              <option value="<?= (int)$b['BoardID'] ?>"<?= sel($b['BoardID'], $p['BoardID']) ?>>Board <?= (int)$b['BoardID'] ?> · <?= h(board_len((int)$b['LengthIn'])) ?> <?= h(strtolower($b['BoardType'])) ?><?= $b['BoardCondition'] === 'Fair' ? ' (fair)' : '' ?></option>
            <?php endforeach; ?></select></td>
          <td><label class="checkline"><input type="checkbox" name="checkin[<?= (int)$p['ParticipantID'] ?>]" value="1"<?= $p['CheckedIn'] ? ' checked' : '' ?>><span class="sr-only">Arrived</span></label></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1.2rem">
      <button class="btn btn-navy" type="submit">Save check-in</button>
      <button class="btn btn-red" type="submit" name="all" value="1">Check in everyone</button>
    </div>
  </form>
  <div class="card">
    <h3>How boards are suggested</h3>
    <p class="small muted">SurfOps sizes each surfer's board from height, weight and how many times they have surfed, then lists the closest free boards first. A board held for another lesson at the same time, out on rental or marked for repair never appears.</p>
    <ul class="list">
      <li><span>Free lesson boards this slot</span><span class="r num"><b><?= count($boards) ?></b></span></li>
      <li><span>Surfers checked in</span><span class="r num"><b><?= (int)$lesson['CheckedIn'] ?> / <?= (int)$lesson['Surfers'] ?></b></span></li>
    </ul>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

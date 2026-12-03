<?php
// Filming queue (Process 6.0): recording status, video link and delivery status for each filmed lesson.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('Owner', 'Assistant');
$area = 'staff'; $active = 'filming'; $pageTitle = 'Filming queue';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $fid = (int)post('id');
    $status = in_array(post('rec'), ['Requested', 'Recording', 'Editing', 'Ready'], true) ? post('rec') : 'Requested';
    $link = post('link');
    if ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL)) {
        flash('The video link must be a full web address starting with https://', 'bad');
        redirect(url('staff/filming.php'));
    }
    $send = post('send') === '1';
    if ($send && ($status !== 'Ready' || $link === '')) {
        flash('Add the video link and mark it Ready before sending it to the customer.', 'bad');
        redirect(url('staff/filming.php'));
    }
    q("UPDATE Filming SET RecordingStatus = ?, VideoLink = NULLIF(?, ''),
              DeliveryStatus = IF(?, 'Sent', DeliveryStatus) WHERE FilmingID = ?", [$status, $link, $send ? 1 : 0, $fid]);
    flash($send ? 'Video link sent. It now shows in the customer\'s My Lesson Videos.' : 'Filming record updated.');
    redirect(url('staff/filming.php'));
}

$queue = rows("SELECT f.*, l.LessonDate, l.StartTime, l.LessonType, s.Customers, s.Instructor
                 FROM Filming f JOIN Lesson l ON l.LessonID = f.LessonID JOIN vw_daily_schedule s ON s.LessonID = l.LessonID
                WHERE f.DeliveryStatus <> 'Delivered' AND l.LessonDate <= CURDATE() + INTERVAL 1 DAY
                ORDER BY l.LessonDate DESC, l.StartTime DESC");
$counts = rows("SELECT DeliveryStatus, COUNT(*) AS n FROM Filming GROUP BY DeliveryStatus");
include __DIR__ . '/../includes/app_header.php';
?>
<div class="app-title">
  <div><p class="eyebrow">Process 6.0 · Manage lesson filming</p><h1>Filming queue</h1></div>
  <div class="legend"><?php foreach ($counts as $c): ?><span><?= pill($c['DeliveryStatus']) ?> <?= (int)$c['n'] ?></span><?php endforeach; ?></div>
</div>
<div class="card">
  <div class="card-head"><h3>Videos still to deliver</h3><span class="meta">Today, tomorrow and earlier lessons not yet delivered</span></div>
  <?php if (!$queue): ?><p class="empty">Every requested video has been delivered.</p><?php else: ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Lesson</th><th>Customers</th><th>Recording</th><th>Video link</th><th>Delivery</th><th></th></tr></thead>
    <tbody><?php foreach ($queue as $f): ?>
      <tr><td><b><?= h(dshort($f['LessonDate'])) ?></b> · <?= h(t12($f['StartTime'])) ?><br><span class="small muted"><?= h($f['LessonType']) ?> · <?= h(strtok((string)$f['Instructor'], ' ')) ?></span></td>
        <td class="small"><?= h($f['Customers']) ?></td>
        <td colspan="2"><form method="post" class="inline-form" id="f<?= (int)$f['FilmingID'] ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['FilmingID'] ?>">
          <select name="rec" aria-label="Recording status"><?php foreach (['Requested', 'Recording', 'Editing', 'Ready'] as $s): ?><option<?= sel($s, $f['RecordingStatus']) ?>><?= $s ?></option><?php endforeach; ?></select>
          <input type="url" name="link" value="<?= h($f['VideoLink']) ?>" placeholder="https://videos…" style="width:14rem" aria-label="Video link">
          <button class="btn btn-line btn-xs">Save</button></form></td>
        <td><?= pill($f['DeliveryStatus']) ?></td>
        <td><?php if ($f['DeliveryStatus'] === 'Not sent'): ?><button class="btn btn-red btn-xs" form="f<?= (int)$f['FilmingID'] ?>" name="send" value="1">Send link</button><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>

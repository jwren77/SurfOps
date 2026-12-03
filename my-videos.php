<?php
// My Lesson Videos (Process 6.0): customers pick up the video link for each filmed lesson.
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';
$pageTitle = 'My lesson videos';
$active = 'videos';
$find = strtolower(get('find'));
$customer = $find ? row('SELECT CustomerID, CustomerName FROM Customer WHERE Email = ?', [$find]) : null;
$videos = $customer ? rows("SELECT l.LessonDate, l.StartTime, l.LessonType, f.RecordingStatus, f.VideoLink, f.DeliveryStatus,
                                   s.Instructor
                              FROM Reservation r
                              JOIN Lesson l  ON l.LessonID = r.LessonID
                              JOIN Filming f ON f.LessonID = l.LessonID
                              LEFT JOIN vw_daily_schedule s ON s.LessonID = l.LessonID
                             WHERE r.CustomerID = ? AND r.FilmingRequested = 1
                             ORDER BY l.LessonDate DESC, l.StartTime DESC", [$customer['CustomerID']]) : [];
// Once a customer opens a link that was sent to them, the video counts as delivered
if ($customer) {
    q("UPDATE Filming f SET f.DeliveryStatus = 'Delivered', f.DeliveredAt = NOW()
        WHERE f.DeliveryStatus = 'Sent' AND f.RecordingStatus = 'Ready'
          AND f.LessonID IN (SELECT r.LessonID FROM Reservation r WHERE r.CustomerID = ? AND r.FilmingRequested = 1)", [$customer['CustomerID']]);
}
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-head">
  <div class="wrap">
    <p class="eyebrow">My lesson videos</p>
    <h1><?= $customer ? 'Your rides, ' . h(strtok($customer['CustomerName'], ' ')) : 'Watch your first wave again' ?></h1>
    <p>We film every lesson that asks for it and post the link here, usually the same evening.</p>
  </div>
</section>
<section class="section" style="padding-top:2rem">
  <div class="wrap">
    <form method="get" class="lookup" style="margin-bottom:2rem">
      <label for="find">Email you booked with</label>
      <div class="lookup-row"><input id="find" name="find" type="email" value="<?= h($find) ?>" placeholder="you@example.com"><button class="btn btn-navy">Show my videos</button></div>
    </form>
    <?php if ($find && !$customer): ?>
      <p class="empty">No customer account uses <?= h($find) ?>. Try the email on your confirmation.</p>
    <?php elseif ($customer && !$videos): ?>
      <p class="empty">No filmed lessons yet. Add filming when you <a href="<?= url('book.php?email=' . urlencode($find)) ?>">book your next lesson</a>.</p>
    <?php elseif ($videos): ?>
      <div class="videos">
        <?php foreach ($videos as $i => $vd): $ready = $vd['VideoLink'] && $vd['RecordingStatus'] === 'Ready'; ?>
        <article class="video-card">
          <div class="video-thumb"><?= art_video($i) ?><?php if ($ready): ?><span class="play" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 20 20"><path d="M6 3l11 7-11 7z" fill="#12354a"/></svg></span><?php endif; ?></div>
          <div class="b">
            <h3 style="font-size:1.05rem;margin:0"><?= h(dshort($vd['LessonDate'])) ?> · <?= h(t12($vd['StartTime'])) ?></h3>
            <p class="small muted" style="margin:.2rem 0 .7rem"><?= h($vd['LessonType']) ?> lesson<?= $vd['Instructor'] ? ' with ' . h(strtok($vd['Instructor'], ' ')) : '' ?></p>
            <?php if ($ready): ?>
              <a class="btn btn-red btn-sm" href="<?= h($vd['VideoLink']) ?>" target="_blank" rel="noopener">Watch / Download</a>
              <span class="small muted" style="margin-left:.4rem">Link expires in 30 days</span>
            <?php else: ?>
              <?= pill($vd['RecordingStatus'] === 'Editing' ? 'Editing' : ($vd['LessonDate'] > date('Y-m-d') ? 'Requested' : 'Recording')) ?>
              <span class="small muted" style="margin-left:.4rem">We'll post it here when it's ready.</span>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>

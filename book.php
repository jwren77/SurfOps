<?php
// Online lesson request form (Figure 2.4). Process 2.0 Manage Lesson Reservations,
// with instructor choice or "assign me the best available" (Process 3.0).
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/booking.php';
$pageTitle = 'Book a lesson';
$staffBanner = user() && in_array(role(), ['Owner', 'Assistant'], true);

// ---------- confirmation screen ----------
if ($ref = get('done')) {
    $b = row("SELECT r.*, c.CustomerName, c.Email, l.LessonDate, l.StartTime, l.EndTime, l.LessonType,
                     (SELECT i.InstructorName FROM Lesson_Assignment la JOIN Instructor i ON i.InstructorID = la.InstructorID
                       WHERE la.LessonID = l.LessonID AND la.AssignmentStatus <> 'Declined' LIMIT 1) AS InstructorName,
                     c.CustomerID,
                     (SELECT GROUP_CONCAT(p.ParticipantName SEPARATOR ', ') FROM Lesson_Participant lp
                        JOIN Participant p ON p.ParticipantID = lp.ParticipantID WHERE lp.ReservationID = r.ReservationID) AS Surfers
                FROM Reservation r JOIN Customer c ON c.CustomerID = r.CustomerID JOIN Lesson l ON l.LessonID = r.LessonID
               WHERE r.FareHarborRef = ?", [$ref]);
    if (!$b) redirect(url('book.php'));
    include __DIR__ . '/includes/public_header.php'; ?>
    <section class="confirm-hero wrap">
      <svg class="seal" viewBox="0 0 84 84" aria-hidden="true"><circle cx="42" cy="42" r="40" fill="#ff5d4a"/><circle cx="42" cy="42" r="33" fill="none" stroke="#fff" stroke-width="2" stroke-dasharray="3 5"/><path d="M27 43l10 10 20-22" stroke="#fff" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <p class="eyebrow">Mahalo, <?= h(strtok($b['CustomerName'], ' ')) ?></p>
      <h1>You're on the schedule.</h1>
      <p class="muted">A confirmation is on its way to <?= h($b['Email']) ?>.</p>
    </section>
    <div class="wrap">
      <div class="ticket">
        <div class="ticket-top"><b><?= h($b['LessonType']) ?> lesson</b><span>FareHarbor ref <strong><?= h($b['FareHarborRef']) ?></strong></span></div>
        <dl>
          <dt>Date</dt><dd><?= h(dlong($b['LessonDate'])) ?></dd>
          <dt>Time</dt><dd><?= h(t12($b['StartTime'])) ?> to <?= h(t12($b['EndTime'])) ?></dd>
          <dt>Surfers</dt><dd><?= h($b['Surfers']) ?></dd>
          <dt>Instructor</dt><dd><?= h($b['InstructorName'] ?? 'Being assigned') ?> <span class="small muted">· we'll confirm your instructor shortly</span></dd>
          <dt>Boards</dt><dd>Held for your group and sized at check-in</dd>
          <dt>Lesson video</dt><dd><?= $b['FilmingRequested'] ? 'Included · link arrives in My Lesson Videos' : 'Not requested' ?></dd>
          <?php if ($b['LoyaltyDiscount'] > 0): ?><dt>Punch card</dt><dd>Free lesson applied · −<?= money($b['LoyaltyDiscount']) ?></dd><?php endif; ?>
          <dt>Total</dt><dd><b><?= money($b['TotalPrice']) ?></b> <span class="small muted">· paid in FareHarbor</span></dd>
        </dl>
      </div>
      <?php $ls = loyalty_status((int)$b['CustomerID']); ?>
      <div class="loyal-card" style="max-width:640px;margin:0 auto 2rem">
        <div><b>Your punch card</b><span><?= $ls['next_free'] ? 'Your next lesson booking includes one free surfer.' : $ls['left'] . ' more lesson' . ($ls['left'] === 1 ? '' : 's') . ' until one surfer surfs free.' ?></span></div>
        <?= punch_card($ls) ?>
      </div>
      <p style="text-align:center;margin-bottom:3rem">
        <a class="btn btn-navy" href="<?= url('my-bookings.php?find=' . urlencode($b['Email'])) ?>">View my bookings</a>
        <?php if ($staffBanner): ?><a class="btn btn-line" href="<?= url('staff/index.php?date=' . $b['LessonDate']) ?>">Back to today's schedule</a><?php endif; ?>
      </p>
    </div>
    <?php include __DIR__ . '/includes/public_footer.php';
    exit;
}

// ---------- form values (from GET, a returning customer, or a failed POST) ----------
$today = date('Y-m-d');
$v = [
    'date' => get('date', $today), 'time' => get('time'), 'type' => lesson_type(get('type')),
    'instructor' => 'best', 'name' => '', 'email' => strtolower(get('email')), 'phone' => '', 'residency' => 'Visitor',
    'source' => '', 'filming' => 1, 'method' => $staffBanner ? 'Phone' : 'Online',
    'p' => [['name' => '', 'ft' => '', 'in' => '', 'w' => '', 't' => '0']],
];
$n = max(1, min(4, (int)get('surfers', 1)));
for ($i = 1; $i < $n; $i++) $v['p'][] = ['name' => '', 'ft' => '', 'in' => '', 'w' => '', 't' => '0'];
$errors = [];
$welcome = null;
$loyal = null;

if ($v['email'] && ($c = row('SELECT * FROM Customer WHERE Email = ?', [$v['email']]))) {
    $welcome = strtok($c['CustomerName'], ' ');
    $loyal = loyalty_status((int)$c['CustomerID']);
    $v['name'] = $c['CustomerName']; $v['phone'] = $c['Phone'] ?? ''; $v['residency'] = $c['Residency'];
    $v['source'] = $c['HotelID'] ? 'hotel:' . $c['HotelID'] : $c['ReferralSource'];
    $saved = rows('SELECT ParticipantName, HeightIn, WeightLb, TimesSurfed FROM Participant WHERE CustomerID = ? ORDER BY ParticipantID LIMIT 4', [$c['CustomerID']]);
    if ($saved) {
        $v['p'] = array_map(fn($p) => ['name' => $p['ParticipantName'], 'ft' => intdiv($p['HeightIn'], 12), 'in' => $p['HeightIn'] % 12,
            'w' => $p['WeightLb'], 't' => $p['TimesSurfed']], array_slice($saved, 0, max($n, 1)));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $v['date'] = post('date'); $v['time'] = post('time'); $v['type'] = lesson_type(post('type'));
    $v['instructor'] = post('instructor', 'best'); $v['name'] = post('name'); $v['email'] = strtolower(post('email'));
    $v['phone'] = post('phone'); $v['residency'] = post('residency') === 'Resident' ? 'Resident' : 'Visitor';
    $v['source'] = post('source'); $v['filming'] = post('filming') ? 1 : 0;
    $v['method'] = $staffBanner && in_array(post('method'), ['Phone', 'Walk-in', 'Hotel desk', 'Online'], true) ? post('method') : 'Online';
    $v['p'] = [];
    $names = (array)post('p_name', []);
    foreach ($names as $i => $nm) {
        $v['p'][] = ['name' => trim($nm), 'ft' => trim($_POST['p_ft'][$i] ?? ''), 'in' => trim($_POST['p_in'][$i] ?? ''),
            'w' => trim($_POST['p_w'][$i] ?? ''), 't' => trim($_POST['p_t'][$i] ?? '0')];
    }

    // Validate before saving (rejects incomplete or wrongly formatted entries)
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v['date']) || $v['date'] < $today) $errors['date'] = 'Choose a date from today on.';
    if (!in_array($v['time'] . ':00', SLOT_TIMES, true)) $errors['time'] = 'Pick a lesson time.';
    if ($v['name'] === '') $errors['name'] = 'Enter the name for the booking.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email so we can send your confirmation.';
    if (!preg_match('/^[0-9+().\-\s]{7,20}$/', $v['phone'])) $errors['phone'] = 'Enter a mobile number so your instructor can reach you.';
    $cap = LESSON_CAP[$v['type']];
    if (count($v['p']) < 1 || count($v['p']) > $cap) $errors['p'] = "A {$v['type']} lesson takes 1 to $cap surfers.";
    $seen = [];
    $parts = [];
    foreach ($v['p'] as $i => $p) {
        $h = (int)$p['ft'] * 12 + (int)$p['in'];
        if ($p['name'] === '' || $h < 36 || $h > 90 || (int)$p['w'] < 30 || (int)$p['w'] > 400) {
            $errors['p'] = 'Give each surfer a name, height and weight so we can size their board.';
        }
        if (isset($seen[strtolower($p['name'])])) $errors['p'] = 'Each surfer needs a different name.';
        if ($v['type'] === 'Keiki' && $h > 66) $errors['p'] = 'Keiki lessons are for kids ages 5 to 12. Book adults into a group or private lesson.';
        $seen[strtolower($p['name'])] = true;
        $parts[] = ['name' => $p['name'], 'height' => $h, 'weight' => (int)$p['w'], 'times' => max(0, min(99, (int)$p['t']))];
    }

    if (!$errors) {
        $hotel = null; $source = 'Online';
        if (str_starts_with($v['source'], 'hotel:')) { $hotel = (int)substr($v['source'], 6); $source = 'Hotel'; }
        elseif (in_array($v['source'], ['Online', 'Friend', 'Walk-in'], true)) $source = $v['source'];
        $res = create_booking([
            'date' => $v['date'], 'time' => $v['time'] . ':00', 'type' => $v['type'], 'instructor' => $v['instructor'],
            'participants' => $parts, 'filming' => $v['filming'], 'method' => $v['method'],
            'customer' => ['name' => $v['name'], 'email' => $v['email'], 'phone' => $v['phone'],
                           'residency' => $v['residency'], 'source' => $source, 'hotel' => $hotel],
        ]);
        if ($res['ok']) redirect(url('book.php?done=' . urlencode($res['ref'])));
        $errors['save'] = $res['error'];
    }
}

$hotels = rows('SELECT HotelID, HotelName FROM Hotel ORDER BY HotelName');
$slots = slot_availability($v['date'] >= $today ? $v['date'] : $today, $v['type'], count($v['p']));
$cur = null;
foreach ($slots as $s) if (substr($s['time'], 0, 5) === $v['time']) $cur = $s;
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-head" style="padding-bottom:0;border:0">
  <div class="wrap head-row">
    <div><p class="eyebrow">South Shore Surf Co. · Waikīkī</p><h1 style="margin:0">Book a lesson</h1></div>
    <div class="steps-chips" aria-hidden="true"><span class="done" data-step="1">1 Time</span><span data-step="2">2 Surfers</span><span data-step="3">3 Instructor</span><span data-step="4">4 Confirm</span></div>
  </div>
</section>
<div class="wrap">
  <?php if ($welcome): ?>
    <div class="notice"><b>Welcome back, <?= h($welcome) ?>.</b> Your details and surfer profiles are saved from your last visit, so this booking takes less than a minute.</div>
    <?php if ($loyal && $loyal['bookings'] > 0): ?>
    <div class="loyal-card">
      <div><b><?= $loyal['next_free'] ? 'This booking earns a free lesson!' : 'Your punch card' ?></b>
        <span><?= $loyal['next_free'] ? 'It is your ' . LOYALTY_EVERY . 'th booking, so one surfer is free. We took it off your total.' : $loyal['left'] . ' more lesson' . ($loyal['left'] === 1 ? '' : 's') . ' until one surfer surfs free.' ?></span></div>
      <?= punch_card($loyal) ?>
    </div>
    <?php endif; ?>
  <?php else: ?>
    <div class="notice">Pick a time, tell us who is surfing, and choose your instructor. Payment is completed in FareHarbor.</div>
  <?php endif; ?>
  <?php if ($errors): ?>
    <div class="flash flash-bad" role="alert"><?= isset($errors['save']) ? $errors['save'] : 'Please fix the highlighted fields:' ?>
      <?php if (!isset($errors['save'])): ?><ul style="margin:.4rem 0 0 1.1rem;padding:0"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
  <?php endif; ?>

  <form method="post" id="bookForm" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="time" id="f-time" value="<?= h($v['time']) ?>">
    <div class="book-grid">
      <div class="book-col">
        <div class="card">
          <div class="step-title"><i>1</i><h3>Pick a date and time</h3></div>
          <div class="row" style="grid-template-columns:1fr 1fr">
            <div class="field"><label for="f-date">Date</label><input type="date" id="f-date" name="date" min="<?= $today ?>" value="<?= h($v['date']) ?>" class="<?= isset($errors['date']) ? 'invalid' : '' ?>"></div>
            <div class="field"><label for="f-type">Lesson</label>
              <select id="f-type" name="type"><option value="Group"<?= sel('Group', $v['type']) ?>>Group · $85</option><option value="Private"<?= sel('Private', $v['type']) ?>>Private · $185</option><option value="Keiki"<?= sel('Keiki', $v['type']) ?>>Keiki kids (5-12) · $65</option></select></div>
          </div>
          <label>Start time</label>
          <div class="time-chips" id="timeChips">
            <?php foreach ($slots as $s): $t = substr($s['time'], 0, 5); ?>
              <button type="button" data-time="<?= $t ?>" class="<?= $t === $v['time'] ? 'on' : '' ?>"<?= $s['available'] ? '' : ' disabled' ?>><?= h($s['label']) ?></button>
            <?php endforeach; ?>
          </div>
          <p class="hint">Struck-through times are full. Only times with a free instructor and boards are shown as open.</p>
          <?php if (isset($errors['time'])): ?><p class="hint" style="color:var(--bad)"><?= h($errors['time']) ?></p><?php endif; ?>
        </div>

        <div class="card">
          <div class="step-title"><i>2</i><h3>Who is surfing?</h3></div>
          <div id="surfers">
            <?php foreach ($v['p'] as $i => $p): ?>
            <div class="surfer">
              <?php if ($i > 0): ?><button type="button" class="remove" aria-label="Remove surfer">×</button><?php endif; ?>
              <div class="field"><label>Name</label><input type="text" name="p_name[]" value="<?= h($p['name']) ?>" placeholder="First name"></div>
              <div class="row">
                <div><label>Height</label><div class="row" style="grid-template-columns:1fr 1fr;gap:.4rem">
                  <input type="number" name="p_ft[]" min="3" max="7" value="<?= h($p['ft']) ?>" placeholder="ft" aria-label="Height in feet">
                  <input type="number" name="p_in[]" min="0" max="11" value="<?= h($p['in']) ?>" placeholder="in" aria-label="Height, extra inches"></div></div>
                <div><label>Weight (lb)</label><input type="number" name="p_w[]" min="30" max="400" value="<?= h($p['w']) ?>" placeholder="lb"></div>
              </div>
              <div class="field" style="margin:.6rem 0 0"><label>Times surfed before</label>
                <select name="p_t[]"><?php foreach ([0 => 'Never, first time', 1 => 'Once', 2 => '2 to 4 times', 5 => '5 or more'] as $tv => $tl): ?><option value="<?= $tv ?>"<?= sel($tv, $p['t']) ?>><?= $tl ?></option><?php endforeach; ?></select></div>
            </div>
            <?php endforeach; ?>
          </div>
          <button type="button" class="btn btn-line btn-sm" id="addSurfer">+ Add another surfer</button>
          <p class="hint">Height and weight help us choose the right board before you arrive. Keiki lessons are for kids ages 5 to 12; a parent stays on the beach.</p>
          <?php if (isset($errors['p'])): ?><p class="hint" style="color:var(--bad)"><?= h($errors['p']) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="book-col">
        <div class="card">
          <div class="step-title"><i>3</i><h3>Choose your instructor</h3></div>
          <div class="instr-list" id="instrList">
            <?php if ($cur): foreach ($cur['instructors'] as $ins): ?>
              <label class="instr"><span class="av"><?= h(mb_substr($ins['name'], 0, 1)) ?></span>
                <span><b><?= h(strtok($ins['name'], ' ')) ?></b><span><?= h($ins['note']) ?> · <?= h($ins['specialty']) ?></span></span>
                <input type="radio" name="instructor" value="<?= (int)$ins['id'] ?>"<?= chk($ins['id'], $v['instructor']) ?>></label>
            <?php endforeach; else: ?>
              <p class="empty small">Pick a time to see which instructors are free.</p>
            <?php endif; ?>
          </div>
          <label class="instr best" style="margin-top:.6rem"><span class="av">★</span>
            <span><b>Assign me the best available</b><span>We offer the lesson to instructors in priority order.</span></span>
            <input type="radio" name="instructor" value="best"<?= chk('best', $v['instructor']) ?>></label>
          <p class="hint">The list shows only instructors with no lesson at this time.</p>
        </div>

        <div class="card">
          <div class="step-title"><i>4</i><h3>Your contact details</h3></div>
          <div class="field"><label for="f-name">Name for the booking</label><input id="f-name" type="text" name="name" value="<?= h($v['name']) ?>" autocomplete="name" class="<?= isset($errors['name']) ? 'invalid' : '' ?>"></div>
          <div class="field"><label for="f-email">Email</label><input id="f-email" type="email" name="email" value="<?= h($v['email']) ?>" autocomplete="email" class="<?= isset($errors['email']) ? 'invalid' : '' ?>"></div>
          <div class="field"><label for="f-phone">Mobile phone</label><input id="f-phone" type="tel" name="phone" value="<?= h($v['phone']) ?>" autocomplete="tel" class="<?= isset($errors['phone']) ? 'invalid' : '' ?>"></div>
          <div class="field"><span class="sr-only">Visiting or local</span>
            <div class="toggle">
              <input type="radio" name="residency" id="b-vis" value="Visitor"<?= chk('Visitor', $v['residency']) ?>><label for="b-vis">Visiting</label>
              <input type="radio" name="residency" id="b-res" value="Resident"<?= chk('Resident', $v['residency']) ?>><label for="b-res">I live here</label>
            </div></div>
          <div class="field"><label for="f-src">How did you hear about us?</label>
            <select id="f-src" name="source"><option value="">Choose one</option>
              <optgroup label="Hotel concierge"><?php foreach ($hotels as $ht): ?><option value="hotel:<?= (int)$ht['HotelID'] ?>"<?= sel('hotel:' . $ht['HotelID'], $v['source']) ?>><?= h($ht['HotelName']) ?></option><?php endforeach; ?></optgroup>
              <optgroup label="Other"><option value="Online"<?= sel('Online', $v['source']) ?>>Online</option><option value="Friend"<?= sel('Friend', $v['source']) ?>>A friend</option><option value="Walk-in"<?= sel('Walk-in', $v['source']) ?>>Walked by our stand</option></optgroup>
            </select></div>
          <label class="checkline"><input type="checkbox" name="filming" value="1"<?= $v['filming'] ? ' checked' : '' ?>> Film my lesson (included)</label>
          <?php if ($staffBanner): ?>
            <div class="field" style="margin-top:.9rem"><label for="f-method">Booking taken by</label>
              <select id="f-method" name="method"><?php foreach (['Phone', 'Walk-in', 'Hotel desk', 'Online'] as $m): ?><option<?= sel($m, $v['method']) ?>><?= $m ?></option><?php endforeach; ?></select></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="book-col">
        <aside class="summary" aria-live="polite">
          <h3>Your lesson</h3>
          <dl>
            <dt id="s-type"><?= h($v['type']) ?> lesson × <?= count($v['p']) ?></dt><dd id="s-price" class="num"><?= money(LESSON_PRICE[$v['type']] * count($v['p'])) ?></dd>
            <dt>Date</dt><dd id="s-date"><?= h(dshort($v['date'])) ?><?= $v['time'] ? ' · ' . h(t12($v['time'])) : '' ?></dd>
            <dt>Instructor</dt><dd id="s-instr">Best available</dd>
            <dt>Boards</dt><dd>Held for you</dd>
            <dt>Lesson video</dt><dd id="s-video"><?= $v['filming'] ? 'Included' : 'Not requested' ?></dd>
            <dt>Certificate</dt><dd>Included</dd>
            <?php $free = $loyal && $loyal['next_free'] ? LESSON_PRICE[$v['type']] : 0; ?>
            <?php if ($free): ?><dt>Punch card · 1 surfer free</dt><dd id="s-loyal" class="num">−<?= money($free) ?></dd><?php endif; ?>
            <div class="total" style="display:contents"><dt>Total</dt><dd id="s-total" class="num"><?= money(LESSON_PRICE[$v['type']] * count($v['p']) - $free) ?></dd></div>
          </dl>
          <button class="btn btn-red btn-block" type="submit">Confirm and pay in FareHarbor</button>
          <p class="fine">Payment stays in FareHarbor. SurfOps never stores card details.</p>
        </aside>
        <div class="after">
          <h3 style="font-size:1.05rem">After you confirm</h3>
          <ul><li>Confirmation sent to your email</li><li>Your instructor is notified</li><li>Boards are held for your group</li><li>Video and certificate arrive after your lesson</li></ul>
        </div>
      </div>
    </div>
  </form>
  <div style="height:3rem"></div>
</div>
<script>window.SURFOPS = { api: "<?= url('api/slots.php') ?>", prices: <?= json_encode(LESSON_PRICE) ?>, caps: <?= json_encode(LESSON_CAP) ?>, loyaltyFree: <?= $loyal && $loyal['next_free'] ? 'true' : 'false' ?> };</script>
<?php include __DIR__ . '/includes/public_footer.php'; ?>

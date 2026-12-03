<?php
// Customer and partner homepage (Figure 2.3). Process 1.0 (join / lead capture) and 2.0 (start a booking).
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/booking.php';
$pageTitle = 'Surf lessons and board rentals on Waikīkī Beach';

$hotels = rows('SELECT HotelID, HotelName FROM Hotel ORDER BY HotelName');
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$showDate = date('H') >= 15 ? $tomorrow : $today;   // after the last lesson starts, show tomorrow
$slots = slot_availability($showDate, 'Group', 1);
$boardCount = (int)val("SELECT COUNT(*) FROM Surfboard WHERE BoardCondition <> 'Retired'");
$instrCount = (int)val('SELECT COUNT(*) FROM Instructor WHERE IsActive = 1');
$joined = $_SESSION['joined'] ?? null; unset($_SESSION['joined']);

$slotNotes = [
    '07:00:00' => 'Dawn patrol. Glassy water and the quietest beach of the day.',
    '09:00:00' => 'Our most popular group time, with the sun behind you.',
    '11:00:00' => 'Warm water and steady sets for families.',
    '13:00:00' => 'Afternoon trade winds. Good for a second session.',
    '15:00:00' => 'Golden hour finish. Ideal for lesson videos.',
];
include __DIR__ . '/includes/public_header.php';
?>
<section class="hero-photo grain">
  <div class="panels" aria-hidden="true">
    <div class="duo"><img src="<?= url('assets/img/photo-hero.jpg') ?>" alt=""></div>
  </div>
  <div class="wrap">
    <div>
      <p class="eyebrow">Waikīkī Beach · Honolulu</p>
      <h1>Your next wave starts here.</h1>
      <p class="lede">Professional surf instruction and board rentals on Waikīkī Beach.</p>
      <div class="actions">
        <a class="btn btn-red" href="<?= url('book.php') ?>">Book a Lesson</a>
        <a class="btn btn-light" href="<?= url('open-times.php#rentals') ?>">Rent a Board</a>
      </div>
    </div>
    <div class="join-card" id="join">
      <?php if ($joined): ?>
        <p class="eyebrow">Welcome to the ʻohana</p>
        <h2>Aloha, <?= h($joined['name']) ?>.</h2>
        <p>Your details are saved, so booking takes seconds next time. Here is your welcome discount:</p>
        <p style="font:700 2rem/1 var(--serif);color:var(--terra);margin:.2rem 0 .4rem"><?= h($joined['code']) ?></p>
        <p class="small muted"><?= (int)$joined['pct'] ?>% off your first lesson. Enter it at checkout in FareHarbor.</p>
        <a class="btn btn-navy btn-block" href="<?= url('book.php?email=' . urlencode($joined['email'])) ?>">Book my first lesson</a>
      <?php else: ?>
        <h2>Join the ʻohana</h2>
        <p class="small muted">Sign up once and booking takes seconds next time. New members get a welcome discount.</p>
        <form method="post" action="<?= url('join.php') ?>" novalidate data-validate>
          <?= csrf_field() ?>
          <div class="field"><label for="j-name">Your name</label><input id="j-name" name="name" type="text" required autocomplete="name"></div>
          <div class="field"><label for="j-email">Email address</label><input id="j-email" name="email" type="email" required autocomplete="email"></div>
          <div class="field">
            <span class="sr-only">Visiting or local</span>
            <div class="toggle">
              <input type="radio" name="residency" id="j-vis" value="Visitor" checked><label for="j-vis">Visiting</label>
              <input type="radio" name="residency" id="j-res" value="Resident"><label for="j-res">I live here</label>
            </div>
          </div>
          <div class="field"><label for="j-src">Hotel or how you heard about us</label>
            <select id="j-src" name="source">
              <option value="">Choose one</option>
              <optgroup label="Partner hotels">
                <?php foreach ($hotels as $ht): ?><option value="hotel:<?= (int)$ht['HotelID'] ?>"><?= h($ht['HotelName']) ?></option><?php endforeach; ?>
              </optgroup>
              <optgroup label="Other">
                <option value="Online">Found you online</option>
                <option value="Friend">A friend told me</option>
                <option value="Walk-in">Walked by the beach stand</option>
              </optgroup>
            </select>
          </div>
          <button class="btn btn-red btn-block" type="submit">Join the ʻohana</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="quickbar">
  <form class="wrap" method="get" action="<?= url('open-times.php') ?>">
    <div><label for="q-date">Lesson date</label><input id="q-date" type="date" name="date" min="<?= $today ?>" value="<?= $showDate ?>"></div>
    <div><label for="q-type">Lesson</label>
      <select id="q-type" name="type"><option value="Group">Group lesson (up to 4)</option><option value="Private">Private lesson</option></select></div>
    <div><label for="q-n">Number of surfers</label>
      <select id="q-n" name="surfers"><?php for ($i = 1; $i <= 4; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></div>
    <button class="btn btn-gold" type="submit">See available times</button>
  </form>
</div>

<section class="section">
  <div class="wrap intro">
    <div>
      <p class="eyebrow">About South Shore</p>
      <h2>Learn where modern surfing began</h2>
      <p>Waikīkī's South Shore has long, gentle rollers that made it the birthplace of modern surfing and the best place in the world to stand up for the first time. Our local instructors teach in small groups, size every board to the surfer, and film your ride so you can take it home.</p>
    </div>
    <div>
      <h3 style="font-size:1.5rem;font-weight:600">Key facts</h3>
      <ul class="keyfacts">
        <li>Two-hour lessons with a board and rash guard included</li>
        <li>No more than four surfers per instructor in a group lesson</li>
        <li><?= $boardCount ?> soft-tops and longboards, sized to your height, weight and skill</li>
        <li><?= $instrCount ?> local instructors who grew up surfing these breaks</li>
        <li>Every lesson filmed on request, with the video sent to your account</li>
      </ul>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="wrap">
    <div class="section-head">
      <p class="eyebrow">Why South Shore</p>
      <h2>The Waikīkī lesson worth coming back for</h2>
    </div>
    <div class="pillars">
      <div class="pillar"><h3>Local instructors</h3><p>Pick your instructor, or we match you with the best one free at your time.</p></div>
      <div class="pillar"><h3>One honest price</h3><p>Lesson, a board sized to you and a rash guard. No add-ons at the beach.</p></div>
      <div class="pillar"><h3>Your ride on video</h3><p>We film your lesson and send the link to your account to keep.</p></div>
      <div class="pillar"><h3>A certificate to celebrate</h3><p>Take home a certificate of completion for your first wave.</p></div>
    </div>
  </div>
</section>

<section class="section section-sand">
  <div class="wrap">
    <div class="section-head">
      <p class="eyebrow">Lessons and rentals</p>
      <h2>Choose your session</h2>
    </div>
    <div class="sessions">
      <article class="session">
        <div class="duo soft session-photo"><img src="<?= url('assets/img/photo-lessons.jpg') ?>" alt="Vintage photo of a group of surfers riding a wave below Diamond Head"></div>
        <div class="session-body">
          <div class="top"><h3>Surf Lessons</h3><span class="price">from <b>$85</b></span></div>
          <p>Group (up to 4) or private. Board, video and certificate included.</p>
          <a class="btn btn-navy btn-sm" href="<?= url('book.php') ?>">Book a lesson</a>
        </div>
      </article>
      <article class="session">
        <div class="duo soft session-photo"><img src="<?= url('assets/img/photo-boards.jpg') ?>" alt="Vintage photo of wooden longboards standing in the sand at Waikīkī"></div>
        <div class="session-body">
          <div class="top"><h3>Board Rentals</h3><span class="price">from <b>$25</b></span></div>
          <p>Longboards and soft-tops by the session. See what is on the rack right now.</p>
          <a class="btn btn-line btn-sm" href="<?= url('open-times.php#rentals') ?>">See boards</a>
        </div>
      </article>
      <article class="session steps-card card">
        <h3 style="margin-bottom:1rem">How booking works</h3>
        <ol class="steps">
          <li><div><b>Pick a time</b><span>See open times and spots left.</span></div></li>
          <li><div><b>Choose an instructor</b><span>Or let us assign the best available.</span></div></li>
          <li><div><b>Get your board</b><span>Sized to your height, weight and skill.</span></div></li>
          <li><div><b>Surf and celebrate</b><span>Video and certificate follow.</span></div></li>
        </ol>
      </article>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head">
      <p class="eyebrow"><?= $showDate === $today ? 'Today' : 'Tomorrow' ?> on the beach · <?= h(dlong($showDate)) ?></p>
      <h2>From first light to the last set</h2>
      <p>Five lessons a day, each two hours. Spots update live from our schedule.</p>
    </div>
    <div class="daystrip">
      <?php foreach ($slots as $i => $s): ?>
        <div class="slot-stop">
          <div class="dot"><?= art_sun($i) ?></div>
          <div class="time"><?= h(t12s($s['time'])) ?><small><?= date('A', strtotime($s['time'])) ?></small></div>
          <p><?= h($slotNotes[$s['time']]) ?></p>
          <?php if ($s['available']): ?>
            <a class="btn btn-line btn-xs" href="<?= url('book.php?date=' . $showDate . '&time=' . substr($s['time'], 0, 5)) ?>"><?= (int)$s['spots'] ?> spots · Book</a>
          <?php else: ?>
            <?= pill($s['reason'] === 'Past' ? 'Under way' : 'Full') ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section story grain">
  <div class="wrap story-grid">
    <div class="duo story-photo"><img src="<?= url('assets/img/photo-surfers.jpg') ?>" alt="Vintage photo of a tandem surfing pair riding a wave at Waikīkī"></div>
    <div>
      <p class="eyebrow">Our story</p>
      <h2>Surfing the breaks Hawaiians have ridden for centuries</h2>
      <p>Long before surf schools, Hawaiians rode these same South Shore breaks on hand-shaped wooden boards. We carry that tradition forward one first wave at a time.</p>
      <p class="quote">We teach the way we learned: patiently, in small groups, with respect for the ocean and for each other.</p>
      <p>Every lesson ends on the sand with your instructor, a video of your ride, and a certificate with your name on it.</p>
      <a class="btn btn-gold" href="<?= url('book.php') ?>">Start with a lesson</a>
    </div>
  </div>
</section>

<div class="section-sand">
  <div class="wrap partners">
    <span class="label">Partner hotels</span>
    <?php foreach ($hotels as $ht): ?><span><?= h($ht['HotelName']) ?></span><?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/includes/public_footer.php'; ?>

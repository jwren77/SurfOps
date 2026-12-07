<?php
// Customer and partner homepage (Figure 2.3). Process 1.0 (join / lead capture) and 2.0 (start a booking).
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/booking.php';
$pageTitle = 'Surf lessons for every age and board rentals on Waikīkī Beach';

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
<section class="hero-photo">
  <div class="panels" aria-hidden="true">
    <div class="duo"><img src="<?= url('assets/img/photo-hero.jpg') ?>" alt=""></div>
  </div>
  <div class="wrap">
    <div>
      <p class="eyebrow">Aloha! Welcome to Waikīkī</p>
      <h1>Stand up on your first wave in Waikīkī.</h1>
      <p class="lede">Surf lessons for every age and board rentals right on Kūhiō Beach. Everything you need comes in one booking.</p>
      <ul class="perks">
        <li>Local instructors who grew up on these breaks</li>
        <li>A board sized to your height and weight</li>
        <li>Video of your ride and a certificate</li>
        <li>Rentals on the sand, steps from your lesson</li>
      </ul>
      <div class="actions">
        <a class="btn btn-red" href="<?= url('book.php') ?>">Book a Lesson · from $<?= LESSON_PRICE['Keiki'] ?></a>
        <a class="btn btn-light" href="<?= url('open-times.php#rentals') ?>">Rent a Board</a>
      </div>
    </div>
    <div class="join-card" id="join">
      <?php if ($joined): ?>
        <p class="eyebrow">You're in!</p>
        <h2>Aloha, <?= h($joined['name']) ?>.</h2>
        <p>Your details are saved, so booking takes seconds. Here is your welcome code:</p>
        <p class="code"><?= h($joined['code']) ?></p>
        <p class="small muted"><?= (int)$joined['pct'] ?>% off your first lesson. Your punch card starts with your first booking.</p>
        <a class="btn btn-red btn-block" href="<?= url('book.php?email=' . urlencode($joined['email'])) ?>">Book my first lesson</a>
      <?php else: ?>
        <div class="offer"><b>10% off</b><span>your first lesson when you sign up. It's free.</span></div>
        <ul class="join-perks">
          <li>Punch card: every <?= LOYALTY_EVERY ?>th lesson, one surfer is free</li>
          <li>Your details and board sizes saved for next time</li>
          <li>All your lesson videos in one place</li>
        </ul>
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
          <button class="btn btn-red btn-block" type="submit">Sign up and get 10% off</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <svg class="hero-wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40 C180 80 360 0 540 30 C720 60 900 70 1080 36 C1260 4 1350 20 1440 34 V80 H0Z"/></svg>
</section>

<div class="quickbar">
  <form class="wrap" method="get" action="<?= url('open-times.php') ?>">
    <div><label for="q-date">Lesson date</label><input id="q-date" type="date" name="date" min="<?= $today ?>" value="<?= $showDate ?>"></div>
    <div><label for="q-type">Lesson</label>
      <select id="q-type" name="type"><?php foreach (LESSON_LABEL as $k => $lbl): ?><option value="<?= $k ?>"><?= h($lbl) ?></option><?php endforeach; ?></select></div>
    <div><label for="q-n">Number of surfers</label>
      <select id="q-n" name="surfers"><?php for ($i = 1; $i <= 4; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></div>
    <button class="btn btn-gold" type="submit">See available times</button>
  </form>
</div>

<section class="section">
  <div class="wrap">
    <div class="section-head center">
      <p class="eyebrow">Why South Shore</p>
      <h2>Everything you need, in one booking</h2>
      <p>Other stands rent you a board. We get you standing up, and send you home with the video to prove it.</p>
    </div>
    <div class="values">
      <div class="value v1"><span class="ic" aria-hidden="true">🤙</span><h3>Local instructors</h3><p><?= $instrCount ?> instructors who grew up surfing Waikīkī. Pick yours, or we match you with the best one free.</p></div>
      <div class="value v2"><span class="ic" aria-hidden="true">🏄</span><h3>The right board</h3><p><?= $boardCount ?> soft-tops and longboards. We size yours to your height, weight and experience before you arrive.</p></div>
      <div class="value v3"><span class="ic" aria-hidden="true">🎥</span><h3>Your ride on video</h3><p>We film your lesson and send the link to your account, plus a certificate for your first wave.</p></div>
      <div class="value v4"><span class="ic" aria-hidden="true">👨‍👩‍👧</span><h3>Fun for the whole family</h3><p>Keiki lessons for kids 5 to 12, small groups of four, and private lessons for couples.</p></div>
    </div>
  </div>
</section>

<section class="section section-sand">
  <div class="wrap">
    <div class="section-head">
      <p class="eyebrow">Lessons and rentals</p>
      <h2>Choose your session</h2>
      <p>Every lesson is two hours and includes a board, rash guard, video and certificate.</p>
    </div>
    <div class="sessions four">
      <article class="session">
        <div class="duo session-photo"><img src="<?= url('assets/img/photo-lessons.jpg') ?>" alt="A group of surfers riding a wave below Diamond Head"></div>
        <div class="session-body">
          <div class="top"><h3>Group Lessons</h3><span class="price"><b>$<?= LESSON_PRICE['Group'] ?></b> /surfer</span></div>
          <p>Up to 4 surfers with one instructor. The most popular way to learn.</p>
          <a class="btn btn-red btn-sm" href="<?= url('book.php?type=Group') ?>">Book group</a>
        </div>
      </article>
      <article class="session">
        <div class="session-art keiki-art"><?= art_keiki() ?></div>
        <div class="session-body">
          <div class="top"><h3>Keiki Kids</h3><span class="price"><b>$<?= LESSON_PRICE['Keiki'] ?></b> /child</span></div>
          <p>Ages 5 to 12, up to 4 kids, with an instructor who teaches kids every day. Parents watch from the beach.</p>
          <a class="btn btn-red btn-sm" href="<?= url('book.php?type=Keiki') ?>">Book for the kids</a>
        </div>
      </article>
      <article class="session">
        <div class="duo session-photo"><img src="<?= url('assets/img/photo-surfers.jpg') ?>" alt="Two surfers riding a wave together"></div>
        <div class="session-body">
          <div class="top"><h3>Private Lessons</h3><span class="price"><b>$<?= LESSON_PRICE['Private'] ?></b> /surfer</span></div>
          <p>Your own instructor for 1 or 2 people. Great for couples and faster progress.</p>
          <a class="btn btn-red btn-sm" href="<?= url('book.php?type=Private') ?>">Book private</a>
        </div>
      </article>
      <article class="session">
        <div class="duo session-photo"><img src="<?= url('assets/img/photo-boards.jpg') ?>" alt="Longboards standing in the sand at Waikīkī"></div>
        <div class="session-body">
          <div class="top"><h3>Board Rentals</h3><span class="price">from <b>$25</b></span></div>
          <p>Longboards and soft-tops on the sand. See what is on the rack right now.</p>
          <a class="btn btn-line btn-sm" href="<?= url('open-times.php#rentals') ?>">See boards</a>
        </div>
      </article>
    </div>
  </div>
</section>

<section class="loyalty-band">
  <div class="wrap loyalty-grid">
    <div>
      <p class="eyebrow">Surf more, pay less</p>
      <h2>Every <?= LOYALTY_EVERY ?>th lesson, one surfer is free.</h2>
      <p>Your punch card fills up automatically each time you book, and the free lesson comes off your total by itself. Sign up today and your first lesson is 10% off too.</p>
      <div class="actions">
        <a class="btn btn-navy" href="#join">Sign up free</a>
        <a class="btn btn-ghost-dark" href="<?= url('my-bookings.php') ?>">Check my punch card</a>
      </div>
    </div>
    <div class="punch-demo" aria-hidden="true">
      <p class="pd-title">South Shore punch card</p>
      <?= punch_card(['stamps' => 3]) ?>
      <p class="pd-note">2 more lessons to go</p>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap how">
    <div class="section-head" style="margin:0">
      <p class="eyebrow">How booking works</p>
      <h2>Booked in about a minute</h2>
    </div>
    <ol class="steps steps-row">
      <li><div><b>Pick a time</b><span>See open times and spots left.</span></div></li>
      <li><div><b>Choose an instructor</b><span>Or let us assign the best available.</span></div></li>
      <li><div><b>Get your board</b><span>Sized to your height, weight and skill.</span></div></li>
      <li><div><b>Surf and celebrate</b><span>Video and certificate follow.</span></div></li>
    </ol>
  </div>
</section>

<section class="section section-sea">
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

<section class="section story">
  <div class="wrap story-grid">
    <div class="duo story-photo"><img src="<?= url('assets/img/photo-hero.jpg') ?>" alt="A surfer riding a Waikīkī wave below Diamond Head" style="object-position:58% 50%"></div>
    <div>
      <p class="eyebrow">Our story</p>
      <h2>Learn where modern surfing began</h2>
      <p>Waikīkī's South Shore has long, gentle rollers that made it the birthplace of modern surfing and the friendliest place in the world to stand up for the first time.</p>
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

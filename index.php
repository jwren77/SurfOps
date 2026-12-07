<?php
// Customer and partner homepage (Figure 2.3). Process 1.0 (join / lead capture) and 2.0 (start a booking).
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/booking.php';
$pageTitle = 'Ride your next wave in world-famous Waikīkī';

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
<section class="hero-sun">
  <div class="sun" aria-hidden="true"></div>
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="hello">🌺 Aloha! Welcome to Waikīkī</p>
      <h1><span class="nw">Ride your <mark>next wave</mark></span> in <span class="nw">world-famous</span> Waikīkī.</h1>
      <p class="lede">Warm water, gentle rollers and local instructors on Kūhiō Beach. First-timers, families and returning surfers all welcome.</p>
      <ul class="perks">
        <li><span>🤙</span>Local instructors who grew up on these breaks</li>
        <li><span>🏄</span>A board sized to your height and weight</li>
        <li><span>🎥</span>Video of your ride and a certificate</li>
        <li><span>🌴</span>Rentals on the sand, steps from your lesson</li>
      </ul>
      <div class="actions">
        <a class="btn btn-red btn-lg" href="<?= url('book.php') ?>">Book a Lesson</a>
        <a class="btn btn-white btn-lg" href="<?= url('open-times.php#rentals') ?>">Rent a Board</a>
      </div>
    </div>
    <div class="postcards" aria-hidden="true">
      <div class="postcard p1"><img src="<?= url('assets/img/photo-lessons.jpg') ?>" alt=""><span>Waikīkī · Lēahi</span></div>
      <div class="postcard p2"><img src="<?= url('assets/img/photo-hero.jpg') ?>" alt=""><span>Kūhiō Beach</span></div>
      <div class="sticker"><small>lessons from</small><b>$<?= LESSON_PRICE['Keiki'] ?></b></div>
    </div>
  </div>
  <form class="quickcard wrap-inner" method="get" action="<?= url('open-times.php') ?>">
    <div><label for="q-date">Lesson date</label><input id="q-date" type="date" name="date" min="<?= $today ?>" value="<?= $showDate ?>"></div>
    <div><label for="q-type">Lesson</label>
      <select id="q-type" name="type"><?php foreach (LESSON_LABEL as $k => $lbl): ?><option value="<?= $k ?>"><?= h($lbl) ?></option><?php endforeach; ?></select></div>
    <div><label for="q-n">Surfers</label>
      <select id="q-n" name="surfers"><?php for ($i = 1; $i <= 4; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></div>
    <button class="btn btn-red" type="submit">See open times</button>
  </form>
  <svg class="waves" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true">
    <path class="w1" d="M0 60 C200 100 380 20 600 50 C820 80 980 110 1200 70 C1320 48 1390 52 1440 60 V140 H0Z"/>
    <path class="w2" d="M0 90 C220 60 420 120 640 96 C860 72 1040 60 1240 92 C1340 108 1400 104 1440 98 V140 H0Z"/>
  </svg>
</section>

<section class="join-band" id="join">
  <div class="wrap join-grid">
    <?php if ($joined): ?>
      <div class="join-copy">
        <p class="kicker">You're in, <?= h($joined['name']) ?>!</p>
        <h2>Your code: <span class="code"><?= h($joined['code']) ?></span></h2>
        <p><?= (int)$joined['pct'] ?>% off your first lesson. Your details are saved and your punch card starts with your first booking.</p>
      </div>
      <a class="btn btn-sun btn-lg" href="<?= url('book.php?email=' . urlencode($joined['email'])) ?>">Book my first lesson</a>
    <?php else: ?>
      <div class="join-copy">
        <p class="kicker">Sign up free</p>
        <h2><span class="big">10% off</span> your first lesson</h2>
        <ul class="join-perks">
          <li>Punch card: every <?= LOYALTY_EVERY ?>th lesson, one surfer is free</li>
          <li>Your details and board sizes saved</li>
          <li>All your lesson videos in one place</li>
        </ul>
      </div>
      <form class="join-form" method="post" action="<?= url('join.php') ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="field"><label for="j-name">Your name</label><input id="j-name" name="name" type="text" required autocomplete="name"></div>
        <div class="field"><label for="j-email">Email address</label><input id="j-email" name="email" type="email" required autocomplete="email"></div>
        <div class="field"><span class="sr-only">Visiting or local</span>
          <div class="toggle">
            <input type="radio" name="residency" id="j-vis" value="Visitor" checked><label for="j-vis">Visiting</label>
            <input type="radio" name="residency" id="j-res" value="Resident"><label for="j-res">I live here</label>
          </div></div>
        <div class="field"><label for="j-src">Hotel or how you heard about us</label>
          <select id="j-src" name="source">
            <option value="">Choose one</option>
            <optgroup label="Partner hotels"><?php foreach ($hotels as $ht): ?><option value="hotel:<?= (int)$ht['HotelID'] ?>"><?= h($ht['HotelName']) ?></option><?php endforeach; ?></optgroup>
            <optgroup label="Other"><option value="Online">Found you online</option><option value="Friend">A friend told me</option><option value="Walk-in">Walked by the beach stand</option></optgroup>
          </select></div>
        <button class="btn btn-sun btn-block" type="submit">Get my 10% off</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head center">
      <p class="eyebrow">Why South Shore</p>
      <h2>Everything you need, in one booking</h2>
      <p>Lesson, board, rash guard, video and certificate. One price, no surprises on the beach.</p>
    </div>
    <div class="values">
      <div class="value v1"><span class="ic" aria-hidden="true">🤙</span><h3>Local instructors</h3><p><?= $instrCount ?> instructors who grew up surfing Waikīkī. Pick yours, or we match you with the best one free.</p></div>
      <div class="value v2"><span class="ic" aria-hidden="true">🏄</span><h3>The right board</h3><p><?= $boardCount ?> soft-tops and longboards. We size yours to your height, weight and experience before you arrive.</p></div>
      <div class="value v3"><span class="ic" aria-hidden="true">🎥</span><h3>Your ride on video</h3><p>We film your lesson and send the link to your account, plus a certificate for your first wave.</p></div>
      <div class="value v4"><span class="ic" aria-hidden="true">👨‍👩‍👧</span><h3>Fun for the whole family</h3><p>Keiki lessons for kids 5 to 12, small groups of four, and private lessons for couples.</p></div>
    </div>
  </div>
</section>

<section class="section section-sky">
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

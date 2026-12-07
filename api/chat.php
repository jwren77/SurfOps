<?php
// Website chat assistant (lead capture). Rule-based answers from live SurfOps data,
// and a short form that saves the visitor's question and contact details to Inquiry.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/booking.php';
header('Content-Type: application/json');

function reply(array $out): void { echo json_encode($out); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) {
    http_response_code(400);
    reply(['reply' => 'Please refresh the page and try again.']);
}

// ---------- save a lead ----------
if (post('action') === 'lead') {
    $name = post('name');
    $email = strtolower(post('email'));
    $phone = post('phone');
    $msg = mb_substr(post('message') ?: 'Asked to be contacted from the website chat.', 0, 500);
    $topic = in_array(post('topic'), ['Lessons', 'Keiki', 'Rentals', 'Prices', 'Other'], true) ? post('topic') : 'Other';
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date')) && post('date') >= date('Y-m-d') ? post('date') : null;
    if ($name === '') reply(['ok' => false, 'error' => 'Please add your name.']);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) reply(['ok' => false, 'error' => 'That email does not look right.']);
    if ($email === '' && !preg_match('/^[0-9+().\-\s]{7,20}$/', $phone)) reply(['ok' => false, 'error' => 'Add an email or a mobile number so we can reply.']);

    // Link to an existing customer, or add them as a new lead (ReferralSource = Chat)
    $cid = null;
    if ($email !== '') {
        $cid = val('SELECT CustomerID FROM Customer WHERE Email = ?', [$email]);
        if (!$cid) {
            q("INSERT INTO Customer (CustomerName, Email, Phone, Residency, ReferralSource) VALUES (?,?,?,'Visitor','Chat')",
              [$name, $email, $phone ?: null]);
            $cid = db()->lastInsertId();
        }
    }
    q('INSERT INTO Inquiry (VisitorName, Email, Phone, Topic, Message, PreferredDate, CustomerID) VALUES (?,?,?,?,?,?,?)',
      [$name, $email ?: null, $phone ?: null, $topic, $msg, $date, $cid ?: null]);
    reply(['ok' => true, 'reply' => 'Mahalo, ' . strtok($name, ' ') . '! Our team will reply ' . ($email ? 'by email' : 'by text') .
        ' within a few hours (7 AM to 6 PM). Your sign-up code is OHANA10: 10% off your first lesson.',
        'link' => $email ? ['href' => url('book.php?email=' . urlencode($email)), 'label' => 'Book now with my details'] : null]);
}

// ---------- answer a question ----------
$text = mb_strtolower(post('message'));
$has = function (string ...$words) use ($text): bool {
    foreach ($words as $w) {
        // match whole words from the start ("kid" matches "kids", but "son" does not match "lessons")
        if (preg_match('/\w/u', $w[0]) ? preg_match('/(?<![\w])' . preg_quote($w, '/') . '/u', $text) : str_contains($text, $w)) return true;
    }
    return false;
};
$chips = ['Prices', 'Open times today', 'Kids lessons', 'Board rentals', 'Talk to a person'];
$topic = 'Other';

if ($has('person', 'human', 'call me', 'contact', 'talk to', 'email me', 'text me')) {
    reply(['reply' => 'Happy to connect you with our team. Leave your name and an email or mobile number, and we will get back to you today.',
           'form' => true, 'topic' => 'Other']);
}
if ($has('kid', 'child', 'keiki', 'son', 'daughter', 'family', 'families', 'age')) {
    $topic = 'Keiki';
    $out = 'Keiki lessons are for kids ages 5 to 12: $' . LESSON_PRICE['Keiki'] . ' per child, up to ' . LESSON_CAP['Keiki'] .
        ' kids with an instructor who specializes in kids and families. A parent stays on the beach. Families with older kids can book a group or private lesson together.';
    reply(['reply' => $out, 'chips' => ['Open times today', 'Prices', 'Talk to a person'], 'topic' => $topic,
           'link' => ['href' => url('book.php?type=Keiki'), 'label' => 'Book a Keiki lesson']]);
}
if ($has('price', 'cost', 'how much', '$', 'rate', 'expensive', 'cheap')) {
    $topic = 'Prices';
    reply(['reply' => 'Lessons are 2 hours and include a board sized to you, a rash guard, a lesson video and a certificate. ' .
        'Group: $' . LESSON_PRICE['Group'] . ' per surfer (up to 4). Private: $' . LESSON_PRICE['Private'] . ' per surfer (1 or 2). ' .
        'Keiki (ages 5-12): $' . LESSON_PRICE['Keiki'] . ' per child. Sign up free for 10% off your first lesson, and every ' . LOYALTY_EVERY . 'th lesson one surfer is free.',
        'chips' => ['Open times today', 'Kids lessons', 'Get my 10% code'], 'topic' => $topic,
        'link' => ['href' => url('book.php'), 'label' => 'Book a lesson']]);
}
if ($has('video', 'film', 'photo', 'picture')) {
    reply(['reply' => 'We film your lesson at no extra cost when you ask for it at booking. The video link shows up in My Lesson Videos after your lesson.',
           'chips' => ['Prices', 'Open times today'], 'link' => ['href' => url('my-videos.php'), 'label' => 'My Lesson Videos']]);
}
if ($has('10%', 'code', 'discount', 'deal', 'coupon', 'sign up', 'signup', 'join', 'punch', 'loyal', 'free')) {
    reply(['reply' => 'New members get 10% off their first lesson, and our punch card gives one surfer a free lesson on every ' . LOYALTY_EVERY .
        'th booking. Leave your name and email and I will send your code.', 'form' => true, 'topic' => 'Lessons']);
}
if ($has('rent', 'board', 'surfboard')) {
    $topic = 'Rentals';
    $r = rows("SELECT BoardType, MIN(RentalRate) AS rate, SUM(CurrentStatus = 'Available') AS free
                 FROM vw_board_status WHERE BoardCondition IN ('Good','Fair') GROUP BY BoardType ORDER BY rate");
    $parts = array_map(fn($b) => strtolower($b['BoardType']) . 's from $' . (int)$b['rate'] . ' (' . (int)$b['free'] . ' free now)', $r);
    reply(['reply' => 'Board rentals are on the sand at our Kūhiō Beach stand, by the 2-hour session: ' . implode(', ', $parts) . '.',
           'chips' => ['Prices', 'Where are you?', 'Talk to a person'], 'topic' => $topic,
           'link' => ['href' => url('open-times.php#rentals'), 'label' => 'See boards on the rack']]);
}
if ($has('time', 'today', 'tomorrow', 'open', 'available', 'availability', 'when', 'spot', 'schedule', 'morning', 'afternoon')) {
    $topic = 'Lessons';
    $date = $has('tomorrow') || date('H') >= 15 ? date('Y-m-d', strtotime('+1 day')) : date('Y-m-d');
    $open = array_filter(slot_availability($date, 'Group', 1), fn($s) => $s['available']);
    $list = array_map(fn($s) => t12($s['time']) . ' (' . $s['spots'] . ' spots)', $open);
    $day = $date === date('Y-m-d') ? 'today' : 'tomorrow';
    reply(['reply' => $list ? 'Open group lesson times ' . $day . ': ' . implode(', ', $list) . '. Lessons run 2 hours, starting at 7, 9 and 11 AM, 1 and 3 PM.'
                            : 'Group lessons are full ' . $day . '. Try another day, or leave your details and we will text you if a spot opens.',
           'chips' => ['Prices', 'Kids lessons', 'Talk to a person'], 'topic' => $topic,
           'link' => ['href' => url('open-times.php?date=' . $date), 'label' => 'See all open times']]);
}
if ($has('where', 'location', 'address', 'meet', 'park', 'find you')) {
    reply(['reply' => 'Our stand is on Kūhiō Beach in Waikīkī, Honolulu. Check in 15 minutes before your lesson and your instructor will meet you there with your board.',
           'chips' => ['What should I bring?', 'Open times today', 'Prices']]);
}
if ($has('bring', 'wear', 'need', 'swim', 'sunscreen', 'first time', 'never', 'beginner', 'learn')) {
    reply(['reply' => 'Just bring a swimsuit, a towel and reef-safe sunscreen. We provide the board and a rash guard. Most first-timers stand up in their first lesson; you only need to be comfortable in the water.',
           'chips' => ['Prices', 'Open times today', 'Kids lessons'], 'link' => ['href' => url('book.php'), 'label' => 'Book a lesson']]);
}
if ($has('private')) {
    reply(['reply' => 'Private lessons are $' . LESSON_PRICE['Private'] . ' per surfer for 1 or 2 people with your own instructor. You can pick your instructor when you book.',
           'chips' => ['Open times today', 'Prices'], 'link' => ['href' => url('book.php?type=Private'), 'label' => 'Book a private lesson']]);
}
if ($has('cancel', 'refund', 'weather', 'reschedul', 'change my')) {
    reply(['reply' => 'For changes to a booking, leave your name and booking email and our team will help you directly.', 'form' => true, 'topic' => 'Lessons']);
}
if ($has('aloha', 'hello', 'hi', 'hey')) {
    reply(['reply' => 'Aloha! Ask me about prices, open times, kids lessons or board rentals.', 'chips' => $chips]);
}
reply(['reply' => 'Good question. I can answer prices, times, kids lessons and rentals, or pass your question to our team. Want to leave your details?',
       'chips' => ['Yes, contact me', 'Prices', 'Open times today'], 'offer' => true]);

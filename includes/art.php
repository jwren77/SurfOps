<?php
// Vintage-poster illustrations drawn in SVG (no photos needed).
// To use real photos instead, replace the echo of these functions with <img src="...">.

function art_logo(int $size = 44): string {
    return <<<SVG
<svg class="brand-mark" width="$size" height="$size" viewBox="0 0 48 48" aria-hidden="true">
  <defs><clipPath id="lg-c"><circle cx="24" cy="24" r="22"/></clipPath></defs>
  <g clip-path="url(#lg-c)">
    <rect width="48" height="48" fill="#5fd3dc"/>
    <circle cx="24" cy="27" r="11" fill="#ffc233"/>
    <path d="M0 29c6-4 10-4 16 0s10 4 16 0 10-4 16 0v19H0z" fill="#035e7b"/>
    <path d="M0 36c6-3 10-3 16 0s10 3 16 0 10-3 16 0" stroke="#fff" stroke-width="2" fill="none"/>
  </g>
  <circle cx="24" cy="24" r="22" fill="none" stroke="#035e7b" stroke-width="2"/>
</svg>
SVG;
}

// Full-width hero: dawn over Lēahi (Diamond Head), a longboarder on a Waikīkī roller
function art_hero(): string {
    return <<<'SVG'
<svg viewBox="0 0 1600 800" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustration of a surfer riding a wave at sunrise below Diamond Head">
  <defs>
    <linearGradient id="h-sky" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#f3e2bf"/><stop offset=".55" stop-color="#eec08e"/><stop offset="1" stop-color="#e09a6a"/>
    </linearGradient>
    <linearGradient id="h-sea" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#2d6676"/><stop offset="1" stop-color="#123548"/>
    </linearGradient>
    <clipPath id="h-sun"><rect x="0" y="0" width="1600" height="545"/></clipPath>
  </defs>
  <rect width="1600" height="800" fill="url(#h-sky)"/>
  <g fill="#f6e3bd" opacity=".55">
    <ellipse cx="360" cy="170" rx="210" ry="18"/><ellipse cx="520" cy="215" rx="150" ry="12"/>
    <ellipse cx="1350" cy="140" rx="180" ry="14"/>
  </g>
  <g clip-path="url(#h-sun)">
    <circle cx="890" cy="500" r="165" fill="#c9573a"/>
    <g fill="#eec08e">
      <rect x="700" y="490" width="380" height="9"/><rect x="700" y="512" width="380" height="12"/>
      <rect x="700" y="533" width="380" height="14"/>
    </g>
  </g>
  <path d="M760 548 C830 520 880 505 930 470 C975 440 1010 405 1050 392 C1085 380 1120 396 1150 380 C1190 360 1230 352 1270 372 C1320 397 1352 430 1400 460 C1460 498 1530 520 1600 528 V560 H760Z" fill="#6f8c84"/>
  <path d="M1020 552 C1080 520 1120 480 1160 470 C1200 462 1240 470 1290 492 C1360 522 1440 540 1600 546 V560 H1020Z" fill="#567670"/>
  <path d="M0 540 C160 532 300 536 460 540 C620 544 700 538 800 544 L800 560 H0Z" fill="#7d9890" opacity=".7"/>
  <rect y="545" width="1600" height="255" fill="url(#h-sea)"/>
  <g stroke="#f6e3bd" stroke-linecap="round" fill="none" opacity=".55">
    <path d="M40 585h180M300 575h120M520 590h220M880 580h160M1180 586h240M1460 575h110" stroke-width="3"/>
    <path d="M120 625h120M420 618h200M760 630h130M1320 624h180" stroke-width="2.5" opacity=".7"/>
  </g>
  <path d="M520 800 C600 700 700 640 860 620 C1010 602 1120 640 1180 700 C1210 730 1230 770 1240 800Z" fill="#1d5163"/>
  <path d="M640 800 C720 720 830 676 960 668 C1060 662 1140 690 1190 740" stroke="#f6e3bd" stroke-width="5" fill="none" stroke-linecap="round" opacity=".8"/>
  <path d="M860 620 C1010 602 1120 640 1180 700" stroke="#f6e3bd" stroke-width="7" fill="none" stroke-linecap="round"/>
  <g stroke="#f6e3bd" stroke-width="4" stroke-linecap="round" opacity=".9">
    <path d="M1150 676l20-10M1166 694l22-8M1178 712l20-4"/>
  </g>
  <g transform="translate(880 585) rotate(-8)">
    <path d="M-122 60 C-80 50 80 50 126 58 C90 70 -84 72 -122 60Z" fill="#b0402c"/>
    <path d="M-112 61 H112" stroke="#f6e3bd" stroke-width="2"/>
    <g fill="none" stroke="#0b2333" stroke-linecap="round" stroke-linejoin="round">
      <path d="M-6 -4 L-28 16 L-34 54" stroke-width="14"/>
      <path d="M-4 -4 L18 14 L24 54" stroke-width="14"/>
      <path d="M-5 -2 C-6 -16 -2 -30 4 -40" stroke-width="20"/>
      <path d="M2 -36 L-22 -28 L-48 -14" stroke-width="9"/>
      <path d="M4 -38 L28 -46 L50 -40" stroke-width="9"/>
    </g>
    <circle cx="9" cy="-58" r="12" fill="#0b2333"/>
  </g>
  <g fill="#0b2333">
    <path d="M1600 800 V300 C1560 380 1530 520 1520 800Z" opacity=".0"/>
    <path d="M1490 800 C1500 680 1520 560 1560 430 L1572 434 C1536 560 1518 680 1512 800Z"/>
    <path d="M1562 432 C1520 400 1470 404 1430 432 C1478 418 1520 420 1558 440Z"/>
    <path d="M1562 432 C1540 384 1500 366 1460 372 C1504 384 1534 404 1556 440Z"/>
    <path d="M1564 432 C1590 392 1600 378 1600 378 V420 C1594 424 1580 430 1568 442Z"/>
    <path d="M1564 434 C1600 440 1600 450 1600 450 V470 C1590 462 1576 452 1562 444Z"/>
    <path d="M1560 436 C1524 452 1500 480 1494 512 C1512 486 1534 462 1564 446Z"/>
  </g>
  <g stroke="#3a3027" stroke-width="3" fill="none" stroke-linecap="round" opacity=".55">
    <path d="M300 260 l12 8 12-8M342 240 l9 6 9-6M1260 250 l10 7 10-7"/>
  </g>
</svg>
SVG;
}

// Two students and an instructor on a small wave
function art_lessons(string $id = 'ls'): string {
    return <<<SVG
<svg viewBox="0 0 640 400" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustration of a surf lesson with two students and an instructor">
  <defs><linearGradient id="$id-s" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f1ddb6"/><stop offset="1" stop-color="#e5b383"/></linearGradient></defs>
  <rect width="640" height="400" fill="url(#$id-s)"/>
  <circle cx="500" cy="190" r="70" fill="#c9573a" opacity=".85"/>
  <path d="M0 210 C120 200 220 214 340 206 C460 198 540 210 640 204 V400 H0Z" fill="#2d6676"/>
  <path d="M0 260 C140 236 260 248 360 270 C450 290 540 268 640 250 V400 H0Z" fill="#1d5163"/>
  <path d="M0 262 C140 238 260 250 360 272" stroke="#f6e3bd" stroke-width="5" fill="none" stroke-linecap="round"/>
  <g transform="translate(170 214)"><ellipse cx="0" cy="40" rx="70" ry="8" fill="#f6e3bd"/>
    <g stroke="#0b2333" stroke-width="10" stroke-linecap="round" fill="none"><path d="M-18 36 L-6 10 L6 36M-6 10 L0 -18M-2 -10 L-30 -2M-2 -10 L26 -20"/></g><circle cx="1" cy="-32" r="10" fill="#0b2333"/></g>
  <g transform="translate(360 232)"><ellipse cx="0" cy="40" rx="64" ry="8" fill="#b0402c"/>
    <g stroke="#0b2333" stroke-width="10" stroke-linecap="round" fill="none"><path d="M-14 36 L-4 14 L8 36M-4 14 L2 -12M0 -4 L-26 6M0 -4 L24 -12"/></g><circle cx="3" cy="-26" r="10" fill="#0b2333"/></g>
  <g transform="translate(470 300)"><path d="M-40 0 h80" stroke="#f6e3bd" stroke-width="3" opacity=".7"/>
    <g stroke="#0b2333" stroke-width="10" stroke-linecap="round" fill="none"><path d="M0 -4 L0 -40M0 -30 L-22 -48"/></g><circle cx="0" cy="-54" r="10" fill="#0b2333"/></g>
</svg>
SVG;
}

// Rack of rental longboards (stringers and fins), like the proposal's board photo
function art_boards(string $id = 'bd'): string {
    $boards = '';
    $cols = ['#f6e3bd', '#2d6676', '#b0402c', '#f6e3bd', '#c8963e', '#12354a', '#f6e3bd'];
    foreach ($cols as $i => $c) {
        $x = 70 + $i * 78; $h = 300 - ($i % 3) * 22; $y = 370 - $h;
        $str = $c === '#12354a' || $c === '#2d6676' || $c === '#b0402c' ? '#f6e3bd' : '#8a6a3a';
        $boards .= "<path d='M$x " . ($y + $h) . " C" . ($x - 30) . " " . ($y + $h - 40) . " " . ($x - 30) . " " . ($y + 60) . " $x $y C" . ($x + 30) . " " . ($y + 60) . " " . ($x + 30) . " " . ($y + $h - 40) . " $x " . ($y + $h) . "Z' fill='$c' stroke='#0b2333' stroke-width='2'/>";
        $boards .= "<path d='M$x " . ($y + 8) . " V" . ($y + $h - 6) . "' stroke='$str' stroke-width='2'/>";
    }
    return <<<SVG
<svg viewBox="0 0 640 400" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustration of rental longboards standing in a rack">
  <rect width="640" height="400" fill="#e9dcc2"/>
  <g stroke="#d6c6a6" stroke-width="2">
    <path d="M0 60h640M0 120h640M0 180h640M0 240h640M0 300h640"/>
  </g>
  <rect x="0" y="352" width="640" height="48" fill="#8a6a3a"/>
  <rect x="0" y="346" width="640" height="10" fill="#6f5530"/>
  $boards
</svg>
SVG;
}

// Postcard-style canoe and Lēahi scene for the story band
function art_story(): string {
    return <<<'SVG'
<svg viewBox="0 0 640 460" role="img" aria-label="Illustration of an outrigger canoe at sunset with Diamond Head behind">
  <rect width="640" height="460" fill="#ead2a6"/>
  <circle cx="320" cy="250" r="120" fill="#c9573a"/>
  <g fill="#ead2a6"><rect x="190" y="250" width="260" height="8"/><rect x="190" y="270" width="260" height="11"/><rect x="190" y="292" width="260" height="14"/></g>
  <path d="M0 300 C80 290 140 250 200 246 C250 243 280 262 320 250 C370 236 400 230 440 250 C500 280 560 296 640 300 V320 H0Z" fill="#567670"/>
  <rect y="316" width="640" height="144" fill="#12354a"/>
  <g stroke="#ead2a6" stroke-linecap="round" opacity=".6" stroke-width="3"><path d="M40 344h120M240 352h160M470 342h120M120 392h140M380 400h180"/></g>
  <g transform="translate(320 360)">
    <path d="M-150 0 C-100 18 100 18 150 0 L140 10 C90 26 -90 26 -140 10Z" fill="#0b2333"/>
    <path d="M-60 -6 C-50 -40 50 -40 70 -6" stroke="#0b2333" stroke-width="5" fill="none"/>
    <path d="M-40 -34 L-40 -6M40 -34 L40 -6" stroke="#0b2333" stroke-width="5"/>
    <path d="M-70 -30 C-40 -44 60 -44 100 -32" stroke="#0b2333" stroke-width="5" fill="none"/>
    <g fill="#0b2333"><circle cx="-100" cy="-16" r="7"/><circle cx="-40" cy="-16" r="7"/><circle cx="20" cy="-16" r="7"/><circle cx="80" cy="-16" r="7"/></g>
    <g stroke="#0b2333" stroke-width="4" stroke-linecap="round"><path d="M-100 -10 l-22 30M-40 -10 l-22 30M20 -10 l-22 30M80 -10 l-22 30"/></g>
  </g>
  <rect x="12" y="12" width="616" height="436" fill="none" stroke="#f6e3bd" stroke-width="3" stroke-dasharray="2 8" stroke-linecap="round"/>
</svg>
SVG;
}

// Small thumbnail for lesson videos
function art_video(int $seed): string {
    $sun = ['#ffc233', '#ff8a3d', '#ffd23f', '#ff6b5a'][$seed % 4];
    $sky = ['#bdeff2', '#ffe3b8', '#c9f1f0', '#ffd9c2'][$seed % 4];
    $x = 380 + ($seed * 37) % 140;
    return <<<SVG
<svg viewBox="0 0 640 360" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
  <rect width="640" height="360" fill="$sky"/><circle cx="$x" cy="170" r="70" fill="$sun"/>
  <path d="M0 190 C160 180 300 196 640 186 V360 H0Z" fill="#14b3c4"/>
  <path d="M0 240 C120 210 260 226 340 252 C430 280 540 250 640 234 V360 H0Z" fill="#035e7b"/>
  <path d="M0 242 C120 212 260 228 340 254" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round"/>
</svg>
SVG;
}

// Sun height icon for each lesson slot (sunrise to late afternoon)
function art_sun(int $i): string {
    $y = [20, 12, 7, 9, 15][$i] ?? 12;
    $c = ['#ffb347', '#ffc233', '#ffd23f', '#ffa53d', '#ff7a4a'][$i] ?? '#ffc233';
    return "<svg viewBox='0 0 30 30' aria-hidden='true'><circle cx='15' cy='$y' r='6' fill='$c'/><path d='M3 22h24' stroke='#035e7b' stroke-width='2' stroke-linecap='round'/><path d='M7 26h16' stroke='#14b3c4' stroke-width='2' stroke-linecap='round'/></svg>";
}

// Keiki (kids) lesson: bright cartoon of a small surfer standing up on a soft-top, instructor alongside
function art_keiki(string $id = 'kk'): string {
    return <<<SVG
<svg viewBox="0 0 640 360" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Illustration of a child standing up on a surfboard with an instructor beside them">
  <defs>
    <linearGradient id="$id-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7fdbe4"/><stop offset="1" stop-color="#d9f6f4"/></linearGradient>
    <linearGradient id="$id-sea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#19c0cf"/><stop offset="1" stop-color="#0383a6"/></linearGradient>
  </defs>
  <rect width="640" height="360" fill="url(#$id-sky)"/>
  <circle cx="520" cy="80" r="46" fill="#ffd23f"/>
  <circle cx="520" cy="80" r="62" fill="#ffd23f" opacity=".25"/>
  <g fill="#fff" opacity=".9"><ellipse cx="120" cy="70" rx="48" ry="16"/><ellipse cx="160" cy="62" rx="34" ry="14"/><ellipse cx="330" cy="110" rx="40" ry="12"/></g>
  <path d="M0 170 C60 150 110 120 170 128 C220 134 250 160 300 168 L300 180 H0Z" fill="#2f8f72"/>
  <path d="M0 176 C160 168 320 180 640 172 V360 H0Z" fill="url(#$id-sea)"/>
  <path d="M0 236 C90 214 170 214 250 236 C330 258 420 250 500 230 C560 216 600 214 640 220 V360 H0Z" fill="#0aa3bd"/>
  <path d="M0 238 C90 216 170 216 250 238 C330 260 420 252 500 232 C560 218 600 216 640 222" stroke="#fff" stroke-width="6" fill="none" stroke-linecap="round"/>
  <path d="M0 300 C120 288 260 296 380 304 C480 310 560 300 640 296 V360 H0Z" fill="#ffe7b0"/>
  <g transform="translate(250 228)">
    <path d="M-92 18 C-60 6 70 6 104 16 C70 30 -60 32 -92 18Z" fill="#ff5d4a"/>
    <path d="M-80 18 H92" stroke="#fff" stroke-width="3"/>
    <g stroke="#7a4a2a" stroke-width="9" stroke-linecap="round" fill="none"><path d="M-14 14 L-4 -12 L10 14"/></g>
    <rect x="-16" y="-44" width="24" height="34" rx="8" fill="#ffc233"/>
    <g stroke="#7a4a2a" stroke-width="8" stroke-linecap="round" fill="none"><path d="M-14 -36 L-40 -50M6 -36 L32 -46"/></g>
    <circle cx="-4" cy="-56" r="11" fill="#7a4a2a"/>
    <path d="M-15 -60 a11 11 0 0 1 22 0" fill="#1d1d1d"/>
  </g>
  <g transform="translate(420 262)">
    <circle cx="0" cy="-34" r="12" fill="#a0603a"/>
    <rect x="-12" y="-22" width="24" height="26" rx="8" fill="#035e7b"/>
    <g stroke="#a0603a" stroke-width="8" stroke-linecap="round"><path d="M-10 -14 L-44 -26"/></g>
  </g>
  <text x="34" y="336" font-family="Nunito, Trebuchet MS, sans-serif" font-weight="800" font-size="22" fill="#035e7b">Ages 5–12</text>
</svg>
SVG;
}

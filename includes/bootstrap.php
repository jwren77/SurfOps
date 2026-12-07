<?php
// Loaded at the top of every page: settings, session, database, helpers.
require_once __DIR__ . '/../config.php';
date_default_timezone_set('Pacific/Honolulu');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// Relative path from the current page back to the site root ('' or '../')
$appRoot   = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$scriptDir = str_replace('\\', '/', dirname(realpath($_SERVER['SCRIPT_FILENAME'])));
$rel = trim(substr($scriptDir, strlen($appRoot)), '/');
define('ROOT', $rel === '' ? '' : str_repeat('../', substr_count($rel, '/') + 1));

function url(string $path = ''): string { return ROOT . $path; }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $e) {
        if (basename($_SERVER['SCRIPT_NAME']) !== 'setup.php') {
            header('Location: ' . url('setup.php?missing=1'));
            exit;
        }
        throw $e;
    }
    return $pdo;
}

// Run a prepared statement and return it
function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

// ---------- output helpers ----------
function h($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); }
function money($n, int $dec = 0): string { return '$' . number_format((float)$n, $dec); }
function t12(?string $t): string { return $t ? date('g:i A', strtotime($t)) : ''; }
function t12s(?string $t): string { return $t ? date('g:i', strtotime($t)) : ''; }
function dlong(?string $d): string { return $d ? date('l, F j', strtotime($d)) : ''; }
function dshort(?string $d): string { return $d ? date('D, M j', strtotime($d)) : ''; }
function feet(int $in): string { return intdiv($in, 12) . "'" . ($in % 12) . '"'; }
function board_len(int $in): string { return intdiv($in, 12) . "'" . ($in % 12) . '"'; }
function initials(string $name): string {
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(mb_substr($p[0], 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
}
function sel($a, $b): string { return (string)$a === (string)$b ? ' selected' : ''; }
function chk($a, $b): string { return (string)$a === (string)$b ? ' checked' : ''; }

function pill(string $text): string {
    $map = [
        'Confirmed' => 'ok', 'Checked in' => 'ok', 'Delivered' => 'ok', 'Available' => 'ok', 'Good' => 'ok',
        'Scheduled' => 'ok', 'Completed' => 'mute', 'Ready' => 'ok', 'Returned' => 'mute', 'Met' => 'ok',
        'New' => 'warn', 'Contacted' => 'info', 'Booked' => 'ok', 'Closed' => 'mute',
        'Offered' => 'warn', 'Awaiting instructor' => 'warn', 'Fair' => 'warn', 'Editing' => 'warn',
        'Sent' => 'info', 'Recording' => 'info', 'Requested' => 'info', 'Open' => 'info', 'On rental' => 'info',
        'Not sent' => 'mute', 'Declined' => 'bad', 'Needs repair' => 'bad', 'Out of service' => 'bad',
        'Cancelled' => 'bad', 'Overdue' => 'bad', 'Retired' => 'mute', 'Beyond' => 'gold',
    ];
    $cls = $map[$text] ?? (str_starts_with($text, 'Overdue') ? 'bad' : 'mute');
    return '<span class="pill pill-' . $cls . '">' . h($text) . '</span>';
}

function tag(string $text, string $cls): string { return '<span class="pill pill-' . h($cls) . '">' . h($text) . '</span>'; }

// ---------- forms, messages, redirects ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) {
        http_response_code(400);
        exit('This form expired. Go back, refresh the page and try again.');
    }
}
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $out .= '<div class="flash flash-' . h($t) . '" role="status">' . $m . '</div>';
    }
    unset($_SESSION['flash']);
    return $out;
}
function redirect(string $to): never { header('Location: ' . $to); exit; }
function post(string $k, $d = '') { return isset($_POST[$k]) ? (is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k]) : $d; }
function get(string $k, $d = '') { return isset($_GET[$k]) ? trim((string)$_GET[$k]) : $d; }

// ---------- staff sign-in and role-based access ----------
function user(): ?array { return $_SESSION['user'] ?? null; }
function role(): ?string { return $_SESSION['user']['StaffRole'] ?? null; }
function require_role(string ...$roles): array {
    $u = user();
    if (!$u) redirect(url('login.php?next=' . urlencode($_SERVER['REQUEST_URI'])));
    if (!in_array($u['StaffRole'], $roles, true)) {
        flash('Your account (' . h($u['StaffRole']) . ') does not have access to that page.', 'bad');
        redirect(url($u['StaffRole'] === 'Owner' ? 'manager/index.php' : 'staff/index.php'));
    }
    return $u;
}

// ---------- business rules ----------
const SLOT_TIMES = ['07:00:00', '09:00:00', '11:00:00', '13:00:00', '15:00:00'];
const LESSON_PRICE = ['Group' => 85, 'Private' => 185, 'Keiki' => 65];
const LESSON_CAP = ['Group' => 4, 'Private' => 2, 'Keiki' => 4];
const LESSON_LABEL = ['Group' => 'Group lesson (up to 4)', 'Private' => 'Private lesson (1-2)', 'Keiki' => 'Keiki kids lesson (ages 5-12)'];
const LOYALTY_EVERY = 5;   // punch card: every 5th lesson booking, one surfer surfs free

function lesson_type(string $t): string { return array_key_exists($t, LESSON_PRICE) ? $t : 'Group'; }

// Loyalty punch card for one customer: counts lesson bookings that were not cancelled.
function loyalty_status(int $customerId): array {
    $n = (int)val("SELECT COUNT(*) FROM Reservation WHERE CustomerID = ? AND ReservationStatus <> 'Cancelled'", [$customerId]);
    $saved = (float)val("SELECT COALESCE(SUM(LoyaltyDiscount),0) FROM Reservation WHERE CustomerID = ? AND ReservationStatus <> 'Cancelled'", [$customerId]);
    $stamps = $n % LOYALTY_EVERY;
    return ['bookings' => $n, 'stamps' => $stamps, 'left' => LOYALTY_EVERY - $stamps,
            'next_free' => $stamps === LOYALTY_EVERY - 1, 'free_earned' => intdiv($n, LOYALTY_EVERY), 'saved' => $saved];
}

function punch_card(array $ls, bool $compact = false): string {
    $o = '<div class="punch' . ($compact ? ' compact' : '') . '" aria-label="' . $ls['stamps'] . ' of ' . LOYALTY_EVERY . ' stamps">';
    for ($i = 1; $i <= LOYALTY_EVERY; $i++) {
        $cls = $i <= $ls['stamps'] ? 'on' : ($i === LOYALTY_EVERY ? 'free' : '');
        $o .= '<span class="' . $cls . '">' . ($i === LOYALTY_EVERY ? 'FREE' : $i) . '</span>';
    }
    return $o . '</div>';
}

// Board sizing used by staff when assigning boards (height, weight, experience)
function suggest_board(int $heightIn, int $weightLb, int $timesSurfed): array {
    $len = $heightIn + 34 + intdiv($weightLb - 150, 8);
    if ($timesSurfed >= 3) $len -= 6;
    $len = max(84, min(120, $len));
    $len = (int)(round($len / 6) * 6);
    $type = $timesSurfed >= 5 ? 'Funboard' : 'Soft-top';
    return ['type' => $type, 'length' => $len, 'label' => board_len($len) . ' ' . strtolower($type)];
}

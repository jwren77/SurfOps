<?php
// Process 1.0 Manage Customer Records: "Join the ʻohana" captures a lead before they book.
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('index.php'));
check_csrf();

$name = post('name');
$email = strtolower(post('email'));
$residency = post('residency') === 'Resident' ? 'Resident' : 'Visitor';
$src = post('source');
$hotel = null;
$source = 'Online';
if (str_starts_with($src, 'hotel:')) { $hotel = (int)substr($src, 6); $source = 'Hotel'; }
elseif (in_array($src, ['Online', 'Friend', 'Walk-in'], true)) { $source = $src; }

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('Please enter your name and a valid email address to join.', 'bad');
    redirect(url('index.php#join'));
}

$existing = row('SELECT CustomerID FROM Customer WHERE Email = ?', [$email]);
if ($existing) {
    q('UPDATE Customer SET CustomerName = ?, Residency = ? WHERE CustomerID = ?', [$name, $residency, $existing['CustomerID']]);
} else {
    q('INSERT INTO Customer (CustomerName, Email, Residency, ReferralSource, HotelID) VALUES (?,?,?,?,?)',
      [$name, $email, $residency, $source, $hotel]);
}
$pct = 10;   // one clear offer: 10% off the first lesson
$_SESSION['joined'] = ['name' => strtok($name, ' '), 'email' => $email, 'pct' => $pct, 'code' => 'OHANA' . $pct];
redirect(url('index.php#join'));

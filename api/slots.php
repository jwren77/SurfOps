<?php
// JSON availability for the booking form: open slots and free instructors (Query 1).
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/booking.php';
header('Content-Type: application/json');
$date = get('date', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$type = get('type') === 'Private' ? 'Private' : 'Group';
$n = max(1, min(4, (int)get('surfers', 1)));
echo json_encode(['date' => $date, 'type' => $type, 'surfers' => $n,
    'price' => LESSON_PRICE[$type], 'slots' => slot_availability($date, $type, $n)]);

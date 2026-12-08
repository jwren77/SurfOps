<?php
// Booking engine for Process 2.0 Manage Lesson Reservations and 3.0 Instructor Scheduling.

// Query 1: instructors free for a lesson date and start time.
// Non-correlated subquery: the inner query runs once, then each instructor is checked against its small result.
function free_instructors(string $date, string $time): array {
    return rows("SELECT InstructorID, InstructorName, Specialty, PriorityOrder
                   FROM Instructor
                  WHERE IsActive = 1
                    AND InstructorID NOT IN (
                        SELECT InstructorID FROM Lesson_Assignment
                         WHERE AssignmentStatus <> 'Declined'
                           AND LessonID IN (SELECT LessonID FROM Lesson
                                             WHERE LessonDate = ? AND StartTime = ? AND LessonStatus <> 'Cancelled'))
                  ORDER BY PriorityOrder", [$date, $time]);
}

// Group or Keiki lessons already running in a slot that still have room (shared lessons others can join)
function open_group_lessons(string $date, string $time, string $type = 'Group'): array {
    return rows("SELECT l.LessonID, l.Capacity,
                        l.Capacity - (SELECT COUNT(*) FROM Lesson_Participant lp WHERE lp.LessonID = l.LessonID) AS Room,
                        (SELECT i.InstructorID FROM Lesson_Assignment la JOIN Instructor i ON i.InstructorID = la.InstructorID
                          WHERE la.LessonID = l.LessonID AND la.AssignmentStatus <> 'Declined' ORDER BY i.PriorityOrder LIMIT 1) AS InstructorID,
                        (SELECT i.InstructorName FROM Lesson_Assignment la JOIN Instructor i ON i.InstructorID = la.InstructorID
                          WHERE la.LessonID = l.LessonID AND la.AssignmentStatus <> 'Declined' ORDER BY i.PriorityOrder LIMIT 1) AS InstructorName,
                        (SELECT i.Specialty FROM Lesson_Assignment la JOIN Instructor i ON i.InstructorID = la.InstructorID
                          WHERE la.LessonID = l.LessonID AND la.AssignmentStatus <> 'Declined' ORDER BY i.PriorityOrder LIMIT 1) AS Specialty
                   FROM Lesson l
                  WHERE l.LessonDate = ? AND l.StartTime = ? AND l.LessonType = ? AND l.LessonStatus <> 'Cancelled'
                 HAVING Room > 0
                  ORDER BY Room DESC", [$date, $time, $type]);
}

// Lesson boards (soft-tops and longboards in usable condition) not already held in that slot
function boards_free_in_slot(string $date, string $time): int {
    $usable = (int)val("SELECT COUNT(*) FROM Surfboard WHERE BoardType IN ('Soft-top','Longboard') AND BoardCondition IN ('Good','Fair')");
    $held = (int)val("SELECT COUNT(*) FROM Lesson_Participant lp JOIN Lesson l ON l.LessonID = lp.LessonID
                       WHERE l.LessonDate = ? AND l.StartTime = ? AND l.LessonStatus <> 'Cancelled'", [$date, $time]);
    return max(0, $usable - $held);
}

// Availability for every slot on a date: what the Open Times page and the booking form show
function slot_availability(string $date, string $type, int $surfers): array {
    $out = [];
    $today = date('Y-m-d');
    foreach (SLOT_TIMES as $time) {
        $s = ['time' => $time, 'label' => t12($time), 'spots' => 0, 'available' => false, 'reason' => '',
              'instructors' => [], 'boards' => 0];
        if ($date < $today || ($date === $today && $time <= date('H:i:s'))) {
            $s['reason'] = 'Past';
            $out[] = $s;
            continue;
        }
        $free = free_instructors($date, $time);
        $boards = boards_free_in_slot($date, $time);
        $s['boards'] = $boards;
        if ($type !== 'Private') {
            $groups = open_group_lessons($date, $time, $type);
            $room = array_sum(array_column($groups, 'Room'));
            $spots = min($room + LESSON_CAP[$type] * count($free), $boards);
            foreach ($groups as $g) {
                if ($g['Room'] >= $surfers && $g['InstructorID']) {
                    $s['instructors'][] = ['id' => (int)$g['InstructorID'], 'name' => $g['InstructorName'],
                        'specialty' => $g['Specialty'], 'note' => 'Teaching this group · ' . $g['Room'] . ' spot' . ($g['Room'] == 1 ? '' : 's') . ' left'];
                }
            }
        } else {
            $spots = count($free) > 0 ? min(LESSON_CAP['Private'], $boards) : 0;
        }
        $have = array_column($s['instructors'], 'id');
        foreach ($free as $f) {
            if (!in_array((int)$f['InstructorID'], $have, true)) {
                $s['instructors'][] = ['id' => (int)$f['InstructorID'], 'name' => $f['InstructorName'],
                    'specialty' => $f['Specialty'], 'note' => 'Free at ' . t12($time)];
            }
        }
        $s['spots'] = $spots;
        $s['available'] = $spots >= $surfers;
        if (!$s['available']) $s['reason'] = $spots === 0 ? 'Full' : 'Only ' . $spots . ' left';
        $out[] = $s;
    }
    return $out;
}

function new_fareharbor_ref(): string {
    do { $ref = 'FH-' . random_int(100000, 999999); }
    while (val('SELECT COUNT(*) FROM Reservation WHERE FareHarborRef = ?', [$ref]));
    return $ref;
}

// Find a customer by email, or create one. Updates contact details when they return.
function upsert_customer(array $c): int {
    $existing = row('SELECT CustomerID FROM Customer WHERE Email = ?', [$c['email']]);
    if ($existing) {
        q('UPDATE Customer SET CustomerName = ?, Phone = COALESCE(NULLIF(?, \'\'), Phone), Residency = ? WHERE CustomerID = ?',
          [$c['name'], $c['phone'], $c['residency'], $existing['CustomerID']]);
        return (int)$existing['CustomerID'];
    }
    q('INSERT INTO Customer (CustomerName, Email, Phone, Residency, ReferralSource, HotelID) VALUES (?,?,?,?,?,?)',
      [$c['name'], $c['email'], $c['phone'] ?: null, $c['residency'], $c['source'], $c['hotel'] ?: null]);
    return (int)db()->lastInsertId();
}

/**
 * Create a reservation. Re-checks availability inside a transaction so two people
 * booking the same slot at once cannot both get the last spots, and an instructor
 * is never double booked.
 * Returns ['ok'=>true,'ref'=>..] or ['ok'=>false,'error'=>..].
 */
function create_booking(array $in): array {
    // If MySQL picks this transaction as a deadlock victim (SQLSTATE 40001), wait briefly and retry.
    for ($try = 1; $try <= 5; $try++) {
        $r = create_booking_once($in);
        if ($r['ok'] || empty($r['retry'])) return $r;
        usleep(random_int(20000, 120000) * $try);
    }
    return ['ok' => false, 'error' => 'The booking system is busy. Please try again in a moment.'];
}

function create_booking_once(array $in): array {
    $pdo = db();
    $date = $in['date']; $time = $in['time']; $type = $in['type'];
    $surfers = $in['participants'];
    $n = count($surfers);
    try {
        $pdo->beginTransaction();
        // Lock the slot's lessons while we decide
        q('SELECT LessonID FROM Lesson WHERE LessonDate = ? AND StartTime = ? FOR UPDATE', [$date, $time]);

        $slot = null;
        foreach (slot_availability($date, $type, $n) as $s) if ($s['time'] === $time) $slot = $s;
        if (!$slot || !$slot['available']) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That time just filled up. Please pick another time.'];
        }

        $lessonId = null;
        $instr = $in['instructor']; // 'best' or InstructorID
        if ($type !== 'Private') {
            foreach (open_group_lessons($date, $time, $type) as $g) {
                if ($g['Room'] >= $n && ($instr === 'best' || (int)$instr === (int)$g['InstructorID'])) {
                    $lessonId = (int)$g['LessonID'];
                    break;
                }
            }
        }
        if (!$lessonId) {
            $free = free_instructors($date, $time);
            $freeIds = array_map('intval', array_column($free, 'InstructorID'));
            if ($instr === 'best') {
                $chosen = $freeIds[0] ?? null;           // offer to the first instructor in priority order
            } else {
                $chosen = in_array((int)$instr, $freeIds, true) ? (int)$instr : null;
            }
            if (!$chosen) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'That instructor already has a lesson at this time. Choose another instructor or "Assign me the best available".'];
            }
            $end = date('H:i:s', strtotime($time) + 7200);
            q('INSERT INTO Lesson (LessonDate, StartTime, EndTime, LessonType, Capacity, PricePerSurfer, LessonStatus)
               VALUES (?,?,?,?,?,?,\'Open\')', [$date, $time, $end, $type, LESSON_CAP[$type], LESSON_PRICE[$type]]);
            $lessonId = (int)$pdo->lastInsertId();
            q('INSERT INTO Lesson_Assignment (LessonID, InstructorID, AssignmentStatus) VALUES (?,?,\'Offered\')', [$lessonId, $chosen]);
        }

        $customerId = upsert_customer($in['customer']);
        $ref = new_fareharbor_ref();
        // Loyalty punch card: if this is the customer's 5th, 10th, ... booking, one surfer's lesson is free
        $loyalty = loyalty_status($customerId);
        $discount = $loyalty['next_free'] ? LESSON_PRICE[$type] : 0;
        $price = LESSON_PRICE[$type] * $n - $discount;
        q('INSERT INTO Reservation (FareHarborRef, BookingMethod, ReservationStatus, NumSurfers, TotalPrice, FilmingRequested, LoyaltyDiscount, CustomerID, LessonID)
           VALUES (?,?,\'Confirmed\',?,?,?,?,?,?)', [$ref, $in['method'], $n, $price, $in['filming'] ? 1 : 0, $discount, $customerId, $lessonId]);
        $resId = (int)$pdo->lastInsertId();

        foreach ($surfers as $p) {
            // Reuse a surfer profile saved from an earlier lesson (same name, same customer)
            $pid = val('SELECT ParticipantID FROM Participant WHERE CustomerID = ? AND ParticipantName = ?', [$customerId, $p['name']]);
            if ($pid) {
                q('UPDATE Participant SET HeightIn = ?, WeightLb = ?, TimesSurfed = ? WHERE ParticipantID = ?',
                  [$p['height'], $p['weight'], $p['times'], $pid]);
            } else {
                q('INSERT INTO Participant (ParticipantName, HeightIn, WeightLb, TimesSurfed, CustomerID) VALUES (?,?,?,?,?)',
                  [$p['name'], $p['height'], $p['weight'], $p['times'], $customerId]);
                $pid = $pdo->lastInsertId();
            }
            if (val('SELECT COUNT(*) FROM Lesson_Participant WHERE LessonID = ? AND ParticipantID = ?', [$lessonId, $pid])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => h($p['name']) . ' is already booked into this lesson. Check My Bookings, or pick another time.'];
            }
            q('INSERT INTO Lesson_Participant (LessonID, ParticipantID, ReservationID) VALUES (?,?,?)', [$lessonId, $pid, $resId]);
        }
        if ($in['filming']) {
            q('INSERT IGNORE INTO Filming (LessonID) VALUES (?)', [$lessonId]);
        }
        $pdo->commit();
        return ['ok' => true, 'ref' => $ref, 'id' => $resId, 'discount' => $discount];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && in_array($e->getCode(), ['40001', '1213'], true)) return ['ok' => false, 'retry' => true];
        return ['ok' => false, 'error' => 'We could not save that booking: ' . h($e->getMessage())];
    }
}

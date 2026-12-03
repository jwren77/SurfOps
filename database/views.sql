SET NAMES utf8mb4;
-- ---------------------------------------------------------------------
--  VIEWS: saved queries the website and reports read from.
--  Correlated NOT EXISTS / EXISTS subqueries are used for "no match"
--  questions so MySQL never builds a NULL-padded outer-join table.
-- ---------------------------------------------------------------------
USE surfops;

-- Current status of every board, derived (not stored) so it can never go stale
CREATE OR REPLACE VIEW vw_board_status AS
SELECT b.BoardID, b.BoardType, b.LengthIn, b.BoardCondition, b.RentalRate,
       CASE
         WHEN b.BoardCondition IN ('Needs repair','Retired') THEN 'Out of service'
         WHEN EXISTS (SELECT * FROM Rental r
                      WHERE r.BoardID = b.BoardID AND r.ActualReturn IS NULL) THEN 'On rental'
         ELSE 'Available'
       END AS CurrentStatus,
       (SELECT COUNT(*) FROM Rental r WHERE r.BoardID = b.BoardID) AS TimesRented,
       (SELECT COUNT(*) FROM Lesson_Participant lp WHERE lp.BoardID = b.BoardID) AS TimesUsedInLessons
FROM Surfboard b;

-- Query 4: rentals past their expected return time
CREATE OR REPLACE VIEW vw_overdue_rentals AS
SELECT r.RentalID, r.BoardID, b.BoardType, b.LengthIn, c.CustomerName, c.Phone,
       r.StartDateTime, r.ExpectedReturn,
       TIMESTAMPDIFF(MINUTE, r.ExpectedReturn, NOW()) AS MinutesOverdue
FROM Rental r
JOIN Surfboard b ON b.BoardID = r.BoardID
JOIN Customer  c ON c.CustomerID = r.CustomerID
WHERE r.ActualReturn IS NULL AND r.ExpectedReturn < NOW();

-- Query 2: upcoming lessons that still have no confirmed instructor
CREATE OR REPLACE VIEW vw_lessons_needing_instructor AS
SELECT l.LessonID, l.LessonDate, l.StartTime, l.LessonType,
       (SELECT COALESCE(SUM(r.NumSurfers),0) FROM Reservation r
        WHERE r.LessonID = l.LessonID AND r.ReservationStatus <> 'Cancelled') AS Surfers,
       (SELECT i.InstructorName FROM Lesson_Assignment la JOIN Instructor i ON i.InstructorID = la.InstructorID
        WHERE la.LessonID = l.LessonID AND la.AssignmentStatus = 'Offered' LIMIT 1) AS OfferedTo
FROM Lesson l
WHERE l.LessonDate >= CURDATE()
  AND l.LessonStatus <> 'Cancelled'
  AND NOT EXISTS (SELECT * FROM Lesson_Assignment la
                  WHERE la.LessonID = l.LessonID AND la.AssignmentStatus = 'Confirmed');

-- Daily schedule used by the staff "Today" screen and the R4 activity report
CREATE OR REPLACE VIEW vw_daily_schedule AS
SELECT l.LessonID, l.LessonDate, l.StartTime, l.EndTime, l.LessonType, l.Capacity, l.LessonStatus,
       (SELECT GROUP_CONCAT(c.CustomerName ORDER BY r.ReservationID SEPARATOR ', ')
          FROM Reservation r JOIN Customer c ON c.CustomerID = r.CustomerID
         WHERE r.LessonID = l.LessonID AND r.ReservationStatus <> 'Cancelled') AS Customers,
       (SELECT COUNT(*) FROM Lesson_Participant lp WHERE lp.LessonID = l.LessonID) AS Surfers,
       (SELECT COUNT(*) FROM Lesson_Participant lp WHERE lp.LessonID = l.LessonID AND lp.CheckedIn = 1) AS CheckedIn,
       (SELECT COUNT(*) FROM Lesson_Participant lp WHERE lp.LessonID = l.LessonID AND lp.BoardID IS NOT NULL) AS BoardsHeld,
       (SELECT i.InstructorName FROM Lesson_Assignment la JOIN Instructor i ON i.InstructorID = la.InstructorID
         WHERE la.LessonID = l.LessonID AND la.AssignmentStatus IN ('Confirmed','Offered')
         ORDER BY la.AssignmentStatus = 'Confirmed' DESC LIMIT 1) AS Instructor,
       (SELECT la.AssignmentStatus FROM Lesson_Assignment la
         WHERE la.LessonID = l.LessonID AND la.AssignmentStatus IN ('Confirmed','Offered')
         ORDER BY la.AssignmentStatus = 'Confirmed' DESC LIMIT 1) AS AssignmentStatus
FROM Lesson l
WHERE l.LessonStatus <> 'Cancelled';

-- Security view: what an instructor may see. Height, weight and experience
-- for board sizing, but no customer email or phone number.
CREATE OR REPLACE VIEW vw_instructor_schedule AS
SELECT la.InstructorID, l.LessonID, l.LessonDate, l.StartTime, l.EndTime, l.LessonType,
       p.ParticipantName, p.HeightIn, p.WeightLb, p.TimesSurfed, lp.BoardID, lp.CheckedIn
FROM Lesson_Assignment la
JOIN Lesson l              ON l.LessonID = la.LessonID
JOIN Lesson_Participant lp ON lp.LessonID = l.LessonID
JOIN Participant p         ON p.ParticipantID = lp.ParticipantID
WHERE la.AssignmentStatus = 'Confirmed';

-- R1 Customer activity (critical report)
CREATE OR REPLACE VIEW vw_customer_activity AS
SELECT c.CustomerID, c.CustomerName, c.Residency, c.ReferralSource, h.HotelName,
       (SELECT COUNT(*) FROM Reservation r WHERE r.CustomerID = c.CustomerID AND r.ReservationStatus <> 'Cancelled') AS Lessons,
       (SELECT COUNT(*) FROM Rental t WHERE t.CustomerID = c.CustomerID) AS Rentals,
       (SELECT COALESCE(SUM(r.TotalPrice),0) FROM Reservation r WHERE r.CustomerID = c.CustomerID AND r.ReservationStatus <> 'Cancelled')
     + (SELECT COALESCE(SUM(t.RentalPrice),0) FROM Rental t WHERE t.CustomerID = c.CustomerID) AS TotalSpent,
       GREATEST(
         COALESCE((SELECT MAX(l.LessonDate) FROM Reservation r JOIN Lesson l ON l.LessonID = r.LessonID
                   WHERE r.CustomerID = c.CustomerID AND l.LessonDate <= CURDATE()), '1000-01-01'),
         COALESCE((SELECT MAX(DATE(t.StartDateTime)) FROM Rental t WHERE t.CustomerID = c.CustomerID), '1000-01-01')
       ) AS LastVisit
FROM Customer c
LEFT JOIN Hotel h ON h.HotelID = c.HotelID;

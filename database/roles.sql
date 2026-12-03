-- ---------------------------------------------------------------------
--  OPTIONAL: database-level security (physical design, role-based access)
--  Creates one MySQL account per staff role with only the privileges that
--  role needs. Run this in phpMyAdmin (SQL tab) after installing surfops.sql.
--  The website itself connects as root in XAMPP; these accounts show how the
--  same rules are enforced inside the DBMS in production.
-- ---------------------------------------------------------------------
USE surfops;

-- Owner: full access to the SurfOps database
CREATE USER IF NOT EXISTS 'surfops_owner'@'localhost' IDENTIFIED BY 'ChangeMe-Owner1';
GRANT ALL PRIVILEGES ON surfops.* TO 'surfops_owner'@'localhost';

-- Hotel desk assistant: day-to-day operations, no inventory purchasing or staff accounts
CREATE USER IF NOT EXISTS 'surfops_assistant'@'localhost' IDENTIFIED BY 'ChangeMe-Assist1';
GRANT SELECT, INSERT, UPDATE ON surfops.Customer           TO 'surfops_assistant'@'localhost';
GRANT SELECT, INSERT, UPDATE ON surfops.Reservation        TO 'surfops_assistant'@'localhost';
GRANT SELECT, INSERT, UPDATE ON surfops.Participant        TO 'surfops_assistant'@'localhost';
GRANT SELECT, INSERT, UPDATE ON surfops.Lesson             TO 'surfops_assistant'@'localhost';
GRANT SELECT, INSERT, UPDATE ON surfops.Lesson_Participant TO 'surfops_assistant'@'localhost';
GRANT SELECT, INSERT, UPDATE ON surfops.Lesson_Assignment  TO 'surfops_assistant'@'localhost';
GRANT SELECT, INSERT, UPDATE ON surfops.Rental             TO 'surfops_assistant'@'localhost';
GRANT SELECT, INSERT, UPDATE ON surfops.Filming            TO 'surfops_assistant'@'localhost';
GRANT SELECT ON surfops.Surfboard  TO 'surfops_assistant'@'localhost';
GRANT SELECT ON surfops.Instructor TO 'surfops_assistant'@'localhost';
GRANT SELECT ON surfops.Hotel      TO 'surfops_assistant'@'localhost';
GRANT SELECT ON surfops.vw_daily_schedule  TO 'surfops_assistant'@'localhost';
GRANT SELECT ON surfops.vw_overdue_rentals TO 'surfops_assistant'@'localhost';
GRANT SELECT ON surfops.vw_board_status    TO 'surfops_assistant'@'localhost';

-- Instructors: read-only, and only through the security view
-- (participants' height, weight and experience; never customer email or phone)
CREATE USER IF NOT EXISTS 'surfops_instructor'@'localhost' IDENTIFIED BY 'ChangeMe-Instr1';
GRANT SELECT ON surfops.vw_instructor_schedule TO 'surfops_instructor'@'localhost';

FLUSH PRIVILEGES;

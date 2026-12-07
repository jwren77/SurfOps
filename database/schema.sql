-- =====================================================================
--  SurfOps database for South Shore Surf Co.
--  Data Dawgs Consulting · ITM 354 Group 2
--  MySQL / MariaDB (XAMPP).  Import this file in phpMyAdmin, or open
--  http://localhost/surfops/setup.php and click "Install".
--  Sample data uses dates relative to the day you install it, so the
--  demo always shows "today", upcoming lessons and last month's history.
-- =====================================================================

SET NAMES utf8mb4;
DROP DATABASE IF EXISTS surfops;
CREATE DATABASE surfops CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE surfops;

-- ---------------------------------------------------------------------
--  TABLES (3NF).  Primary keys index automatically (primary index).
-- ---------------------------------------------------------------------

-- Partner hotels that refer guests (supports R5 Hotel partner referrals)
CREATE TABLE Hotel (
  HotelID       INT AUTO_INCREMENT PRIMARY KEY,
  HotelName     VARCHAR(60)  NOT NULL UNIQUE,
  Area          VARCHAR(40)  NOT NULL DEFAULT 'Waikiki',
  ContactPhone  VARCHAR(20)
) ENGINE=InnoDB;

-- 1.0 Manage Customer Records
CREATE TABLE Customer (
  CustomerID      INT AUTO_INCREMENT PRIMARY KEY,
  CustomerName    VARCHAR(60)  NOT NULL,
  Email           VARCHAR(80)  NOT NULL UNIQUE,
  Phone           VARCHAR(20),
  Residency       ENUM('Visitor','Resident') NOT NULL DEFAULT 'Visitor',
  ReferralSource  ENUM('Hotel','Online','Walk-in','Friend','Chat') NOT NULL DEFAULT 'Online',
  HotelID         INT NULL,
  CreatedAt       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_customer_hotel FOREIGN KEY (HotelID) REFERENCES Hotel(HotelID)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3.0 Manage Instructor Scheduling (instructors are offered lessons in PriorityOrder)
CREATE TABLE Instructor (
  InstructorID    INT AUTO_INCREMENT PRIMARY KEY,
  InstructorName  VARCHAR(40)  NOT NULL,
  Phone           VARCHAR(20)  NOT NULL,
  Specialty       VARCHAR(40),
  PriorityOrder   TINYINT      NOT NULL UNIQUE,
  IsActive        TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT chk_priority CHECK (PriorityOrder > 0)
) ENGINE=InnoDB;

-- 2-hour lesson slots (07:00, 09:00, 11:00, 13:00, 15:00)
CREATE TABLE Lesson (
  LessonID        INT AUTO_INCREMENT PRIMARY KEY,
  LessonDate      DATE         NOT NULL,
  StartTime       TIME         NOT NULL,
  EndTime         TIME         NOT NULL,
  LessonType      ENUM('Group','Private','Keiki') NOT NULL,   -- Keiki = kids ages 5-12
  Capacity        TINYINT      NOT NULL,
  PricePerSurfer  DECIMAL(7,2) NOT NULL,
  LessonStatus    ENUM('Open','Scheduled','Completed','Cancelled') NOT NULL DEFAULT 'Open',
  CONSTRAINT chk_lesson_time CHECK (EndTime > StartTime),
  CONSTRAINT chk_capacity    CHECK (Capacity BETWEEN 1 AND 4)
) ENGINE=InnoDB;

-- 2.0 Manage Lesson Reservations (payments stay in FareHarbor; no card data stored)
CREATE TABLE Reservation (
  ReservationID      INT AUTO_INCREMENT PRIMARY KEY,
  FareHarborRef      VARCHAR(12)  NOT NULL UNIQUE,
  BookingMethod      ENUM('Online','Phone','Walk-in','Hotel desk') NOT NULL,
  ReservationStatus  ENUM('Confirmed','Checked in','Completed','Cancelled') NOT NULL DEFAULT 'Confirmed',
  NumSurfers         TINYINT      NOT NULL,
  TotalPrice         DECIMAL(8,2) NOT NULL,
  FilmingRequested   TINYINT(1)   NOT NULL DEFAULT 1,
  LoyaltyDiscount    DECIMAL(7,2) NOT NULL DEFAULT 0,   -- every 5th lesson booking: one surfer free
  BookedAt           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CustomerID         INT NOT NULL,
  LessonID           INT NOT NULL,
  CONSTRAINT fk_res_customer FOREIGN KEY (CustomerID) REFERENCES Customer(CustomerID) ON UPDATE CASCADE,
  CONSTRAINT fk_res_lesson   FOREIGN KEY (LessonID)   REFERENCES Lesson(LessonID)     ON UPDATE CASCADE,
  CONSTRAINT chk_surfers CHECK (NumSurfers BETWEEN 1 AND 4),
  CONSTRAINT chk_price   CHECK (TotalPrice >= 0),
  CONSTRAINT chk_loyalty CHECK (LoyaltyDiscount >= 0)
) ENGINE=InnoDB;

-- M:N Lesson "Assigned To" Instructor; AssignmentStatus is the relationship attribute
CREATE TABLE Lesson_Assignment (
  LessonID          INT NOT NULL,
  InstructorID      INT NOT NULL,
  AssignmentStatus  ENUM('Offered','Confirmed','Declined') NOT NULL DEFAULT 'Offered',
  OfferedAt         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (LessonID, InstructorID),
  CONSTRAINT fk_la_lesson     FOREIGN KEY (LessonID)     REFERENCES Lesson(LessonID)         ON DELETE CASCADE,
  CONSTRAINT fk_la_instructor FOREIGN KEY (InstructorID) REFERENCES Instructor(InstructorID) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Each surfer gets sized for a board by height, weight and experience
CREATE TABLE Participant (
  ParticipantID    INT AUTO_INCREMENT PRIMARY KEY,
  ParticipantName  VARCHAR(40) NOT NULL,
  HeightIn         TINYINT UNSIGNED NOT NULL,
  WeightLb         SMALLINT UNSIGNED NOT NULL,
  TimesSurfed      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  CustomerID       INT NOT NULL,
  CONSTRAINT fk_part_customer FOREIGN KEY (CustomerID) REFERENCES Customer(CustomerID) ON DELETE CASCADE,
  CONSTRAINT chk_height CHECK (HeightIn BETWEEN 36 AND 90),
  CONSTRAINT chk_weight CHECK (WeightLb BETWEEN 30 AND 400)
) ENGINE=InnoDB;

-- 4.0 Manage Surfboard Inventory
CREATE TABLE Surfboard (
  BoardID         INT AUTO_INCREMENT PRIMARY KEY,
  BoardType       ENUM('Soft-top','Longboard','Funboard','Shortboard') NOT NULL,
  LengthIn        TINYINT UNSIGNED NOT NULL,
  BoardCondition  ENUM('Good','Fair','Needs repair','Retired') NOT NULL DEFAULT 'Good',
  RentalRate      DECIMAL(6,2) NOT NULL,
  PurchaseDate    DATE,
  Supplier        VARCHAR(40),
  CONSTRAINT chk_length CHECK (LengthIn > 0),
  CONSTRAINT chk_rate   CHECK (RentalRate >= 0)
) ENGINE=InnoDB;

-- M:N Lesson "Includes" Participant, plus the board held for that surfer
CREATE TABLE Lesson_Participant (
  LessonID       INT NOT NULL,
  ParticipantID  INT NOT NULL,
  ReservationID  INT NOT NULL,
  BoardID        INT NULL,
  CheckedIn      TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (LessonID, ParticipantID),
  CONSTRAINT fk_lp_lesson      FOREIGN KEY (LessonID)      REFERENCES Lesson(LessonID)           ON DELETE CASCADE,
  CONSTRAINT fk_lp_participant FOREIGN KEY (ParticipantID) REFERENCES Participant(ParticipantID) ON DELETE CASCADE,
  CONSTRAINT fk_lp_reservation FOREIGN KEY (ReservationID) REFERENCES Reservation(ReservationID) ON DELETE CASCADE,
  CONSTRAINT fk_lp_board       FOREIGN KEY (BoardID)       REFERENCES Surfboard(BoardID)         ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5.0 Manage Surfboard Rentals
CREATE TABLE Rental (
  RentalID        INT AUTO_INCREMENT PRIMARY KEY,
  CustomerID      INT NOT NULL,
  BoardID         INT NOT NULL,
  StartDateTime   DATETIME NOT NULL,
  ExpectedReturn  DATETIME NOT NULL,
  ActualReturn    DATETIME NULL,
  RentalPrice     DECIMAL(7,2) NOT NULL,
  CONSTRAINT fk_rent_customer FOREIGN KEY (CustomerID) REFERENCES Customer(CustomerID) ON UPDATE CASCADE,
  CONSTRAINT fk_rent_board    FOREIGN KEY (BoardID)    REFERENCES Surfboard(BoardID)    ON UPDATE CASCADE,
  CONSTRAINT chk_return CHECK (ExpectedReturn > StartDateTime),
  CONSTRAINT chk_actual CHECK (ActualReturn IS NULL OR ActualReturn >= StartDateTime)
) ENGINE=InnoDB;

-- 6.0 Manage Lesson Filming (1:1 with Lesson, so LessonID is a UNIQUE foreign key)
CREATE TABLE Filming (
  FilmingID        INT AUTO_INCREMENT PRIMARY KEY,
  LessonID         INT NOT NULL UNIQUE,
  RecordingStatus  ENUM('Requested','Recording','Editing','Ready') NOT NULL DEFAULT 'Requested',
  VideoLink        VARCHAR(120),
  DeliveryStatus   ENUM('Not sent','Sent','Delivered') NOT NULL DEFAULT 'Not sent',
  DeliveredAt      DATETIME NULL,
  CONSTRAINT fk_film_lesson FOREIGN KEY (LessonID) REFERENCES Lesson(LessonID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Role-based access for the website (owner, hotel-desk assistant, instructors)
CREATE TABLE Staff_Account (
  Username      VARCHAR(20) PRIMARY KEY,
  PasswordHash  VARCHAR(255) NOT NULL,
  FullName      VARCHAR(40)  NOT NULL,
  StaffRole     ENUM('Owner','Assistant','Instructor') NOT NULL,
  InstructorID  INT NULL,
  CONSTRAINT fk_staff_instructor FOREIGN KEY (InstructorID) REFERENCES Instructor(InstructorID) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Website chat assistant: questions and contact details left by visitors (lead capture)
CREATE TABLE Inquiry (
  InquiryID      INT AUTO_INCREMENT PRIMARY KEY,
  VisitorName    VARCHAR(60)  NOT NULL,
  Email          VARCHAR(80)  NULL,
  Phone          VARCHAR(20)  NULL,
  Topic          ENUM('Lessons','Keiki','Rentals','Prices','Other') NOT NULL DEFAULT 'Other',
  Message        VARCHAR(500) NOT NULL,
  PreferredDate  DATE NULL,
  InquiryStatus  ENUM('New','Contacted','Booked','Closed') NOT NULL DEFAULT 'New',
  CreatedAt      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CustomerID     INT NULL,
  CONSTRAINT fk_inquiry_customer FOREIGN KEY (CustomerID) REFERENCES Customer(CustomerID) ON DELETE SET NULL,
  CONSTRAINT chk_inquiry_contact CHECK (Email IS NOT NULL OR Phone IS NOT NULL)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  SECONDARY INDEXES on the columns used by the frequent queries
-- ---------------------------------------------------------------------
CREATE INDEX idx_lesson_slot      ON Lesson (LessonDate, StartTime);      -- Query 1, open times
CREATE INDEX idx_assign_instr     ON Lesson_Assignment (InstructorID);    -- Query 1, R6
CREATE INDEX idx_customer_phone   ON Customer (Phone);                    -- Query 5
CREATE INDEX idx_customer_name    ON Customer (CustomerName);             -- Query 5
CREATE INDEX idx_rental_open      ON Rental (ActualReturn, ExpectedReturn);-- Query 4
CREATE INDEX idx_res_booked       ON Reservation (BookedAt);              -- R2, R3
CREATE INDEX idx_inquiry_status   ON Inquiry (InquiryStatus, CreatedAt);  -- staff inbox

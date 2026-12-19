-- Primordial Haven: database schema (Tranche 4)
-- Run this first, then seed.sql. Both are safe to re-run: this file drops
-- and recreates the whole database.
--
-- Laragon: open HeidiSQL (Laragon > Database), connect, then
-- File > Run SQL file... > pick this file. Do the same for seed.sql.

DROP DATABASE IF EXISTS primordial_haven;
CREATE DATABASE primordial_haven CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE primordial_haven;

-- Accounts. role decides which portal opens after logging in.
CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role           ENUM('customer','director') NOT NULL DEFAULT 'customer',
  username       VARCHAR(40)  NULL UNIQUE,            -- directors log in with this
  first_name     VARCHAR(60)  NOT NULL,
  last_name      VARCHAR(60)  NOT NULL,
  email          VARCHAR(120) NOT NULL UNIQUE,
  phone          VARCHAR(20)  NULL UNIQUE,            -- stored as 09XXXXXXXXX
  password_hash  VARCHAR(255) NOT NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at  DATETIME     NULL
) ENGINE=InnoDB;

-- Tour packages. Everything the public pages show about a package
-- (price, days/nights, group size, card text) is read from here, so the
-- Director can change it without editing HTML.
CREATE TABLE packages (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug              VARCHAR(40)   NOT NULL UNIQUE,     -- "liyue"
  name              VARCHAR(60)   NOT NULL,            -- "Liyue"
  title             VARCHAR(120)  NOT NULL,            -- "The Harbor of Stone and Commerce"
  tagline           VARCHAR(160)  NOT NULL,            -- one line on the homepage card
  description       TEXT          NULL,
  duration_days     TINYINT UNSIGNED NOT NULL,
  duration_nights   TINYINT UNSIGNED NOT NULL,
  price_per_person  DECIMAL(10,2) NOT NULL,
  min_guests        TINYINT UNSIGNED NOT NULL DEFAULT 1,  -- per booking
  max_guests        TINYINT UNSIGNED NOT NULL DEFAULT 10, -- per booking
  default_capacity  SMALLINT UNSIGNED NOT NULL DEFAULT 20, -- seats for new departures
  hero_image        VARCHAR(120)  NOT NULL,            -- path under assets/img/
  accent_color      CHAR(7)       NOT NULL DEFAULT '#c9962c',
  page_url          VARCHAR(80)   NULL,                -- "liyue.php"; NULL = catalog only
  is_active         TINYINT(1)    NOT NULL DEFAULT 1,
  sort_order        SMALLINT      NOT NULL DEFAULT 0,
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_pkg_days   CHECK (duration_days BETWEEN 1 AND 30),
  CONSTRAINT chk_pkg_nights CHECK (duration_nights <= duration_days),
  CONSTRAINT chk_pkg_price  CHECK (price_per_person > 0),
  CONSTRAINT chk_pkg_guests CHECK (min_guests >= 1 AND max_guests >= min_guests)
) ENGINE=InnoDB;

-- Slot inventory: one row per departure date of a package, with its seats.
CREATE TABLE package_slots (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  package_id      INT UNSIGNED NOT NULL,
  departure_date  DATE         NOT NULL,
  capacity        SMALLINT UNSIGNED NOT NULL,
  status          ENUM('open','closed') NOT NULL DEFAULT 'open',
  notes           VARCHAR(160) NULL,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_slot (package_id, departure_date),
  CONSTRAINT fk_slot_package FOREIGN KEY (package_id) REFERENCES packages(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_slot_capacity CHECK (capacity BETWEEN 1 AND 500)
) ENGINE=InnoDB;

-- Optional extras that appear as their own invoice lines.
CREATE TABLE addons (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80)   NOT NULL,
  description VARCHAR(160)  NULL,
  price       DECIMAL(10,2) NOT NULL,
  pricing     ENUM('per_person','per_booking') NOT NULL DEFAULT 'per_person',
  is_active   TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- A reservation. Prices and contact details are copied in at booking time,
-- so later price changes never alter an existing invoice.
CREATE TABLE bookings (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_ref        VARCHAR(12)   NULL UNIQUE,        -- HVN000001
  invoice_no         VARCHAR(20)   NULL UNIQUE,        -- INV-2026-000001
  user_id            INT UNSIGNED  NOT NULL,
  package_id         INT UNSIGNED  NOT NULL,
  slot_id            INT UNSIGNED  NOT NULL,
  contact_first_name VARCHAR(60)   NOT NULL,
  contact_last_name  VARCHAR(60)   NOT NULL,
  contact_email      VARCHAR(120)  NOT NULL,
  contact_phone      VARCHAR(20)   NOT NULL,
  check_in           DATE          NOT NULL,
  check_out          DATE          NOT NULL,
  guests             TINYINT UNSIGNED NOT NULL,
  price_per_person   DECIMAL(10,2) NOT NULL,
  subtotal           DECIMAL(12,2) NOT NULL,
  addons_total       DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_amount       DECIMAL(12,2) NOT NULL,
  amount_paid        DECIMAL(12,2) NOT NULL DEFAULT 0,
  special_requests   VARCHAR(500)  NULL,
  status             ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  cancel_reason      ENUM('customer','director','payment_overdue') NULL,  -- set only when status = 'cancelled'
  payment_status     ENUM('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
  payment_deadline   DATETIME      NOT NULL,
  created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_booking_status (status),
  KEY idx_booking_created (created_at),
  CONSTRAINT fk_booking_user    FOREIGN KEY (user_id)    REFERENCES users(id)         ON DELETE RESTRICT,
  CONSTRAINT fk_booking_package FOREIGN KEY (package_id) REFERENCES packages(id)      ON DELETE RESTRICT,
  CONSTRAINT fk_booking_slot    FOREIGN KEY (slot_id)    REFERENCES package_slots(id) ON DELETE RESTRICT,
  CONSTRAINT chk_booking_guests CHECK (guests BETWEEN 1 AND 50),
  CONSTRAINT chk_booking_dates  CHECK (check_out >= check_in),
  CONSTRAINT chk_booking_paid   CHECK (amount_paid >= 0)
) ENGINE=InnoDB;

-- Itemized invoice lines (package fee + each add-on).
CREATE TABLE booking_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id  INT UNSIGNED  NOT NULL,
  item_type   ENUM('package','addon') NOT NULL,
  addon_id    INT UNSIGNED  NULL,
  description VARCHAR(120)  NOT NULL,
  quantity    SMALLINT UNSIGNED NOT NULL,
  unit_price  DECIMAL(10,2) NOT NULL,
  line_total  DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_item_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_item_addon   FOREIGN KEY (addon_id)   REFERENCES addons(id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- Passenger manifest: one row per traveler on a booking.
CREATE TABLE passengers (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id     INT UNSIGNED NOT NULL,
  first_name     VARCHAR(60)  NOT NULL,
  last_name      VARCHAR(60)  NOT NULL,
  birthdate      DATE         NULL,
  gender         ENUM('female','male','other','prefer_not') NULL,
  nationality    VARCHAR(60)  NULL,
  id_number      VARCHAR(40)  NULL,     -- passport / valid ID number
  special_needs  VARCHAR(200) NULL,
  is_lead        TINYINT(1)   NOT NULL DEFAULT 0,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_passenger_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- In-site notifications shown under the bell icon.
CREATE TABLE notifications (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  message     VARCHAR(300) NOT NULL,
  link        VARCHAR(160) NULL,
  is_read     TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Travel inquiries from the Inquiry form (guests or logged-in customers).
CREATE TABLE inquiries (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED  NULL,
  first_name   VARCHAR(60)   NOT NULL,
  last_name    VARCHAR(60)   NOT NULL,
  email        VARCHAR(120)  NOT NULL,
  phone        VARCHAR(20)   NOT NULL,
  guests       TINYINT UNSIGNED NULL,
  destination  VARCHAR(40)   NULL,     -- package slug or "others"
  budget       DECIMAL(12,2) NULL,
  message      VARCHAR(1500) NOT NULL,
  status       ENUM('new','answered','closed') NOT NULL DEFAULT 'new',
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inquiry_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

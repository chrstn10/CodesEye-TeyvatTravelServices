-- Migration: add bookings.cancel_reason (auto-cancel of unpaid bookings).
--
-- For a database created before this change. Safe to run more than once:
-- the column is only added if it is missing. A fresh schema.sql already
-- has it, so new installs can skip this file.
--
-- HeidiSQL: File > Run SQL file... > pick this file.
-- Command line: mysql -u root < database/migrations/2026-12-14_add_cancel_reason.sql

USE primordial_haven;

SET @has_column := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'cancel_reason'
);

SET @ddl := IF(@has_column = 0,
  'ALTER TABLE bookings ADD COLUMN cancel_reason ENUM(''customer'',''director'',''payment_overdue'') NULL AFTER status',
  'SELECT ''bookings.cancel_reason already exists, nothing to do'' AS note');

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

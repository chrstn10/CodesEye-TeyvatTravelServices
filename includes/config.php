<?php
/**
 * Database connection and business rules.
 *
 * Laragon's default MySQL login is user "root" with no password. If yours
 * differs, change DB_USER / DB_PASS here (never commit a real password).
 */
defined('PH_APP') or exit('No direct access.');

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'primordial_haven';
const DB_USER = 'root';
const DB_PASS = '';

// Show PHP errors on screen during local development. Set to false for demos.
const APP_DEBUG = true;

// Business rules
const PAYMENT_DAYS_AFTER_BOOKING  = 3;  // payment is due this many days after booking...
const PAYMENT_DAYS_BEFORE_TRIP    = 7;  // ...but no later than this many days before departure
const MAX_GUESTS_PER_BOOKING      = 50;
const LOGIN_MAX_ATTEMPTS          = 5;  // failed logins allowed before a short lockout
const LOGIN_LOCK_SECONDS          = 60;
const AUTO_CANCEL_EVERY_SECONDS   = 60; // how often page visits check for unpaid bookings past their deadline
const INVOICE_EMAILS_PER_WINDOW   = 3;  // "Email me a copy" sends allowed per customer session...
const INVOICE_EMAIL_WINDOW        = 600; // ...within this many seconds

// Site address for links inside emails. Keep the trailing slash.
const APP_URL = 'http://localhost/CodesEye-TeyvatTravelServices/';

// Email (PHPMailer over SMTP). The defaults send to Laragon's Mailpit, which
// catches every message locally; open its inbox at http://localhost:8025.
// Set MAIL_ENABLED to false to turn all outgoing email off.
const MAIL_ENABLED    = true;
const MAIL_HOST       = '127.0.0.1';
const MAIL_PORT       = 1025;
const MAIL_USERNAME   = '';   // Mailpit needs no login; never commit a real one
const MAIL_PASSWORD   = '';
const MAIL_ENCRYPTION = '';   // '' for Mailpit, or 'tls' / 'ssl' for a real SMTP server
const MAIL_FROM       = 'bookings@primordialhaven.example';
const MAIL_FROM_NAME  = 'Primordial Haven';

date_default_timezone_set('Asia/Manila');

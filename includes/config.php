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

date_default_timezone_set('Asia/Manila');

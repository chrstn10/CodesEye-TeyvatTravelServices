<?php
/**
 * Cancels pending bookings that were not paid by their payment deadline.
 *
 * Command line only. Schedule it with Windows Task Scheduler (see README.md)
 * so bookings are cancelled even when nobody visits the site:
 *   php scripts/cancel_overdue.php
 *
 * Exit code 0 on success, 1 on error.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$PH_ROOT = '';
require __DIR__ . '/../includes/bootstrap.php';

try {
    $count = cancel_overdue_bookings();
    echo date('Y-m-d H:i:s') . " Cancelled $count unpaid booking(s) past their payment deadline.\n";
    exit(0);
} catch (Throwable $ex) {
    fwrite(STDERR, date('Y-m-d H:i:s') . ' Auto-cancel failed: ' . $ex->getMessage() . "\n");
    exit(1);
}

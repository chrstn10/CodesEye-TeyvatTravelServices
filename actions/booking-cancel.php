<?php
/**
 * Action: customer cancels their own booking.
 *
 * POST only, CSRF-protected, customers only. Allowed only while the booking
 * is pending and unpaid; its seats are released immediately.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, customer only.
require_post();
verify_csrf();
$user = require_customer();

// Load the booking only if the reference is well-formed and belongs to this customer.
$ref = input($_POST, 'ref');
$booking = preg_match('/^HVN\d{6}$/', $ref)
    ? q('SELECT b.*, p.name AS package_name FROM bookings b JOIN packages p ON p.id = b.package_id
         WHERE b.booking_ref = ? AND b.user_id = ?', [$ref, $user['id']])->fetch()
    : false;
if (!$booking) {
    flash('error', 'That booking could not be found.');
    redirect('account/index.php?tab=bookings');
}
if ($booking['status'] !== 'pending' || (float) $booking['amount_paid'] > 0) {
    flash('error', 'Only pending bookings with no payment yet can be cancelled online. Please contact us for help.');
    redirect('account/booking.php?ref=' . $ref);
}

// Cancel (the status check in SQL prevents a double cancel) and notify the customer.
q("UPDATE bookings SET status = 'cancelled', cancel_reason = 'customer' WHERE id = ? AND status = 'pending'", [$booking['id']]);
notify((int) $user['id'], 'Booking cancelled', "You cancelled booking $ref for the {$booking['package_name']} Package.", 'account/booking.php?ref=' . $ref);
flash('success', "Booking $ref has been cancelled.");
redirect('account/booking.php?ref=' . $ref);

<?php
/**
 * Action: Director updates a booking's status, payment status and amount paid.
 *
 * POST only, CSRF-protected, Director only. Used by the booking queue's
 * quick update and the booking detail page. The customer is notified.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, Director only.
require_post();
verify_csrf();
require_director();

$id = input($_POST, 'id');
$booking = ctype_digit($id)
    ? q('SELECT b.*, p.name AS package_name FROM bookings b JOIN packages p ON p.id = b.package_id WHERE b.id = ?', [(int) $id])->fetch()
    : false;
if (!$booking) {
    flash('error', 'That booking could not be found.');
    back('director/index.php');
}

// Validate the new status values.
$f = new Fields();
$status = $f->add('status', v_enum(input($_POST, 'status'), ['pending', 'confirmed', 'cancelled', 'completed'], 'booking status'));
$payment = $f->add('payment_status', v_enum(input($_POST, 'payment_status'), ['unpaid', 'partial', 'paid', 'refunded'], 'payment status'));
$total = (float) $booking['total_amount'];

// Amount paid is optional on the quick form: when left out, it follows the
// payment status (full total for Paid, zero for Unpaid or Refunded).
$paidRaw = input($_POST, 'amount_paid');
if ($paidRaw === '') {
    $paid = (float) $booking['amount_paid'];
    if ($payment === 'paid') $paid = $total;
    if ($payment === 'unpaid' || $payment === 'refunded') $paid = 0.0;
} else {
    $paid = $f->add('amount_paid', v_money($paidRaw, 'amount paid', 0, $total, true));
}

// Cross-checks: the amount must match the payment status, and dates must allow the status.
if ($f->ok()) {
    if ($payment === 'paid' && abs($paid - $total) > 0.009) {
        $f->error('amount_paid', 'A fully paid booking must have the full amount (' . peso($total, true) . ') paid.');
    } elseif ($payment === 'partial' && ($paid <= 0 || $paid >= $total)) {
        $f->error('amount_paid', 'Partially paid means more than zero but less than the total.');
    } elseif ($payment === 'unpaid' && $paid > 0) {
        $f->error('amount_paid', 'An unpaid booking cannot have an amount paid.');
    }
    if ($status === 'completed' && $booking['check_in'] > date('Y-m-d')) {
        $f->error('status', 'A trip can only be marked completed once it has started.');
    }
    // Reopening a cancelled booking takes seats again, so check they are still free.
    if (in_array($status, ['pending', 'confirmed'], true) && $booking['status'] === 'cancelled') {
        $slot = q('SELECT capacity FROM package_slots WHERE id = ?', [$booking['slot_id']])->fetchColumn();
        $held = (int) q('SELECT COALESCE(SUM(guests),0) FROM bookings WHERE slot_id = ? AND status IN ' . SEAT_HOLDING, [$booking['slot_id']])->fetchColumn();
        if ($held + (int) $booking['guests'] > (int) $slot) {
            $f->error('status', 'Not enough seats left on this departure to reopen this booking.');
        }
    }
}

if (!$f->ok()) {
    flash('error', 'Booking ' . $booking['booking_ref'] . ' was not updated: ' . implode(' ', $f->errors));
    back('director/booking.php?id=' . (int) $booking['id']);
}

// Keep the original reason if it was already cancelled; clear it when the booking is reopened.
$cancelReason = $status !== 'cancelled' ? null : ($booking['status'] === 'cancelled' ? $booking['cancel_reason'] : 'director');
q('UPDATE bookings SET status = ?, payment_status = ?, amount_paid = ?, cancel_reason = ? WHERE id = ?', [$status, $payment, $paid, $cancelReason, $booking['id']]);

// Notify the customer about each change.
$ref = $booking['booking_ref'];
$link = 'account/booking.php?ref=' . $ref;
if ($status !== $booking['status']) {
    $messages = [
        'confirmed' => ['Booking Confirmed', "Great news! Your {$booking['package_name']} trip ($ref) is confirmed. See you in Teyvat!"],
        'cancelled' => ['Booking Cancelled', "Booking $ref for the {$booking['package_name']} Package has been cancelled by Primordial Haven. Contact us if you have questions."],
        'completed' => ['Trip Completed', "Thank you for traveling to {$booking['package_name']} with us! We hope to see you on your next journey."],
        'pending'   => ['Booking Back to Pending', "Booking $ref is pending again while we review it."],
    ];
    notify((int) $booking['user_id'], $messages[$status][0], $messages[$status][1], $link);
}
if ($payment !== $booking['payment_status']) {
    notify((int) $booking['user_id'], 'Payment Update',
        "Invoice {$booking['invoice_no']} is now marked " . status_label($payment) . ' (' . peso($paid, true) . ' of ' . peso($total, true) . ' received).', $link);
}

flash('success', "Booking $ref updated.");
back('director/booking.php?id=' . (int) $booking['id']);

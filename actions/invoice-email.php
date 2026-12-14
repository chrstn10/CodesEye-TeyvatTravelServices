<?php
/**
 * Action: email the customer a copy of their invoice, with the PDF attached.
 *
 * POST only, CSRF-protected, customers only, own bookings only. Sent to the
 * account's email address. Rate-limited per session: INVOICE_EMAILS_PER_WINDOW
 * sends per INVOICE_EMAIL_WINDOW seconds, and one per minute for the same booking.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/invoice.php';

// Guards: POST only, valid CSRF token, customer only.
require_post();
verify_csrf();
$user = require_customer();

// Load the booking only if the reference is well-formed and belongs to this customer.
$b = customer_invoice(input($_POST, 'ref'), (int) $user['id']);
if (!$b) {
    flash('error', 'That booking could not be found.');
    redirect('account/index.php?tab=bookings');
}
$ref = $b['booking_ref'];
$back = 'account/booking.php?ref=' . $ref;

if (!MAIL_ENABLED) {
    flash('info', 'Emailing invoices is turned off right now. Please use Download PDF instead.');
    redirect($back);
}

// Rate limit. Attempts are recorded before sending, so a failing mail server can't be hammered either.
$now = time();
$recent = array_values(array_filter($_SESSION['invoice_emails'] ?? [], function ($s) use ($now) {
    return is_array($s) && (int) $s[0] > $now - INVOICE_EMAIL_WINDOW;
}));
$sameBooking = array_filter($recent, function ($s) use ($now, $ref) {
    return $s[1] === $ref && (int) $s[0] > $now - 60;
});
if ($sameBooking || count($recent) >= INVOICE_EMAILS_PER_WINDOW) {
    $wait = $sameBooking ? 60 : (int) $recent[0][0] + INVOICE_EMAIL_WINDOW - $now;
    $minutes = max(1, (int) ceil($wait / 60));
    flash('error', 'An invoice email was sent recently. Please check your inbox, or try again in ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.');
    redirect($back);
}
$recent[] = [$now, $ref];
$_SESSION['invoice_emails'] = $recent;

$pdf = invoice_pdf($b);
$mail = invoice_email($b, $user);
$sent = $pdf !== null && send_mail($user['email'], $user['first_name'] . ' ' . $user['last_name'], $mail['subject'], $mail['html'], $mail['text'], [invoice_filename($b) => $pdf]);

if ($sent) {
    flash('success', 'Invoice ' . $b['invoice_no'] . ' was sent to ' . $user['email'] . '.');
} else {
    flash('error', 'We couldn’t send the email right now. Please try again later, or use Download PDF to save a copy.');
}
redirect($back);

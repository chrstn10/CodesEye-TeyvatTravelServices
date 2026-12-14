<?php
/**
 * Customer invoice as a PDF download (same data as the on-screen invoice).
 *
 * GET only. The booking must belong to the logged-in customer.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/invoice.php';
require_get();
$user = require_customer();

$b = customer_invoice(input($_GET, 'ref'), (int) $user['id']);
if (!$b) {
    http_response_code(404);
    render_error_page(404, 'Booking Not Found', 'We couldn’t find that booking in your account.');
}

$pdf = invoice_pdf($b);
if ($pdf === null) {
    flash('error', 'The PDF invoice isn’t available right now. Your invoice is shown below; please try the download again later.');
    redirect('account/booking.php?ref=' . $b['booking_ref']);
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . invoice_filename($b) . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;

<?php
/**
 * Automatic cancellation of bookings that were not paid by their deadline.
 *
 * Only bookings that are still pending, unpaid and with nothing paid are
 * cancelled. Partly paid bookings are left alone; the Director sees them
 * as overdue. Seats are counted only for pending and confirmed bookings,
 * so cancelling releases them.
 *
 * Runs from a throttled check during normal page visits (auto_cancel_tick(),
 * called by bootstrap.php) and from scripts/cancel_overdue.php.
 */
defined('PH_APP') or exit('No direct access.');

// Used inside SQL. The UPDATE repeats it, so a booking is never cancelled twice.
const OVERDUE_UNPAID = "status = 'pending' AND payment_status = 'unpaid' AND amount_paid = 0 AND payment_deadline < NOW()";

/**
 * Cancels every overdue unpaid booking in one transaction, notifies each
 * customer in the site, then emails them. Safe to run any number of times
 * and from several processes at once. Returns how many were cancelled.
 */
function cancel_overdue_bookings(): int
{
    $pdo = db();
    $cancelled = [];
    try {
        $pdo->beginTransaction();
        $ids = q('SELECT id FROM bookings WHERE ' . OVERDUE_UNPAID . ' ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            $changed = q("UPDATE bookings SET status = 'cancelled', cancel_reason = 'payment_overdue' WHERE id = ? AND " . OVERDUE_UNPAID, [$id])->rowCount();
            if ($changed !== 1) {
                continue;
            }
            $b = q('SELECT b.booking_ref, b.invoice_no, b.user_id, b.payment_deadline, b.check_in, b.check_out, b.guests,
                           p.name AS package_name, p.accent_color, u.email, u.first_name, u.last_name
                    FROM bookings b JOIN packages p ON p.id = b.package_id JOIN users u ON u.id = b.user_id
                    WHERE b.id = ?', [$id])->fetch();
            notify((int) $b['user_id'], 'Booking cancelled: payment not received',
                "We didn't receive payment for booking {$b['booking_ref']} ({$b['package_name']} Package) by "
                . fmt_date($b['payment_deadline'], 'M j, Y g:i A') . ', so it was cancelled and its seats were released.',
                'account/booking.php?ref=' . $b['booking_ref']);
            $cancelled[] = $b;
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    // Emails go out only after the commit, so a slow or failing mail server never holds the row locks.
    foreach ($cancelled as $b) {
        send_autocancel_email($b);
    }
    return count($cancelled);
}

/** Emails the customer that their booking was cancelled for non-payment. Failures are logged by send_mail(). */
function send_autocancel_email(array $b): void
{
    if (!MAIL_ENABLED) {
        return;
    }
    $ref = $b['booking_ref'];
    $deadline = fmt_date($b['payment_deadline'], 'F j, Y \a\t g:i A');
    $dates = fmt_date($b['check_in'], 'M j') . ' to ' . fmt_date($b['check_out'], 'M j, Y');
    $link = app_link('account/booking.php?ref=' . $ref);
    $cell = 'padding:7px 0;border-bottom:1px solid #efe8d8;';

    $html = '<p style="margin:0 0 12px;">Hi ' . e($b['first_name']) . ',</p>'
        . '<p style="margin:0 0 12px;">We didn’t receive payment for invoice ' . e($b['invoice_no']) . ' by the deadline, ' . e($deadline)
        . '. Booking <strong>' . e($ref) . '</strong> has been cancelled and its seats were released.</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 14px;font-size:14px;">'
        . '<tr><td style="' . $cell . 'color:#7a7163;">Package</td><td align="right" style="' . $cell . '">' . e($b['package_name']) . ' Package</td></tr>'
        . '<tr><td style="' . $cell . 'color:#7a7163;">Travel dates</td><td align="right" style="' . $cell . '">' . e($dates) . '</td></tr>'
        . '<tr><td style="' . $cell . 'color:#7a7163;">Travelers</td><td align="right" style="' . $cell . '">' . (int) $b['guests'] . '</td></tr>'
        . '</table>'
        . '<p style="margin:0;">Already paid? Contact our office with your proof of payment and we’ll sort it out. You’re also welcome to book this trip again while seats last.</p>'
        . email_button('View booking', $link);

    $text = "Hi {$b['first_name']},\n\n"
        . "We didn't receive payment for invoice {$b['invoice_no']} by the deadline, $deadline. "
        . "Booking $ref has been cancelled and its seats were released.\n\n"
        . "Package: {$b['package_name']} Package\nTravel dates: $dates\nTravelers: {$b['guests']}\n\n"
        . "Already paid? Contact our office with your proof of payment.\n\nView booking: $link\n\nPrimordial Haven";

    send_mail($b['email'], $b['first_name'] . ' ' . $b['last_name'], "Booking $ref cancelled: payment not received",
        email_layout('Your booking was cancelled', $html, (string) $b['accent_color']), $text);
}

/**
 * Runs cancel_overdue_bookings() at most once every AUTO_CANCEL_EVERY_SECONDS
 * from normal page visits. A stamp file remembers the last run, and a
 * non-blocking lock lets only one request at a time do the work; the others
 * carry on immediately. Errors are logged, never shown to the visitor.
 */
function auto_cancel_tick(): void
{
    $dir = dirname(__DIR__) . '/storage';
    if (!is_dir($dir) || !is_writable($dir)) {
        $dir = sys_get_temp_dir();
    }
    $file = $dir . '/autocancel-' . md5(dirname(__DIR__)) . '.stamp';
    if (is_file($file) && time() - (int) @filemtime($file) < AUTO_CANCEL_EVERY_SECONDS) {
        return;
    }
    $fh = @fopen($file, 'c+');
    if ($fh === false) {
        return;
    }
    try {
        if (!flock($fh, LOCK_EX | LOCK_NB)) {
            return;
        }
        if (time() - (int) stream_get_contents($fh) < AUTO_CANCEL_EVERY_SECONDS) {
            return;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, (string) time());
        fflush($fh);
        cancel_overdue_bookings();
    } catch (Throwable $ex) {
        error_log('[Primordial Haven] Auto-cancel check failed: ' . $ex->getMessage());
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

/** True when the booking was cancelled automatically because payment did not arrive by the deadline. */
function cancelled_for_nonpayment(array $b): bool
{
    return $b['status'] === 'cancelled' && ($b['cancel_reason'] ?? null) === 'payment_overdue';
}

/** Status pill for a booking. Automatic cancellations read "Cancelled: payment not received". */
function booking_status_badge(array $b): string
{
    if (cancelled_for_nonpayment($b)) {
        return '<span class="badge badge-cancelled">Cancelled: payment not received</span>';
    }
    return status_badge($b['status']);
}

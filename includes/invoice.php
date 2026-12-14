<?php
/**
 * Customer invoice as a PDF (Dompdf) and as an email.
 *
 * Uses the same data as the on-screen invoice on account/booking.php: the
 * booking row and its booking_items lines. Loaded only by the invoice
 * download page and the email action.
 */
defined('PH_APP') or exit('No direct access.');

/**
 * A customer's booking with its invoice lines in $b['items'], or null when
 * the reference is malformed or the booking belongs to someone else.
 */
function customer_invoice(string $ref, int $userId): ?array
{
    if (!preg_match('/^HVN\d{6}$/', $ref)) {
        return null;
    }
    $b = q('SELECT b.*, p.name AS package_name, p.duration_days, p.duration_nights, p.accent_color
            FROM bookings b JOIN packages p ON p.id = b.package_id
            WHERE b.booking_ref = ? AND b.user_id = ?', [$ref, $userId])->fetch();
    if (!$b) {
        return null;
    }
    $b['items'] = q("SELECT * FROM booking_items WHERE booking_id = ? ORDER BY item_type = 'addon', id", [$b['id']])->fetchAll();
    return $b;
}

/** "₱12,500.00" for PDFs and emails. The site's pages keep using peso(). */
function peso_sign($amount): string
{
    return "\u{20B1}" . number_format((float) $amount, 2);
}

/** Download name, e.g. "Primordial-Haven-INV-2026-000021.pdf". */
function invoice_filename(array $b): string
{
    return 'Primordial-Haven-' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $b['invoice_no']) . '.pdf';
}

/** Booking status for the invoice; automatic cancellations say why. */
function invoice_status_label(array $b): string
{
    return cancelled_for_nonpayment($b) ? 'Cancelled: payment not received' : status_label($b['status']);
}

/** Text and colours for the status pill: [label, text colour, background]. */
function invoice_status_style(array $b): array
{
    $colors = [
        'pending'   => ['#8a5a00', '#fdefc7'],
        'confirmed' => ['#1f7a44', '#dcf1e4'],
        'cancelled' => ['#b3261e', '#fbe1de'],
        'completed' => ['#57514a', '#ebe8e1'],
    ];
    [$fg, $bg] = $colors[$b['status']] ?? $colors['completed'];
    return [invoice_status_label($b), $fg, $bg];
}

/** One sentence about the payment deadline, matching the booking's state. */
function invoice_deadline_note(array $b): string
{
    $when = fmt_date($b['payment_deadline'], 'M j, Y \a\t g:i A');
    if (cancelled_for_nonpayment($b)) {
        return "Payment was due $when and was not received, so this booking was cancelled and its seats were released.";
    }
    if ($b['status'] === 'pending' && $b['payment_status'] !== 'paid') {
        $past = strtotime($b['payment_deadline']) < time();
        return $past
            ? "Payment was due $when. Please settle the balance as soon as possible or contact us."
            : "Please pay the balance by $when. Use your invoice number as the payment reference.";
    }
    if ($b['payment_status'] === 'paid') {
        return 'Paid in full. Thank you!';
    }
    return "Payment deadline: $when.";
}

/** The invoice as a standalone HTML page laid out for Dompdf (A4, CSS 2.1 tables). */
function invoice_pdf_html(array $b): string
{
    $accent = preg_match('/^#[0-9a-f]{6}$/i', (string) $b['accent_color']) ? $b['accent_color'] : '#c9962c';
    [$statusText, $statusFg, $statusBg] = invoice_status_style($b);
    $balance = (float) $b['total_amount'] - (float) $b['amount_paid'];
    $cancelledUnpaid = cancelled_for_nonpayment($b);
    $guests = (int) $b['guests'];
    $logoFile = dirname(__DIR__) . '/assets/img/logo-shadow-transparent.png';
    // Dompdf needs GD for transparent PNGs; without it the invoice is printed without the logo.
    $logo = extension_loaded('gd') && is_file($logoFile) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoFile)) : '';

    $rows = '';
    foreach ($b['items'] as $it) {
        $rows .= '<tr><td>' . e($it['description']) . '</td>'
            . '<td class="num">' . (int) $it['quantity'] . '</td>'
            . '<td class="num">' . e(peso_sign($it['unit_price'])) . '</td>'
            . '<td class="num">' . e(peso_sign($it['line_total'])) . '</td></tr>';
    }

    ob_start();
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?= e($b['invoice_no']) ?></title>
<style>
  @page { margin: 16mm 16mm 22mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.45; color: #2b2620; }
  .serif { font-family: "DejaVu Serif", serif; }
  .rule { height: 4pt; background: <?= e($accent) ?>; margin-bottom: 16pt; }
  table { border-collapse: collapse; width: 100%; }
  td, th { vertical-align: top; }
  .brand-name { font-size: 15pt; }
  .brand-sub, .muted { color: #6f685b; }
  .doc-title { font-size: 20pt; text-align: right; }
  .doc-meta { text-align: right; color: #423b30; }
  .facts { margin-top: 18pt; }
  .facts td { width: 33.3%; padding-right: 14pt; }
  .label { color: #6f685b; font-size: 7.5pt; margin-bottom: 2pt; }
  .value { margin-bottom: 9pt; }
  .pill { display: inline-block; padding: 2pt 7pt; border-radius: 7pt; line-height: 1.35; font-size: 8pt; font-weight: bold; color: <?= e($statusFg) ?>; background: <?= e($statusBg) ?>; }
  .lines { margin-top: 10pt; }
  .lines th { text-align: left; font-weight: normal; font-size: 7.5pt; color: #6f685b; padding: 0 0 5pt; border-bottom: 1pt solid #2b2620; }
  .lines td { padding: 7pt 0; border-bottom: 0.6pt solid #e4dbc7; }
  .lines td.num, .lines th.num { text-align: right; padding-left: 10pt; white-space: nowrap; }
  .totals td { padding: 4pt 0; }
  .totals td.num { text-align: right; white-space: nowrap; }
  .totals .total td { font-weight: bold; border-top: 1pt solid #2b2620; padding-top: 7pt; }
  .balance { margin-top: 8pt; border-left: 3pt solid <?= e($accent) ?>; background: #faf7f0; }
  .balance td { padding: 9pt 11pt; vertical-align: middle; }
  .balance .sub { font-size: 7.5pt; color: #6f685b; }
  .balance .amount { font-size: 15pt; text-align: right; color: <?= $cancelledUnpaid ? '#6f685b' : '#8a6206' ?>; }
  .note { margin-top: 18pt; padding: 9pt 11pt; border-radius: 6pt; background: <?= $cancelledUnpaid ? '#fbe1de' : '#faf7f0' ?>; color: <?= $cancelledUnpaid ? '#b3261e' : '#423b30' ?>; }
  .special { margin-top: 10pt; color: #423b30; }
  .footer { position: fixed; bottom: -14mm; left: 0; right: 0; font-size: 7.5pt; color: #6f685b; border-top: 0.6pt solid #e4dbc7; padding-top: 5pt; }
</style>
</head>
<body>
<div class="footer">
  <table><tr>
    <td>Primordial Haven, Teyvat Travel Services &nbsp;|&nbsp; Mondstadt Office, Springvale Road, near the City Gates &nbsp;|&nbsp; Mon to Sat, 9:00 AM to 6:00 PM</td>
    <td style="text-align:right;">Generated <?= e(date('M j, Y g:i A')) ?></td>
  </tr></table>
</div>

<div class="rule"></div>
<table>
  <tr>
    <td style="width:55%;">
      <table><tr>
        <?php if ($logo): ?><td style="width:40pt;"><img src="<?= $logo ?>" width="34" height="34" alt=""></td><?php endif; ?>
        <td><div class="serif brand-name">Primordial Haven</div><div class="brand-sub">Teyvat Travel Services</div></td>
      </tr></table>
    </td>
    <td>
      <div class="serif doc-title">Invoice</div>
      <div class="doc-meta"><?= e($b['invoice_no']) ?><br>Issued <?= e(fmt_date($b['created_at'], 'M j, Y')) ?></div>
    </td>
  </tr>
</table>

<table class="facts">
  <tr>
    <td>
      <div class="label">Billed to</div>
      <div class="value"><?= e($b['contact_first_name'] . ' ' . $b['contact_last_name']) ?><br><span class="muted"><?= e($b['contact_email']) ?><br><?= e(display_phone($b['contact_phone'])) ?></span></div>
    </td>
    <td>
      <div class="label">Booking</div>
      <div class="value"><?= e($b['booking_ref']) ?><br><?= e($b['package_name']) ?> Package<br><span class="muted"><?= e(duration_label((int) $b['duration_days'], (int) $b['duration_nights'])) ?></span></div>
      <div class="label">Travel dates</div>
      <div class="value"><?= e(fmt_date($b['check_in'], 'M j, Y')) ?> to <?= e(fmt_date($b['check_out'], 'M j, Y')) ?><br><span class="muted"><?= $guests ?> guest<?= $guests === 1 ? '' : 's' ?></span></div>
    </td>
    <td>
      <div class="label">Status</div>
      <div class="value"><span class="pill"><?= e($statusText) ?></span></div>
      <div class="label">Payment</div>
      <div class="value"><?= e(status_label($b['payment_status'])) ?></div>
      <div class="label">Payment deadline</div>
      <div class="value"><?= e(fmt_date($b['payment_deadline'], 'M j, Y g:i A')) ?></div>
    </td>
  </tr>
</table>

<table class="lines">
  <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount</th></tr></thead>
  <tbody><?= $rows ?></tbody>
</table>

<table style="margin-top:10pt;">
  <tr>
    <td style="width:52%;"></td>
    <td>
      <table class="totals">
        <tr><td class="muted">Subtotal</td><td class="num"><?= e(peso_sign($b['subtotal'])) ?></td></tr>
        <?php if ((float) $b['addons_total'] > 0): ?>
        <tr><td class="muted">Add-ons</td><td class="num"><?= e(peso_sign($b['addons_total'])) ?></td></tr>
        <?php endif; ?>
        <tr class="total"><td>Total</td><td class="num"><?= e(peso_sign($b['total_amount'])) ?></td></tr>
        <tr><td class="muted">Paid</td><td class="num"><?= e(peso_sign($b['amount_paid'])) ?></td></tr>
      </table>
      <table class="balance"><tr>
        <td><?php if ($cancelledUnpaid): ?>Balance<br><span class="sub">Not due: booking cancelled</span><?php else: ?>Balance due<?php endif; ?></td>
        <td class="serif amount"><?= e(peso_sign($balance)) ?></td>
      </tr></table>
    </td>
  </tr>
</table>

<div class="note"><?= e(invoice_deadline_note($b)) ?><?php if (!$cancelledUnpaid && $balance > 0): ?> Pay through our bank or e-wallet partners; our team confirms your booking once payment is received.<?php endif; ?></div>
<?php if ($b['special_requests']): ?>
<p class="special"><span class="muted">Special requests:</span> <?= e($b['special_requests']) ?></p>
<?php endif; ?>
</body>
</html>
<?php
    return (string) ob_get_clean();
}

/** Subject, HTML and plain-text body for the "Email me a copy" message. */
function invoice_email(array $b, array $user): array
{
    $balance = (float) $b['total_amount'] - (float) $b['amount_paid'];
    $dates = fmt_date($b['check_in'], 'M j') . ' to ' . fmt_date($b['check_out'], 'M j, Y');
    $link = app_link('account/booking.php?ref=' . $b['booking_ref']);
    $cell = 'padding:7px 0;border-bottom:1px solid #efe8d8;';
    $row = function (string $label, string $value, bool $strong = false) use ($cell): string {
        $v = $strong ? '<strong>' . $value . '</strong>' : $value;
        return '<tr><td style="' . $cell . 'color:#7a7163;">' . e($label) . '</td><td align="right" style="' . $cell . '">' . $v . '</td></tr>';
    };

    $html = '<p style="margin:0 0 12px;">Hi ' . e($user['first_name']) . ',</p>'
        . '<p style="margin:0 0 12px;">Here’s a copy of invoice <strong>' . e($b['invoice_no']) . '</strong> for booking ' . e($b['booking_ref'])
        . '. The PDF is attached.</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 14px;font-size:14px;">'
        . $row('Package', e($b['package_name']) . ' Package')
        . $row('Travel dates', e($dates))
        . $row('Guests', (string) (int) $b['guests'])
        . $row('Status', e(invoice_status_label($b)))
        . $row('Total', e(peso_sign($b['total_amount'])))
        . $row('Paid', e(peso_sign($b['amount_paid'])))
        . $row(cancelled_for_nonpayment($b) ? 'Balance (not due)' : 'Balance due', e(peso_sign($balance)), true)
        . '</table>'
        . '<p style="margin:0;">' . e(invoice_deadline_note($b)) . '</p>'
        . email_button('View booking', $link);

    $text = "Hi {$user['first_name']},\n\n"
        . "Here's a copy of invoice {$b['invoice_no']} for booking {$b['booking_ref']}. The PDF is attached.\n\n"
        . "Package: {$b['package_name']} Package\nTravel dates: $dates\nGuests: {$b['guests']}\n"
        . 'Status: ' . invoice_status_label($b) . "\n"
        . 'Total: ' . peso_sign($b['total_amount']) . "\nPaid: " . peso_sign($b['amount_paid']) . "\nBalance: " . peso_sign($balance) . "\n\n"
        . invoice_deadline_note($b) . "\n\nView booking: $link\n\nPrimordial Haven";

    return [
        'subject' => 'Invoice ' . $b['invoice_no'] . ' for booking ' . $b['booking_ref'],
        'html'    => email_layout('Your invoice', $html, (string) $b['accent_color']),
        'text'    => $text,
    ];
}

/** Renders the invoice PDF. Returns null (and logs why) when Dompdf is missing or fails. */
function invoice_pdf(array $b): ?string
{
    if (!load_vendor()) {
        return null;
    }
    try {
        $options = new Dompdf\Options();
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setChroot(dirname(__DIR__));
        // Dompdf caches font metrics on first use; keep that out of vendor/ (storage/ is git-ignored).
        $cache = dirname(__DIR__) . '/storage';
        $options->setFontCache(is_dir($cache) && is_writable($cache) ? $cache : sys_get_temp_dir());
        $dompdf = new Dompdf\Dompdf($options);
        $dompdf->loadHtml(invoice_pdf_html($b), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->addInfo('Title', 'Invoice ' . $b['invoice_no']);
        $dompdf->addInfo('Author', 'Primordial Haven');
        $dompdf->render();
        return $dompdf->output();
    } catch (Throwable $ex) {
        error_log('[Primordial Haven] Invoice PDF for ' . $b['booking_ref'] . ' failed: ' . $ex->getMessage());
        return null;
    }
}

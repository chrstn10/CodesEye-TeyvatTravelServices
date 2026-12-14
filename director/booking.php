<?php
/**
 * Director booking detail: full record, status and payment update form,
 * invoice lines and passenger list.
 *
 * GET only, Director only.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_director();

$id = input($_GET, 'id');
$b = ctype_digit($id)
    ? q('SELECT b.*, p.name AS package_name, p.slug, s.capacity, s.status AS slot_status,
                u.first_name AS acct_first, u.last_name AS acct_last, u.email AS acct_email
         FROM bookings b
         JOIN packages p ON p.id = b.package_id
         JOIN package_slots s ON s.id = b.slot_id
         JOIN users u ON u.id = b.user_id
         WHERE b.id = ?', [(int) $id])->fetch()
    : false;
if (!$b) {
    http_response_code(404);
    render_error_page(404, 'Booking Not Found', 'That booking does not exist.');
}
$items = q("SELECT * FROM booking_items WHERE booking_id = ? ORDER BY item_type = 'addon', id", [$b['id']])->fetchAll();
$passengers = q('SELECT * FROM passengers WHERE booking_id = ? ORDER BY is_lead DESC, id', [$b['id']])->fetchAll();
$held = (int) q('SELECT COALESCE(SUM(guests),0) FROM bookings WHERE slot_id = ? AND status IN ' . SEAT_HOLDING, [$b['slot_id']])->fetchColumn();
$overdue = $b['status'] === 'pending' && $b['payment_status'] !== 'paid' && strtotime($b['payment_deadline']) < time();

director_page_start('Booking ' . $b['booking_ref'], 'dashboard', $user);
?>
<a class="back-link" href="<?= e(url('director/index.php')) ?>">&larr; Booking Queue</a>
<div class="console-title">
  <div>
    <h1><?= e($b['booking_ref']) ?> <?= booking_status_badge($b) ?> <?= status_badge($b['payment_status']) ?></h1>
    <p class="muted">Invoice <?= e($b['invoice_no']) ?> &middot; booked <?= e(fmt_date($b['created_at'], 'M j, Y g:i A')) ?></p>
  </div>
</div>

<?php if ($overdue): ?>
<p class="alert alert-error">Payment deadline passed on <?= e(fmt_date($b['payment_deadline'], 'M j, Y g:i A')) ?>. Consider cancelling to release <?= (int) $b['guests'] ?> seat(s).</p>
<?php elseif (cancelled_for_nonpayment($b)): ?>
<p class="alert alert-error">Cancelled automatically: no payment was received by <?= e(fmt_date($b['payment_deadline'], 'M j, Y g:i A')) ?>. The seats were released.</p>
<?php endif; ?>

<div class="booking-grid">
  <section class="panel">
    <div class="panel-head"><h2>Trip &amp; Customer</h2></div>
    <dl class="ref-grid">
      <div><dt>Package</dt><dd><?= nation_icon($b['slug']) ?> <?= e($b['package_name']) ?></dd></div>
      <div><dt>Departure</dt><dd><?= e(fmt_date($b['check_in'])) ?> &ndash; <?= e(fmt_date($b['check_out'])) ?></dd></div>
      <div><dt>Departure Seats</dt><dd><?= $held ?> / <?= (int) $b['capacity'] ?> held &middot; <?= e(status_label($b['slot_status'])) ?></dd></div>
      <div><dt>Guests</dt><dd><?= (int) $b['guests'] ?> &times; <?= e(peso($b['price_per_person'])) ?></dd></div>
      <div><dt>Lead Contact</dt><dd><?= e($b['contact_first_name'] . ' ' . $b['contact_last_name']) ?><br><?= e($b['contact_email']) ?><br><?= e(display_phone($b['contact_phone'])) ?></dd></div>
      <div><dt>Account</dt><dd><?= e($b['acct_first'] . ' ' . $b['acct_last']) ?><br><?= e($b['acct_email']) ?></dd></div>
      <div><dt>Payment Deadline</dt><dd><?= e(fmt_date($b['payment_deadline'], 'M j, Y g:i A')) ?></dd></div>
      <div><dt>Last Updated</dt><dd><?= e(fmt_date($b['updated_at'], 'M j, Y g:i A')) ?></dd></div>
    </dl>
    <?php if ($b['special_requests']): ?>
    <p class="special-note"><strong>Special Requests:</strong> <?= e($b['special_requests']) ?></p>
    <?php endif; ?>
    <div class="table-scroll">
      <table class="invoice-lines">
        <thead><tr><th>Item</th><th class="num inv-col">Qty</th><th class="num inv-col">Unit</th><th class="num">Amount</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
          <tr><td><?= e($it['description']) ?><span class="inv-line-qty"><?= (int) $it['quantity'] ?> &times; <?= e(peso($it['unit_price'], true)) ?></span></td><td class="num inv-col"><?= (int) $it['quantity'] ?></td><td class="num inv-col"><?= e(peso($it['unit_price'], true)) ?></td><td class="num"><?= e(peso($it['line_total'], true)) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="invoice-total"><th colspan="3">Total</th><td class="num"><?= e(peso($b['total_amount'], true)) ?></td></tr>
          <tr><th colspan="3">Paid</th><td class="num"><?= e(peso($b['amount_paid'], true)) ?></td></tr>
          <tr class="invoice-balance"><th colspan="3">Balance</th><td class="num"><?= e(peso((float) $b['total_amount'] - (float) $b['amount_paid'], true)) ?></td></tr>
        </tfoot>
      </table>
    </div>
  </section>

  <aside class="panel booking-side">
    <h2>Update Booking</h2>
    <form method="post" action="<?= e(url('actions/director-booking-update.php')) ?>" class="stack-form" data-confirm="The customer will be notified about status or payment changes." data-confirm-title="Save Booking Changes?" data-confirm-ok="Save Changes" data-confirm-icon="save">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
      <input type="hidden" name="return" value="director/booking.php?id=<?= (int) $b['id'] ?>">
      <div class="field">
        <label for="u-status">Booking Status</label>
        <select class="pill-input" id="u-status" name="status">
          <?php foreach (['pending', 'confirmed', 'cancelled', 'completed'] as $s): ?><option value="<?= $s ?>"<?= $b['status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="u-pay">Payment Status</label>
        <select class="pill-input" id="u-pay" name="payment_status">
          <?php foreach (['unpaid', 'partial', 'paid', 'refunded'] as $s): ?><option value="<?= $s ?>"<?= $b['payment_status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="u-paid">Amount Paid (PHP)</label>
        <input class="pill-input" type="number" id="u-paid" name="amount_paid" min="0" max="<?= e((string) $b['total_amount']) ?>" step="0.01" value="<?= e((string) $b['amount_paid']) ?>">
        <p class="field-hint">Must match the payment status (full total when Paid).</p>
      </div>
      <button type="submit" class="pill-btn pill-btn-gold">Save Update</button>
    </form>
    <p class="muted small">The customer is notified of status and payment changes.</p>
  </aside>
</div>

<section class="panel">
  <div class="panel-head">
    <h2>Passengers (<?= count($passengers) ?> / <?= (int) $b['guests'] ?>)</h2>
    <a href="<?= e(url('director/passengers.php?booking=' . urlencode($b['booking_ref']))) ?>">Manage &rarr;</a>
  </div>
  <?php if (!$passengers): ?>
  <p class="muted">No passenger records yet.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="data-table">
      <thead><tr><th>Name</th><th>Birthdate</th><th>Gender</th><th>Nationality</th><th>ID No.</th><th>Special Needs</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($passengers as $p): ?>
        <tr>
          <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?><?= $p['is_lead'] ? ' <span class="badge badge-lead">Lead</span>' : '' ?></td>
          <td><?= e(fmt_date($p['birthdate'])) ?></td>
          <td><?= e(gender_label($p['gender'])) ?></td>
          <td><?= e($p['nationality'] ?: '—') ?></td>
          <td><?= e($p['id_number'] ?: '—') ?></td>
          <td><?= e($p['special_needs'] ?: '—') ?></td>
          <td><a href="<?= e(url('director/passengers.php?edit=' . (int) $p['id'])) ?>">Edit</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php director_page_end();

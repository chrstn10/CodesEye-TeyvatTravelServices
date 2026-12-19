<?php
/**
 * Customer booking detail: itemized invoice, payment countdown, passenger
 * details (editable until departure) and the cancel button.
 *
 * GET only. The booking must belong to the logged-in customer.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_customer();

$ref = input($_GET, 'ref');
$b = preg_match('/^HVN\d{6}$/', $ref)
    ? q('SELECT b.*, p.name AS package_name, p.slug, p.hero_image, p.duration_days, p.duration_nights, p.page_url
         FROM bookings b JOIN packages p ON p.id = b.package_id
         WHERE b.booking_ref = ? AND b.user_id = ?', [$ref, $user['id']])->fetch()
    : false;
if (!$b) {
    http_response_code(404);
    render_error_page(404, 'Booking Not Found', 'We couldn’t find that booking in your account.');
}

$items = q('SELECT * FROM booking_items WHERE booking_id = ? ORDER BY item_type = \'addon\', id', [$b['id']])->fetchAll();
$passengers = q('SELECT * FROM passengers WHERE booking_id = ? ORDER BY is_lead DESC, id', [$b['id']])->fetchAll();

$today = date('Y-m-d');
$editable = in_array($b['status'], ['pending', 'confirmed'], true) && $b['check_in'] > $today;
$canCancel = $b['status'] === 'pending' && (float) $b['amount_paid'] <= 0;
$deadlineOpen = $b['status'] === 'pending' && $b['payment_status'] !== 'paid';
$balance = (float) $b['total_amount'] - (float) $b['amount_paid'];

$form = recall_form('passengers');
$fIn = $form['input'];
$fErr = $form['errors'];

// Rows for the form: existing passengers, then empty slots up to the guest count.
$rows = [];
foreach ($passengers as $p) {
    $rows['e' . $p['id']] = $p;
}
for ($i = count($passengers); $i < (int) $b['guests']; $i++) {
    $rows['n' . $i] = ['id' => '', 'first_name' => '', 'last_name' => '', 'birthdate' => '', 'gender' => '', 'nationality' => '', 'id_number' => '', 'special_needs' => '', 'is_lead' => 0];
}
$complete = count(array_filter($passengers, 'passenger_complete'));

customer_page_start('Booking ' . $b['booking_ref']);
?>
<div class="account-wrap account-wrap-narrow">
  <a class="back-link" href="<?= e(url('account/index.php?tab=bookings')) ?>">&larr; My Bookings</a>

  <section class="booking-hero" style="background-image: linear-gradient(180deg, rgba(20, 18, 14, 0.1), rgba(20, 18, 14, 0.82)), url('<?= e(url('assets/img/' . $b['hero_image'])) ?>')">
    <div>
      <p class="eyebrow"><?= nation_icon($b['slug']) ?> <?= e(duration_label((int) $b['duration_days'], (int) $b['duration_nights'])) ?></p>
      <h1><?= e($b['package_name']) ?> Package</h1>
      <p><?= e(fmt_date($b['check_in'], 'D, M j, Y')) ?> &ndash; <?= e(fmt_date($b['check_out'], 'D, M j, Y')) ?> &middot; <?= (int) $b['guests'] ?> traveler<?= (int) $b['guests'] === 1 ? '' : 's' ?></p>
    </div>
    <div class="booking-hero-badges"><?= booking_status_badge($b) ?> <?= status_badge($b['payment_status']) ?></div>
  </section>

  <?php if ($deadlineOpen): ?>
  <section class="deadline-banner" data-countdown-wrap>
    <div>
      <strong>Payment due <?= e(fmt_date($b['payment_deadline'], 'D, M j, Y \a\t g:i A')) ?></strong>
      <p>Your seats are held until then. Unpaid bookings may be cancelled after the deadline. Balance: <?= e(peso($balance, true)) ?>.</p>
    </div>
    <div class="deadline-timer" data-countdown="<?= e(iso_datetime($b['payment_deadline'])) ?>" data-countdown-done="Overdue" aria-live="polite">&nbsp;</div>
  </section>
  <?php elseif (cancelled_for_nonpayment($b)): ?>
  <section class="deadline-banner is-overdue" role="status">
    <div>
      <strong>Cancelled: Payment Not Received</strong>
      <p>We didn’t receive payment by <?= e(fmt_date($b['payment_deadline'], 'D, M j, Y \a\t g:i A')) ?>, so this booking was cancelled and its seats were released. Already paid? Contact our office with your proof of payment.</p>
    </div>
    <a class="pill-btn pill-btn-light" href="<?= e(url($b['page_url'] ?: 'packages.php')) ?>">Book This Trip Again</a>
  </section>
  <?php endif; ?>

  <div class="booking-grid">
    <section class="panel invoice" aria-labelledby="invoice-title">
      <div class="panel-head">
        <h2 id="invoice-title">Invoice</h2>
        <span class="muted"><?= e($b['invoice_no']) ?></span>
      </div>
      <dl class="ref-grid">
        <div><dt>Booking ID</dt><dd><?= e($b['booking_ref']) ?></dd></div>
        <div><dt>Booked On</dt><dd><?= e(fmt_date($b['created_at'], 'M j, Y g:i A')) ?></dd></div>
        <div><dt>Lead Contact</dt><dd><?= e($b['contact_first_name'] . ' ' . $b['contact_last_name']) ?></dd></div>
        <div><dt>Contact</dt><dd><?= e($b['contact_email']) ?><br><?= e(display_phone($b['contact_phone'])) ?></dd></div>
      </dl>
      <div class="table-scroll">
        <table class="invoice-lines">
          <thead><tr><th scope="col">Item</th><th scope="col" class="num inv-col">Qty</th><th scope="col" class="num inv-col">Unit Price</th><th scope="col" class="num">Amount</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
              <td><?= e($it['description']) ?><span class="inv-line-qty"><?= (int) $it['quantity'] ?> &times; <?= e(peso($it['unit_price'], true)) ?></span></td>
              <td class="num inv-col"><?= (int) $it['quantity'] ?></td>
              <td class="num inv-col"><?= e(peso($it['unit_price'], true)) ?></td>
              <td class="num"><?= e(peso($it['line_total'], true)) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><th scope="row" colspan="3">Subtotal</th><td class="num"><?= e(peso($b['subtotal'], true)) ?></td></tr>
            <?php if ((float) $b['addons_total'] > 0): ?>
            <tr><th scope="row" colspan="3">Add-Ons</th><td class="num"><?= e(peso($b['addons_total'], true)) ?></td></tr>
            <?php endif; ?>
            <tr class="invoice-total"><th scope="row" colspan="3">Total</th><td class="num"><?= e(peso($b['total_amount'], true)) ?></td></tr>
            <tr><th scope="row" colspan="3">Paid</th><td class="num"><?= e(peso($b['amount_paid'], true)) ?></td></tr>
            <tr class="invoice-balance"><th scope="row" colspan="3">Balance Due</th><td class="num"><?= e(peso($balance, true)) ?></td></tr>
          </tfoot>
        </table>
      </div>
      <?php if ($b['special_requests']): ?>
      <p class="special-note"><strong>Special Requests:</strong> <?= e($b['special_requests']) ?></p>
      <?php endif; ?>
      <?php if (!cancelled_for_nonpayment($b)): ?>
      <p class="muted small">Pay through our bank or e-wallet partners using your invoice number as the reference. Our team confirms your booking once payment is received.</p>
      <?php endif; ?>
      <div class="invoice-actions">
        <a class="pill-btn pill-btn-cream" href="<?= e(url('account/invoice-pdf.php?ref=' . $b['booking_ref'])) ?>">Download PDF</a>
        <form method="post" action="<?= e(url('actions/invoice-email.php')) ?>" data-confirm="We’ll send invoice <?= e($b['invoice_no']) ?> as a PDF to <?= e($user['email']) ?>." data-confirm-title="Email This Invoice?" data-confirm-ok="Send Email" data-confirm-cancel="Not Now">
          <?= csrf_field() ?>
          <input type="hidden" name="ref" value="<?= e($b['booking_ref']) ?>">
          <button type="submit" class="pill-btn pill-btn-cream">Email Me a Copy</button>
        </form>
      </div>
    </section>

    <aside class="panel booking-side">
      <h2>Trip Summary</h2>
      <ul class="summary-list">
        <li><span>Check-In</span><strong><?= e(fmt_date($b['check_in'])) ?></strong></li>
        <li><span>Check-Out</span><strong><?= e(fmt_date($b['check_out'])) ?></strong></li>
        <li><span>Travelers</span><strong><?= (int) $b['guests'] ?></strong></li>
        <li><span>Passenger records</span><strong><?= count($passengers) ?> / <?= (int) $b['guests'] ?> (<?= $complete ?> complete)</strong></li>
      </ul>
      <?php if ($b['page_url']): ?>
      <a class="pill-btn pill-btn-cream" href="<?= e(url($b['page_url'])) ?>">View Itinerary</a>
      <?php endif; ?>
      <?php if ($canCancel): ?>
      <form method="post" action="<?= e(url('actions/booking-cancel.php')) ?>" data-confirm="Your <?= e($b['package_name']) ?> trip on <?= e(fmt_date($b['check_in'], 'M j, Y')) ?> will be cancelled and the seats released. This can’t be undone." data-confirm-title="Cancel Booking <?= e($b['booking_ref']) ?>?" data-confirm-ok="Yes, Cancel Booking" data-confirm-cancel="Keep Booking" data-confirm-tone="danger">
        <?= csrf_field() ?>
        <input type="hidden" name="ref" value="<?= e($b['booking_ref']) ?>">
        <button type="submit" class="pill-btn btn-danger-outline">Cancel Booking</button>
      </form>
      <?php endif; ?>
    </aside>
  </div>

  <section class="panel" id="passengers" aria-labelledby="pax-title">
    <div class="panel-head">
      <h2 id="pax-title">Passenger Records</h2>
      <span class="muted"><?= $editable ? 'Editable until departure day' : 'Locked' ?></span>
    </div>
    <?php if ($editable): ?>
    <p class="muted small">Names must match each traveler’s valid ID. Birthdate, nationality and ID number help us prepare permits and insurance.</p>
    <form method="post" action="<?= e(url('actions/passengers-save.php')) ?>" class="pax-form" novalidate data-confirm="Check that names match each traveler’s valid ID." data-confirm-title="Save Passenger Details?" data-confirm-ok="Save Passengers" data-confirm-icon="save">
      <?= csrf_field() ?>
      <input type="hidden" name="ref" value="<?= e($b['booking_ref']) ?>">
      <?php $n = 0; foreach ($rows as $key => $p):
          $n++;
          $in = isset($fIn[$key]) && is_array($fIn[$key]) ? $fIn[$key] : [];
          $er = $fErr[$key] ?? [];
          $name = function ($field) use ($key) { return 'p[' . $key . '][' . $field . ']'; };
          $idp = 'pax-' . $key . '-';
      ?>
      <fieldset class="pax-row<?= $p['id'] === '' ? ' pax-row-new' : '' ?>">
        <legend>Traveler <?= $n ?><?= !empty($p['is_lead']) ? ' <span class="badge badge-lead">Lead</span>' : '' ?><?= $p['id'] === '' ? ' <span class="muted">(not yet added)</span>' : '' ?></legend>
        <input type="hidden" name="<?= e($name('id')) ?>" value="<?= e((string) $p['id']) ?>">
        <div class="pax-grid">
          <div class="field">
            <label for="<?= e($idp) ?>first">First Name</label>
            <input class="pill-input" id="<?= e($idp) ?>first" name="<?= e($name('first_name')) ?>" maxlength="60" value="<?= e(old($in, 'first_name', $p['first_name'])) ?>"<?= invalid_attr($er, 'first_name') ?>>
            <?= field_error($er, 'first_name') ?>
          </div>
          <div class="field">
            <label for="<?= e($idp) ?>last">Last Name</label>
            <input class="pill-input" id="<?= e($idp) ?>last" name="<?= e($name('last_name')) ?>" maxlength="60" value="<?= e(old($in, 'last_name', $p['last_name'])) ?>"<?= invalid_attr($er, 'last_name') ?>>
            <?= field_error($er, 'last_name') ?>
          </div>
          <div class="field">
            <label for="<?= e($idp) ?>birth">Birthdate</label>
            <input class="pill-input" type="date" id="<?= e($idp) ?>birth" name="<?= e($name('birthdate')) ?>" min="1900-01-01" max="<?= e($today) ?>" value="<?= e(old($in, 'birthdate', $p['birthdate'])) ?>"<?= invalid_attr($er, 'birthdate') ?>>
            <?= field_error($er, 'birthdate') ?>
          </div>
          <div class="field">
            <label for="<?= e($idp) ?>gender">Gender</label>
            <?php $g = old($in, 'gender', $p['gender']); ?>
            <select class="pill-input" id="<?= e($idp) ?>gender" name="<?= e($name('gender')) ?>"<?= invalid_attr($er, 'gender') ?>>
              <option value="">—</option>
              <?php foreach (PASSENGER_GENDERS as $opt): ?>
              <option value="<?= e($opt) ?>"<?= $g === $opt ? ' selected' : '' ?>><?= e(gender_label($opt)) ?></option>
              <?php endforeach; ?>
            </select>
            <?= field_error($er, 'gender') ?>
          </div>
          <div class="field">
            <label for="<?= e($idp) ?>nat">Nationality</label>
            <input class="pill-input" id="<?= e($idp) ?>nat" name="<?= e($name('nationality')) ?>" maxlength="60" value="<?= e(old($in, 'nationality', $p['nationality'])) ?>"<?= invalid_attr($er, 'nationality') ?>>
            <?= field_error($er, 'nationality') ?>
          </div>
          <div class="field">
            <label for="<?= e($idp) ?>idno">Passport / ID No.</label>
            <input class="pill-input" id="<?= e($idp) ?>idno" name="<?= e($name('id_number')) ?>" maxlength="40" value="<?= e(old($in, 'id_number', $p['id_number'])) ?>"<?= invalid_attr($er, 'id_number') ?>>
            <?= field_error($er, 'id_number') ?>
          </div>
          <div class="field field-wide">
            <label for="<?= e($idp) ?>needs">Special Needs <span class="muted">(optional)</span></label>
            <input class="pill-input" id="<?= e($idp) ?>needs" name="<?= e($name('special_needs')) ?>" maxlength="200" value="<?= e(old($in, 'special_needs', $p['special_needs'])) ?>"<?= invalid_attr($er, 'special_needs') ?>>
            <?= field_error($er, 'special_needs') ?>
          </div>
        </div>
      </fieldset>
      <?php endforeach; ?>
      <button type="submit" class="pill-btn pill-btn-gold">Save Passenger Details</button>
    </form>
    <?php elseif (!$passengers): ?>
    <p class="muted">No passenger records.</p>
    <?php else: ?>
    <div class="table-scroll">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Birthdate</th><th>Gender</th><th>Nationality</th><th>ID No.</th><th>Special Needs</th></tr></thead>
        <tbody>
          <?php foreach ($passengers as $p): ?>
          <tr>
            <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?><?= $p['is_lead'] ? ' <span class="badge badge-lead">Lead</span>' : '' ?></td>
            <td><?= e(fmt_date($p['birthdate'])) ?></td>
            <td><?= e(gender_label($p['gender'])) ?></td>
            <td><?= e($p['nationality'] ?: '—') ?></td>
            <td><?= e($p['id_number'] ?: '—') ?></td>
            <td><?= e($p['special_needs'] ?: '—') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
</div>
<?php customer_page_end();

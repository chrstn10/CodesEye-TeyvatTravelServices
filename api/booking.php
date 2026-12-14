<?php
/**
 * API: create a booking (POST, JSON). Logged-in customers only.
 *
 * Body: firstName, lastName, email, phone, package, slotId, guests,
 *       travelers [{first, last}], addons [ids], special.
 *
 * 1. Validates every field; nothing from the browser is trusted, prices included.
 * 2. In one transaction, locks the departure row (SELECT ... FOR UPDATE),
 *    counts the seats already taken, then saves the booking, invoice lines
 *    and passengers. If two customers want the last seats, the second one
 *    waits for the lock and then sees the updated count.
 * 3. Returns the booking reference, invoice number, total and payment deadline.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

// Guards: POST only, valid CSRF token, logged-in customer.
require_post();
verify_csrf();

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'message' => 'Please log in to book a trip.'], 401);
}
if ($user['role'] !== 'customer') {
    json_response(['ok' => false, 'message' => 'Director accounts cannot make bookings. Please use a customer account.'], 403);
}

$in = json_input();
$f = new Fields();

/* ---------- 1. Validate input before touching the database ---------- */
$first = $f->add('firstName', v_name(input($in, 'firstName'), 'first name'));
$last  = $f->add('lastName', v_name(input($in, 'lastName'), 'last name'));
$email = $f->add('email', v_email(input($in, 'email')));
$phone = $f->add('phone', v_phone(input($in, 'phone')));
[$slotId, $slotErr] = v_int(input($in, 'slotId'), 'departure date', 1, PHP_INT_MAX);
if ($slotErr) {
    $f->error('slot', 'Please choose a departure date.');
}
$guests = $f->add('guests', v_int(input($in, 'guests'), 'number of guests', 1, MAX_GUESTS_PER_BOOKING));
$special = $f->add('special', v_optional_text(input($in, 'special'), 'special requests', 500));

$slug = input($in, 'package');
$pkg = ($slug !== '' && preg_match('/^[a-z][a-z0-9-]*$/', $slug)) ? package_by_slug($slug) : null;
if (!$pkg || !(int) $pkg['is_active']) {
    $f->error('package', 'Please choose an available package.');
}

// Travelers: exactly one valid first and last name per guest.
$travelers = [];
$rawTravelers = $in['travelers'] ?? [];
if (!is_array($rawTravelers) || ($guests && count($rawTravelers) !== $guests)) {
    $f->error('travelers', 'Please enter one name for every traveler.');
} else {
    foreach (array_values($rawTravelers) as $i => $t) {
        $tf = is_array($t) ? input($t, 'first') : '';
        $tl = is_array($t) ? input($t, 'last') : '';
        [$tf, $e1] = v_name($tf, 'first name');
        [$tl, $e2] = v_name($tl, 'last name');
        if ($e1 || $e2) {
            $f->error('travelers', 'Traveler ' . ($i + 1) . ': please enter a valid first and last name.');
            break;
        }
        $travelers[] = [$tf, $tl];
    }
}

// Add-ons: whole-number IDs only, duplicates ignored.
$addonIds = [];
$rawAddons = $in['addons'] ?? [];
if (!is_array($rawAddons) || count($rawAddons) > 20) {
    $f->error('addons', 'Please choose valid additional services.');
} else {
    foreach ($rawAddons as $a) {
        if (!is_string($a) || !ctype_digit($a)) {
            $f->error('addons', 'Please choose valid additional services.');
            break;
        }
        $addonIds[(int) $a] = true;
    }
}

// Guest count must fit the package's group size.
if ($pkg && $guests) {
    if ($guests < (int) $pkg['min_guests'] || $guests > (int) $pkg['max_guests']) {
        $f->error('guests', 'The ' . $pkg['name'] . ' package takes ' . $pkg['min_guests'] . '–' . $pkg['max_guests'] . ' guests per booking.');
    }
}

if (!$f->ok()) {
    json_response(['ok' => false, 'message' => 'Please check the highlighted fields.', 'errors' => $f->errors], 422);
}

// Load the chosen add-ons; any that are no longer offered stop the booking.
$addons = [];
if ($addonIds) {
    $marks = implode(',', array_fill(0, count($addonIds), '?'));
    $addons = q("SELECT * FROM addons WHERE is_active = 1 AND id IN ($marks)", array_keys($addonIds))->fetchAll();
    if (count($addons) !== count($addonIds)) {
        json_response(['ok' => false, 'message' => 'One of the additional services is no longer offered. Please review your additional services.', 'refresh' => true], 409);
    }
}

/* ---------- 2. Lock the departure, count seats, save everything ---------- */
$pdo = db();
try {
    $pdo->beginTransaction();

    $slot = q('SELECT * FROM package_slots WHERE id = ? AND package_id = ? FOR UPDATE', [$slotId, $pkg['id']])->fetch();
    if (!$slot) {
        $pdo->rollBack();
        json_response(['ok' => false, 'message' => 'That departure date is not part of this package.', 'errors' => ['slot' => 'Please choose a departure date from the list.'], 'refresh' => true], 409);
    }
    $held = (int) q('SELECT COALESCE(SUM(guests), 0) FROM bookings WHERE slot_id = ? AND status IN ' . SEAT_HOLDING, [$slotId])->fetchColumn();
    $slotView = decorate_slot($slot + ['seats_booked' => $held, 'duration_nights' => $pkg['duration_nights']]);

    // Refuse closed, sold-out or too-soon departures, and over-capacity requests.
    if (!$slotView['bookable']) {
        $pdo->rollBack();
        $why = [
            'closed'  => 'This departure has been closed by the Director.',
            'soldout' => 'Sorry, this departure just sold out.',
            'cutoff'  => 'Bookings for this date have closed (departure is too soon).',
        ][$slotView['state']] ?? 'This departure is not available.';
        json_response(['ok' => false, 'message' => $why . ' Please choose another date.', 'errors' => ['slot' => $why], 'refresh' => true], 409);
    }
    if ($guests > $slotView['seats_left']) {
        $pdo->rollBack();
        $msg = 'Only ' . $slotView['seats_left'] . ' seat' . ($slotView['seats_left'] === 1 ? '' : 's') . ' left on this date.';
        json_response(['ok' => false, 'message' => $msg, 'errors' => ['guests' => $msg], 'refresh' => true], 409);
    }

    // Prices always come from the database, never from the browser.
    $price = (float) $pkg['price_per_person'];
    $subtotal = round($price * $guests, 2);
    $lines = [['package', null, $pkg['name'] . ' Package (' . pkg_duration($pkg) . ')', $guests, $price]];
    $addonsTotal = 0.0;
    foreach ($addons as $a) {
        $qty = $a['pricing'] === 'per_person' ? $guests : 1;
        $lines[] = ['addon', (int) $a['id'], $a['name'], $qty, (float) $a['price']];
        $addonsTotal += $qty * (float) $a['price'];
    }
    $total = round($subtotal + $addonsTotal, 2);

    $checkIn = $slot['departure_date'];
    $checkOut = $slotView['return_date'];
    // Payment is due 3 days from now, but no later than 7 days before departure.
    $due = min(strtotime('+' . PAYMENT_DAYS_AFTER_BOOKING . ' days 23:59:00'), strtotime($checkIn . ' -' . PAYMENT_DAYS_BEFORE_TRIP . ' days 23:59:00'));
    $deadline = date('Y-m-d H:i:s', $due);

    q('INSERT INTO bookings (user_id, package_id, slot_id, contact_first_name, contact_last_name, contact_email, contact_phone,
                             check_in, check_out, guests, price_per_person, subtotal, addons_total, total_amount,
                             special_requests, payment_deadline)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [$user['id'], $pkg['id'], $slotId, $first, $last, $email, $phone,
       $checkIn, $checkOut, $guests, $price, $subtotal, $addonsTotal, $total, $special, $deadline]);
    $bookingId = (int) $pdo->lastInsertId();

    // Readable references built from the new ID, e.g. HVN000026 / INV-2026-000026.
    $ref = sprintf('HVN%06d', $bookingId);
    $invoice = sprintf('INV-%s-%06d', date('Y'), $bookingId);
    q('UPDATE bookings SET booking_ref = ?, invoice_no = ? WHERE id = ?', [$ref, $invoice, $bookingId]);

    // Invoice lines and passengers (the first traveler is the lead).
    $itemStmt = $pdo->prepare('INSERT INTO booking_items (booking_id, item_type, addon_id, description, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($lines as $l) {
        $itemStmt->execute([$bookingId, $l[0], $l[1], $l[2], $l[3], $l[4], round($l[3] * $l[4], 2)]);
    }
    $passStmt = $pdo->prepare('INSERT INTO passengers (booking_id, first_name, last_name, is_lead) VALUES (?, ?, ?, ?)');
    foreach ($travelers as $i => $t) {
        $passStmt->execute([$bookingId, $t[0], $t[1], $i === 0 ? 1 : 0]);
    }

    notify((int) $user['id'], 'Booking Received',
        "We received booking $ref for the {$pkg['name']} Package. Please settle invoice $invoice before " . fmt_date($deadline, 'M j, Y g:i A') . '.',
        "account/booking.php?ref=$ref");

    $pdo->commit();
// Undo everything on any error; show details only in debug mode.
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (APP_DEBUG) {
        throw $ex;
    }
    json_response(['ok' => false, 'message' => 'Sorry, we couldn’t save your booking. Please try again.'], 500);
}

json_response([
    'ok' => true,
    'booking' => [
        'ref'           => $ref,
        'invoice'       => $invoice,
        'total'         => $total,
        'deadline'      => iso_datetime($deadline),
        'deadlineLabel' => fmt_date($deadline, 'M j, Y g:i A'),
    ],
], 201);

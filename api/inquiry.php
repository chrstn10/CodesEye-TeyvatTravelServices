<?php
/**
 * API: send a travel inquiry to the Director (POST, JSON).
 *
 * Body: firstName, lastName, email, phone, guests, destination, budget, message.
 * Visitors can send inquiries too, so no login is needed. Saved inquiries
 * appear in Director Portal > Inquiries.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';

require_post();
verify_csrf();
if (is_director()) {
    // Inquiries go to the Director, so a Director can't send one.
    json_response(['ok' => false, 'message' => 'Directors receive inquiries in the portal and can’t send one.'], 403);
}

$in = json_input();
$f = new Fields();
$first   = $f->add('firstName', v_name(input($in, 'firstName'), 'first name'));
$last    = $f->add('lastName', v_name(input($in, 'lastName'), 'last name'));
$email   = $f->add('email', v_email(input($in, 'email')));
$phone   = $f->add('phone', v_phone(input($in, 'phone')));
$guests  = $f->add('guests', v_int(input($in, 'guests'), 'number of guests', 1, 50, false));
$budget  = $f->add('budget', v_money(input($in, 'budget'), 'budget', 1, 100000000, false));
$message = $f->add('message', v_required_text(input($in, 'message'), 'message', 1500));

// Destination is optional: a listed nation or 'others'.
$dest = input($in, 'destination');
if ($dest !== '' && $dest !== 'others' && !package_by_slug($dest)) {
    $f->error('destination', 'Please choose one of the listed nations, or "Others".');
}

if (!$f->ok()) {
    json_response(['ok' => false, 'message' => 'Please check the highlighted fields.', 'errors' => $f->errors], 422);
}

// Link the inquiry to the account when the sender is logged in.
$user = current_user();
q('INSERT INTO inquiries (user_id, first_name, last_name, email, phone, guests, destination, budget, message)
   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
  [$user ? $user['id'] : null, $first, $last, $email, $phone, $guests, $dest !== '' ? $dest : null, $budget, $message]);

json_response(['ok' => true], 201);

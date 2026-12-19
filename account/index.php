<?php
/**
 * Customer portal: profile overview, My Bookings, notifications and settings.
 *
 * GET only. Every query is limited to the logged-in customer's own records.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_customer();
$uid = (int) $user['id'];

$tabs = ['overview' => 'Overview', 'bookings' => 'My Bookings', 'notifications' => 'Notifications', 'settings' => 'Account Settings'];
$tab = input($_GET, 'tab');
if (!isset($tabs[$tab])) {
    $tab = 'overview';
}
$today = date('Y-m-d');

$bookings = q("SELECT b.*, p.name AS package_name, p.slug, p.hero_image, p.duration_days, p.duration_nights,
                      (SELECT COUNT(*) FROM passengers x WHERE x.booking_id = b.id) AS passenger_count
               FROM bookings b JOIN packages p ON p.id = b.package_id
               WHERE b.user_id = ?
               ORDER BY b.check_in ASC", [$uid])->fetchAll();

$current = [];
$past = [];
foreach ($bookings as $b) {
    $isCurrent = in_array($b['status'], ['pending', 'confirmed'], true) && $b['check_out'] >= $today;
    if ($isCurrent) {
        $current[] = $b;
    } else {
        $past[] = $b;
    }
}
$past = array_reverse($past); // Most recent first.

$stats = [
    'total'    => count($bookings),
    'upcoming' => count(array_filter($current, function ($b) { return $b['status'] === 'confirmed'; })),
    'pending'  => count(array_filter($current, function ($b) { return $b['status'] === 'pending' && $b['payment_status'] !== 'paid'; })),
    'spent'    => array_sum(array_map(function ($b) { return (float) $b['amount_paid']; }, $bookings)),
];
$nextTrip = $current[0] ?? null;

$notifications = q('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50', [$uid])->fetchAll();
$unread = count(array_filter($notifications, function ($n) { return !$n['is_read']; }));

$profileForm = recall_form('profile');
$passwordForm = recall_form('password');
$pIn = $profileForm['input'];
$pErr = $profileForm['errors'];
$sErr = $passwordForm['errors'];
if ($pErr || $sErr) {
    $tab = 'settings';
}

$view = input($_GET, 'view') === 'past' ? 'past' : 'current';

/** Prints one trip card for My Bookings (status, dates, total, payment due). */
function booking_card(array $b, string $today): void
{
    $deadlineOpen = $b['status'] === 'pending' && $b['payment_status'] !== 'paid';
    $days = days_until($b['check_in']);
    ?>
    <article class="trip-card">
      <a class="trip-card-media" href="<?= e(url('account/booking.php?ref=' . $b['booking_ref'])) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e(url('assets/img/' . $b['hero_image'])) ?>" alt="" loading="lazy">
        <?= nation_icon($b['slug']) ?>
      </a>
      <div class="trip-card-body">
        <div class="trip-card-top">
          <h3><?= e($b['package_name']) ?> Package</h3>
          <?= booking_status_badge($b) ?>
        </div>
        <p class="trip-card-ref">Booking <strong><?= e($b['booking_ref']) ?></strong> &middot; booked <?= e(fmt_date($b['created_at'])) ?></p>
        <dl class="trip-card-facts">
          <div><dt>Travel Dates</dt><dd class="trip-dates"><?= e(fmt_date($b['check_in'], 'M j')) ?> &ndash; <?= e(fmt_date($b['check_out'])) ?></dd></div>
          <div><dt>Travelers</dt><dd><?= (int) $b['guests'] ?></dd></div>
          <div><dt>Total</dt><dd><?= e(peso($b['total_amount'])) ?></dd></div>
          <div><dt>Payment</dt><dd><?= status_badge($b['payment_status']) ?></dd></div>
        </dl>
        <?php if ($deadlineOpen): ?>
        <p class="trip-card-deadline" data-countdown-wrap>
          Pay by <strong><?= e(fmt_date($b['payment_deadline'], 'M j, Y g:i A')) ?></strong>
          &middot; <span data-countdown="<?= e(iso_datetime($b['payment_deadline'])) ?>" data-countdown-done="Payment Overdue">&nbsp;</span>
        </p>
        <?php elseif ($b['status'] === 'confirmed' && $days >= 0): ?>
        <p class="trip-card-countdown"><?= $days === 0 ? 'Departs today!' : 'Departs in <strong>' . $days . '</strong> day' . ($days === 1 ? '' : 's') ?></p>
        <?php elseif (cancelled_for_nonpayment($b)): ?>
        <p class="trip-card-deadline is-overdue">Payment wasn’t received by <strong><?= e(fmt_date($b['payment_deadline'], 'M j, Y g:i A')) ?></strong>, so this booking was cancelled.</p>
        <?php endif; ?>
        <?php if (in_array($b['status'], ['pending', 'confirmed'], true) && (int) $b['passenger_count'] < (int) $b['guests']): ?>
        <p class="trip-card-warn">Passenger details missing for <?= (int) $b['guests'] - (int) $b['passenger_count'] ?> traveler(s).</p>
        <?php endif; ?>
        <a class="pill-btn pill-btn-gold trip-card-btn" href="<?= e(url('account/booking.php?ref=' . $b['booking_ref'])) ?>">View Booking Details</a>
      </div>
    </article>
<?php
}

customer_page_start($tabs[$tab]);
?>
<section class="account-hero">
  <div class="account-hero-inner">
    <span class="avatar avatar-lg" aria-hidden="true"><?= e(initials($user['first_name'], $user['last_name'])) ?></span>
    <div>
      <p class="eyebrow">Welcome Back, Traveler</p>
      <h1><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
      <p class="account-hero-meta"><?= e($user['email']) ?> &middot; <?= e(display_phone($user['phone'])) ?> &middot; member since <?= e(fmt_date($user['created_at'], 'F Y')) ?></p>
    </div>
    <a href="<?= e(url('packages.php')) ?>" class="pill-btn pill-btn-gold account-hero-cta">Plan a New Trip</a>
  </div>
  <nav class="account-tabs" aria-label="Account sections">
    <?php foreach ($tabs as $key => $label): ?>
    <a href="<?= e(url('account/index.php?tab=' . $key)) ?>"<?= $key === $tab ? ' class="active" aria-current="page"' : '' ?>>
      <?= e($label) ?><?php if ($key === 'notifications' && $unread): ?> <span class="menu-count"><?= $unread ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </nav>
</section>

<div class="account-wrap">
<?php if ($tab === 'overview'): ?>
  <section class="stat-grid" aria-label="Your travel at a glance">
    <div class="stat-card"><span class="stat-label">Total Bookings</span><strong class="stat-value"><?= $stats['total'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Upcoming Trips</span><strong class="stat-value"><?= $stats['upcoming'] ?></strong></div>
    <div class="stat-card<?= $stats['pending'] ? ' stat-card-alert' : '' ?>"><span class="stat-label">Trips to Pay</span><strong class="stat-value"><?= $stats['pending'] ?></strong></div>
    <div class="stat-card"><span class="stat-label">Paid Trips Amount</span><strong class="stat-value stat-value-sm"><?= e(peso($stats['spent'])) ?></strong></div>
  </section>

  <div class="overview-grid">
    <section class="panel">
      <div class="panel-head"><h2>Next Journey</h2><a href="<?= e(url('account/index.php?tab=bookings')) ?>">All Bookings &rarr;</a></div>
      <?php if ($nextTrip): booking_card($nextTrip, $today); else: ?>
      <div class="empty-state">
        <p>No upcoming trips yet. Seven nations are waiting for you.</p>
        <a href="<?= e(url('packages.php')) ?>" class="pill-btn pill-btn-gold">Browse Packages</a>
      </div>
      <?php endif; ?>
    </section>
    <section class="panel">
      <div class="panel-head"><h2>Latest Updates</h2><a href="<?= e(url('account/index.php?tab=notifications')) ?>">See All &rarr;</a></div>
      <?php if (!$notifications): ?>
      <p class="muted">Nothing new yet.</p>
      <?php else: ?>
      <ul class="notif-list notif-list-compact">
        <?php foreach (array_slice($notifications, 0, 4) as $n): ?>
        <li class="notif<?= $n['is_read'] ? '' : ' notif-unread' ?>">
          <strong><?= e(notification_title($n['title'])) ?></strong>
          <p><?= e($n['message']) ?></p>
          <time datetime="<?= e(iso_datetime($n['created_at'])) ?>"><?= e(fmt_date($n['created_at'], 'M j, g:i A')) ?></time>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>

<?php elseif ($tab === 'bookings'): ?>
  <div class="segmented" role="tablist" aria-label="Booking period">
    <a role="tab" href="<?= e(url('account/index.php?tab=bookings')) ?>" aria-selected="<?= $view === 'current' ? 'true' : 'false' ?>"<?= $view === 'current' ? ' class="active"' : '' ?>>Current (<?= count($current) ?>)</a>
    <a role="tab" href="<?= e(url('account/index.php?tab=bookings&view=past')) ?>" aria-selected="<?= $view === 'past' ? 'true' : 'false' ?>"<?= $view === 'past' ? ' class="active"' : '' ?>>Past &amp; cancelled (<?= count($past) ?>)</a>
  </div>
  <?php $list = $view === 'past' ? $past : $current; ?>
  <?php if (!$list): ?>
  <div class="empty-state">
    <p><?= $view === 'past' ? 'No past trips yet.' : 'You have no current bookings.' ?></p>
    <a href="<?= e(url('packages.php')) ?>" class="pill-btn pill-btn-gold">Find a Departure</a>
  </div>
  <?php else: ?>
  <div class="trip-list">
    <?php foreach ($list as $b) { booking_card($b, $today); } ?>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'notifications'): ?>
  <section class="panel">
    <div class="panel-head">
      <h2>Notifications</h2>
      <?php if ($unread): ?>
      <form method="post" action="<?= e(url('actions/notifications-read.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="link-btn">Mark All as Read</button>
      </form>
      <?php endif; ?>
    </div>
    <?php if (!$notifications): ?>
    <p class="muted">You have no notifications.</p>
    <?php else: ?>
    <ul class="notif-list">
      <?php foreach ($notifications as $n): ?>
      <li class="notif<?= $n['is_read'] ? '' : ' notif-unread' ?>">
        <div class="notif-body">
          <strong><?= e(notification_title($n['title'])) ?></strong>
          <p><?= e($n['message']) ?></p>
          <time datetime="<?= e(iso_datetime($n['created_at'])) ?>"><?= e(fmt_date($n['created_at'], 'M j, Y g:i A')) ?></time>
        </div>
        <div class="notif-actions">
          <?php if ($n['link'] && preg_match('#^account/booking\.php\?ref=HVN\d{6}$#', $n['link'])): ?>
          <a href="<?= e(url($n['link'])) ?>">View</a>
          <?php endif; ?>
          <?php if (!$n['is_read']): ?>
          <form method="post" action="<?= e(url('actions/notifications-read.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
            <button type="submit" class="link-btn">Mark Read</button>
          </form>
          <?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

<?php else: ?>
  <div class="settings-grid">
    <section class="panel" id="profile">
      <div class="panel-head"><h2>Profile</h2></div>
      <form method="post" action="<?= e(url('actions/account-profile.php')) ?>" class="stack-form" novalidate data-confirm="Your name, email and mobile number will be updated." data-confirm-title="Save Profile Changes?" data-confirm-ok="Save Changes" data-confirm-icon="save">
        <?= csrf_field() ?>
        <div class="form-row-2">
          <div class="field">
            <label for="pf-first">First Name</label>
            <input class="pill-input" id="pf-first" name="first_name" maxlength="60" required value="<?= e(old($pIn, 'first_name', $user['first_name'])) ?>"<?= invalid_attr($pErr, 'first_name') ?>>
            <?= field_error($pErr, 'first_name') ?>
          </div>
          <div class="field">
            <label for="pf-last">Last Name</label>
            <input class="pill-input" id="pf-last" name="last_name" maxlength="60" required value="<?= e(old($pIn, 'last_name', $user['last_name'])) ?>"<?= invalid_attr($pErr, 'last_name') ?>>
            <?= field_error($pErr, 'last_name') ?>
          </div>
        </div>
        <div class="field">
          <label for="pf-email">Email</label>
          <input class="pill-input" type="email" id="pf-email" name="email" maxlength="120" required value="<?= e(old($pIn, 'email', $user['email'])) ?>"<?= invalid_attr($pErr, 'email') ?>>
          <?= field_error($pErr, 'email') ?>
        </div>
        <div class="field">
          <label for="pf-phone">Mobile Number</label>
          <input class="pill-input" type="tel" id="pf-phone" name="phone" maxlength="16" required placeholder="09XXXXXXXXX" value="<?= e(old($pIn, 'phone', $user['phone'])) ?>"<?= invalid_attr($pErr, 'phone') ?>>
          <?= field_error($pErr, 'phone') ?>
        </div>
        <button type="submit" class="pill-btn pill-btn-gold">Save Changes</button>
      </form>
    </section>

    <section class="panel" id="security">
      <div class="panel-head"><h2>Log-In &amp; Security</h2></div>
      <p class="muted">Last login: <?= e(fmt_date($user['last_login_at'], 'M j, Y g:i A')) ?></p>
      <form method="post" action="<?= e(url('actions/account-password.php')) ?>" class="stack-form" novalidate autocomplete="off" data-confirm="You’ll use the new password the next time you log in." data-confirm-title="Change Your Password?" data-confirm-ok="Change Password" data-confirm-tone="warn" data-confirm-icon="key">
        <?= csrf_field() ?>
        <div class="field">
          <label for="pw-current">Current Password</label>
          <input class="pill-input" type="password" id="pw-current" name="current_password" required autocomplete="current-password"<?= invalid_attr($sErr, 'current_password') ?>>
          <?= field_error($sErr, 'current_password') ?>
        </div>
        <div class="field">
          <label for="pw-new">New Password</label>
          <input class="pill-input" type="password" id="pw-new" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password"<?= invalid_attr($sErr, 'new_password') ?>>
          <p class="field-hint">8–72 characters with at least one letter and one number.</p>
          <?= field_error($sErr, 'new_password') ?>
        </div>
        <div class="field">
          <label for="pw-confirm">Confirm New Password</label>
          <input class="pill-input" type="password" id="pw-confirm" name="confirm_password" required autocomplete="new-password"<?= invalid_attr($sErr, 'confirm_password') ?>>
          <?= field_error($sErr, 'confirm_password') ?>
        </div>
        <button type="submit" class="pill-btn pill-btn-gold">Change Password</button>
      </form>
    </section>
  </div>
<?php endif; ?>
</div>
<?php customer_page_end();

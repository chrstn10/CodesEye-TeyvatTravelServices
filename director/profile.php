<?php
/**
 * Director profile: name, username, email, mobile number and password.
 *
 * GET only, Director only. Forms post to actions/director-profile.php and
 * actions/account-password.php.
 */
$PH_ROOT = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_get();
$user = require_director();

$profileForm = recall_form('director-profile');
$passwordForm = recall_form('password');
$pIn = $profileForm['input'];
$pErr = $profileForm['errors'];
$sErr = $passwordForm['errors'];

$stats = q("SELECT (SELECT COUNT(*) FROM packages WHERE is_active = 1) AS packages,
                   (SELECT COUNT(*) FROM package_slots WHERE departure_date >= CURDATE()) AS departures,
                   (SELECT COUNT(*) FROM bookings WHERE status = 'pending') AS pending,
                   (SELECT COUNT(*) FROM inquiries WHERE status = 'new') AS inquiries")->fetch();

director_page_start('My Profile', 'profile', $user);
?>
<div class="console-title">
  <div>
    <h1>My Profile</h1>
    <p class="muted">Your Director account details and log-in security.</p>
  </div>
</div>

<section class="panel profile-card">
  <span class="avatar avatar-lg" aria-hidden="true"><?= e(initials($user['first_name'], $user['last_name'])) ?></span>
  <div class="profile-card-main">
    <h2><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
    <p class="muted">Director &middot; @<?= e((string) $user['username']) ?></p>
    <dl class="profile-card-meta">
      <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
      <div><dt>Mobile</dt><dd><?= e(display_phone($user['phone'])) ?></dd></div>
      <div><dt>Member Since</dt><dd><?= e(fmt_date($user['created_at'], 'F Y')) ?></dd></div>
      <div><dt>Last Login</dt><dd><?= e(fmt_date($user['last_login_at'], 'M j, Y g:i A')) ?></dd></div>
    </dl>
  </div>
  <ul class="profile-card-stats" aria-label="Your workload">
    <li><a href="<?= e(url('director/packages.php')) ?>"><strong><?= (int) $stats['packages'] ?></strong><span>Active Packages</span></a></li>
    <li><a href="<?= e(url('director/packages.php')) ?>"><strong><?= (int) $stats['departures'] ?></strong><span>Upcoming Departures</span></a></li>
    <li><a href="<?= e(url('director/index.php?status=pending')) ?>"><strong><?= (int) $stats['pending'] ?></strong><span>Pending Bookings</span></a></li>
    <li><a href="<?= e(url('director/inquiries.php?status=new')) ?>"><strong><?= (int) $stats['inquiries'] ?></strong><span>New Inquiries</span></a></li>
  </ul>
</section>

<div class="settings-grid">
  <section class="panel" id="profile">
    <div class="panel-head"><h2>Profile Details</h2></div>
    <form method="post" action="<?= e(url('actions/director-profile.php')) ?>" class="stack-form" novalidate data-confirm="If you change the username, use the new one the next time you log in." data-confirm-title="Save Profile Changes?" data-confirm-ok="Save Changes" data-confirm-icon="save">
      <?= csrf_field() ?>
      <div class="form-row-2">
        <div class="field">
          <label for="dp-first">First Name</label>
          <input class="pill-input" id="dp-first" name="first_name" maxlength="60" required value="<?= e(old($pIn, 'first_name', $user['first_name'])) ?>"<?= invalid_attr($pErr, 'first_name') ?>>
          <?= field_error($pErr, 'first_name') ?>
        </div>
        <div class="field">
          <label for="dp-last">Last Name</label>
          <input class="pill-input" id="dp-last" name="last_name" maxlength="60" required value="<?= e(old($pIn, 'last_name', $user['last_name'])) ?>"<?= invalid_attr($pErr, 'last_name') ?>>
          <?= field_error($pErr, 'last_name') ?>
        </div>
      </div>
      <div class="field">
        <label for="dp-user">Username</label>
        <input class="pill-input" id="dp-user" name="username" maxlength="30" required autocomplete="username" value="<?= e(old($pIn, 'username', (string) $user['username'])) ?>"<?= invalid_attr($pErr, 'username') ?>>
        <p class="field-hint">Used to log in. 3–30 lowercase letters, numbers, dots or underscores.</p>
        <?= field_error($pErr, 'username') ?>
      </div>
      <div class="field">
        <label for="dp-email">Email</label>
        <input class="pill-input" type="email" id="dp-email" name="email" maxlength="120" required value="<?= e(old($pIn, 'email', $user['email'])) ?>"<?= invalid_attr($pErr, 'email') ?>>
        <?= field_error($pErr, 'email') ?>
      </div>
      <div class="field">
        <label for="dp-phone">Mobile Number</label>
        <input class="pill-input" type="tel" id="dp-phone" name="phone" maxlength="16" required placeholder="09XXXXXXXXX" value="<?= e(old($pIn, 'phone', $user['phone'])) ?>"<?= invalid_attr($pErr, 'phone') ?>>
        <?= field_error($pErr, 'phone') ?>
      </div>
      <button type="submit" class="pill-btn pill-btn-gold">Save Changes</button>
    </form>
  </section>

  <section class="panel" id="security">
    <div class="panel-head"><h2>Log-In &amp; Security</h2></div>
    <form method="post" action="<?= e(url('actions/account-password.php')) ?>" class="stack-form" novalidate autocomplete="off" data-confirm="You’ll use the new password the next time you log in." data-confirm-title="Change Your Password?" data-confirm-ok="Change Password" data-confirm-tone="warn" data-confirm-icon="key">
      <?= csrf_field() ?>
      <div class="field">
        <label for="dpw-current">Current Password</label>
        <input class="pill-input" type="password" id="dpw-current" name="current_password" required autocomplete="current-password"<?= invalid_attr($sErr, 'current_password') ?>>
        <?= field_error($sErr, 'current_password') ?>
      </div>
      <div class="field">
        <label for="dpw-new">New Password</label>
        <input class="pill-input" type="password" id="dpw-new" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password"<?= invalid_attr($sErr, 'new_password') ?>>
        <p class="field-hint">8–72 characters with at least one letter and one number.</p>
        <?= field_error($sErr, 'new_password') ?>
      </div>
      <div class="field">
        <label for="dpw-confirm">Confirm New Password</label>
        <input class="pill-input" type="password" id="dpw-confirm" name="confirm_password" required autocomplete="new-password"<?= invalid_attr($sErr, 'confirm_password') ?>>
        <?= field_error($sErr, 'confirm_password') ?>
      </div>
      <button type="submit" class="pill-btn pill-btn-gold">Change Password</button>
    </form>
  </section>
</div>
<?php director_page_end();

<?php
/**
 * Shared page parts for the public website.
 *
 * Header and account area, footer, flash messages, nation-page widgets,
 * script tags and error pages. Every dynamic value is printed through e().
 */
defined('PH_APP') or exit('No direct access.');

/** Inner SVG paths of each nation's element icon, keyed by package URL key. */
function nation_icon_paths(): array
{
    return [
        'mondstadt' => ['Anemo (Wind)', '<path d="M3 8h11a3 3 0 1 0-3-3"/><path d="M3 12h15a3 3 0 1 1-3 3"/><path d="M3 16h8"/>'],
        'liyue'     => ['Geo (Rock)', '<path d="M12 3l7 6-7 12-7-12z"/><path d="M5 9h14"/>'],
        'inazuma'   => ['Electro (Lightning)', '<path d="M13 3 6 13h5l-2 8 7-10h-5l2-8z"/>'],
        'sumeru'    => ['Dendro (Nature)', '<path d="M19 5C14 5 8 9 6 15c-1 3 1 5 4 4 6-2 10-8 10-13 0-.5-.5-1-1-1Z"/><path d="M8 18c2-4 6-8 10-10"/>'],
        'fontaine'  => ['Hydro (Water)', '<path d="M12 3s7 8 7 13a7 7 0 0 1-14 0c0-5 7-13 7-13Z"/>'],
        'natlan'    => ['Pyro (Fire)', '<path d="M12 2c2 3-1 4-1 7 0 1.5 1 2 2 2 1.5 0 2-1.5 2-3 2 2 3 5 3 7a6 6 0 0 1-12 0c0-5 4-8 6-13Z"/>'],
        'snezhnaya' => ['Cryo (Ice)', '<path d="M12 3v18M4.5 7.5l15 9M19.5 7.5l-15 9"/>'],
    ];
}

/** Element icon for a nation (a compass for packages without one). */
function nation_icon(string $slug, bool $colored = true): string
{
    $icons = nation_icon_paths();
    [$title, $paths] = $icons[$slug] ?? ['Destination', '<circle cx="12" cy="12" r="8"/><path d="m15 9-2 4-4 2 2-4z"/>'];
    $class = 'nation-icon' . ($colored ? ' nation-icon-' . e($slug) : '');
    return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><title>'
        . e($title) . '</title>' . $paths . '</svg>';
}

/** Active packages that have their own nation page, for the Nations menu and the footer. */
function nation_pages(): array
{
    return array_values(array_filter(all_packages(true), function ($p) {
        return !empty($p['page_url']);
    }));
}

/** Meta tags the scripts rely on: the CSRF token and the site root. */
function render_head_meta(): void
{
    echo '<meta name="csrf-token" content="' . e(csrf_token()) . '">' . "\n";
    echo '<meta name="ph-root" content="' . e(url('')) . '">' . "\n";
}

/** Website header with navigation and account area. $active: 'home', 'packages' or a nation's URL key. */
function render_site_header(string $active = ''): void
{
    $nations = nation_pages();
    $nationActive = false;
    foreach ($nations as $n) {
        if ($n['slug'] === $active) {
            $nationActive = true;
        }
    }
    ?>
  <header class="site-header">
    <div class="nav-wrap">
      <a href="<?= e(url('index.php')) ?>" class="logo" title="Return to Home">
        <img class="logo-mark" src="<?= e(url('assets/img/logo-shadow-transparent.png')) ?>" alt="Primordial Haven">Primordial Haven</a>
      <div class="nav-right">
        <nav class="primary-nav" id="primary-nav" aria-label="Main">
          <a href="<?= e(url('index.php')) ?>"<?= $active === 'home' ? ' class="active" aria-current="page"' : '' ?>>Home</a>
          <div class="nav-dropdown">
            <button type="button" class="nav-dropdown-toggle<?= $nationActive ? ' active' : '' ?>">Nations</button>
            <div class="nav-dropdown-menu">
              <?php foreach ($nations as $n): ?>
              <a href="<?= e(url($n['page_url'])) ?>"<?= $n['slug'] === $active ? ' class="active" aria-current="page"' : '' ?>><?= nation_icon($n['slug']) ?><?= e($n['name']) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <a href="<?= e(url('packages.php')) ?>"<?= $active === 'packages' ? ' class="active" aria-current="page"' : '' ?>>Packages</a>
        </nav>
        <?php render_account_area(); ?>
        <button type="button" class="nav-menu-btn" aria-expanded="false" aria-controls="primary-nav" aria-label="Open menu">
          <span class="nav-menu-bars" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
      </div>
    </div>
  </header>
<?php
    render_flashes();
}

/**
 * Right side of the header: a Log in button for guests, the bell and
 * profile menu for customers, or a Director Portal button.
 */
function render_account_area(): void
{
    $u = current_user();
    if ($u === null) {
        ?>
        <div class="account-area">
          <a href="#login" class="nav-auth nav-auth-primary" data-open-form="login">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <span>Log in</span>
          </a>
        </div>
<?php
        return;
    }
    $isDirector = $u['role'] === 'director';
    $unread = $isDirector ? 0 : unread_count((int) $u['id']);
    $name = $u['first_name'] . ' ' . $u['last_name'];
    ?>
        <div class="account-area">
          <?php if ($isDirector): ?>
          <a href="<?= e(url('director/index.php')) ?>" class="nav-auth nav-auth-primary">Director Portal</a>
          <?php else: ?>
          <a href="<?= e(url('account/index.php?tab=notifications')) ?>" class="nav-bell" aria-label="Notifications<?= $unread ? ', ' . (int) $unread . ' unread' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            <?php if ($unread): ?><span class="nav-bell-count" aria-hidden="true"><?= $unread > 9 ? '9+' : (int) $unread ?></span><?php endif; ?>
          </a>
          <?php endif; ?>
          <div class="profile-menu">
            <button type="button" class="profile-btn" aria-haspopup="true" aria-expanded="false" aria-controls="profile-menu-list">
              <span class="avatar" aria-hidden="true"><?= e(initials($u['first_name'], $u['last_name'])) ?></span>
              <span class="profile-btn-name"><?= e($u['first_name']) ?></span>
              <span class="sr-only">Open account menu</span>
            </button>
            <div class="profile-menu-list" id="profile-menu-list" hidden>
              <div class="profile-menu-head">
                <strong><?= e($name) ?></strong>
                <span><?= e($isDirector ? 'Director' : $u['email']) ?></span>
              </div>
              <?php if ($isDirector): ?>
              <a href="<?= e(url('director/index.php')) ?>">Dashboard</a>
              <a href="<?= e(url('director/packages.php')) ?>">Packages &amp; Slots</a>
              <a href="<?= e(url('director/profile.php')) ?>">My Profile</a>
              <?php else: ?>
              <a href="<?= e(url('account/index.php')) ?>">My Profile</a>
              <a href="<?= e(url('account/index.php?tab=bookings')) ?>">My Bookings</a>
              <a href="<?= e(url('account/index.php?tab=notifications')) ?>">Notifications<?php if ($unread): ?> <span class="menu-count"><?= (int) $unread ?></span><?php endif; ?></a>
              <a href="<?= e(url('account/index.php?tab=settings')) ?>">Account Settings</a>
              <?php endif; ?>
              <form method="post" action="<?= e(url('actions/logout.php')) ?>" data-confirm="You’ll need to log in again to see your bookings." data-confirm-title="Log Out of Primordial Haven?" data-confirm-ok="Log Out" data-confirm-tone="warn" data-confirm-icon="logout">
                <?= csrf_field() ?>
                <button type="submit">Log Out</button>
              </form>
            </div>
          </div>
        </div>
<?php
}

/** Prints queued flash messages (dismissible, top of the page). */
function render_flashes(): void
{
    $flashes = take_flashes();
    if (!$flashes) {
        return;
    }
    echo '<div class="flash-stack" role="status" aria-live="polite">';
    foreach ($flashes as $f) {
        $type = in_array($f['type'], ['success', 'error', 'info'], true) ? $f['type'] : 'info';
        echo '<div class="flash flash-' . $type . '"><span>' . e($f['message']) . '</span>'
           . '<button type="button" class="flash-close" aria-label="Dismiss">&times;</button></div>';
    }
    echo '</div>';
}

/** Website footer: about, nation links and contact details. */
function render_site_footer(): void
{
    ?>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <img class="footer-logo" src="<?= e(url('assets/img/logo-shadow-transparent.png')) ?>" alt="Primordial Haven">
          <h4>Primordial Haven</h4>
          <p style="color:#cfc6b3;font-size:0.9rem;max-width:38ch;">
            An independent travel agency founded by a former traveler, curating
            guided journeys across all seven nations of Teyvat, from the
            windswept hills of Mondstadt to the frozen frontier of Snezhnaya.
          </p>
        </div>
        <div>
          <h4>Our Nations</h4>
          <ul>
            <?php foreach (nation_pages() as $n): ?>
            <li><a href="<?= e(url($n['page_url'])) ?>"><?= nation_icon($n['slug']) ?><?= e($n['name']) ?></a></li>
            <?php endforeach; ?>
            <li><a href="<?= e(url('packages.php')) ?>">All Packages &amp; Dates &rarr;</a></li>
          </ul>
        </div>
        <div>
          <h4>Get In Touch</h4>
          <ul>
            <li><a class="footer-contact-link" href="https://www.facebook.com/PrimordialHaven" target="_blank" rel="noopener noreferrer" aria-label="Facebook: Primordial Haven (opens in a new tab)">
              <span class="footer-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8a0 0 0 0 1 0 0Z"/></svg>
              </span><span>Facebook: Primordial Haven</span></a></li>
            <li><a class="footer-contact-link" href="https://www.instagram.com/primordialhaven/" target="_blank" rel="noopener noreferrer" aria-label="Instagram: @primordialhaven (opens in a new tab)">
              <span class="footer-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="0.6" fill="currentColor"/></svg>
              </span><span>Instagram: @primordialhaven</span></a></li>
            <li><a class="footer-contact-link" href="https://www.tiktok.com/@primordialhaven" target="_blank" rel="noopener noreferrer" aria-label="TikTok: @primordialhaven (opens in a new tab)">
              <span class="footer-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.4 2.8 2.3 4.6 5 4.8"/></svg>
              </span><span>TikTok: @primordialhaven</span></a></li>
            <li><a class="footer-contact-link" href="<?= e(url('index.php#contact')) ?>">
              <span class="footer-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s7-7.5 7-12a7 7 0 1 0-14 0c0 4.5 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg>
              </span><span>Address: Mondstadt Office<br>Springvale Road, near the City Gates, Mondstadt, Teyvat</span></a></li>
            <li><a class="footer-contact-link" href="<?= e(url('index.php#contact')) ?>">
              <span class="footer-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
              </span><span>Office Hours: Monday &ndash; Saturday, 9:00 AM &ndash; 6:00 PM</span></a></li>
            <li><a href="#inquire" data-open-form="inquiry">Send Us an Inquiry &rarr;</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-note">
        <span>&copy; <?= date('Y') ?> Primordial Haven. Concept project for academic purposes only, not an active commercial booking site.</span>
      </div>
      <p class="disclosure" style="margin-top:14px;">
        Imagery disclosure: nation photos are in-game screenshots used for educational and local
        presentation purposes only, per the course's content use policy, and are not intended for
        public deployment. No AI-generated images are used on this site.
      </p>
    </div>
  </footer>
<?php
}

/** Nation page notice shown when the Director has hidden or deleted the package. */
function render_package_notice(array $pkg): void
{
    if (pkg_bookable($pkg)) {
        return;
    }
    echo '<p class="package-notice" role="status">This package is not open for booking right now. '
       . 'Send us an inquiry and we&rsquo;ll let you know when new dates open.</p>';
}

/** Nation page list of upcoming departures with seats left, read live from the database. */
function render_departures(array $pkg, int $limit = 4): void
{
    if (!pkg_bookable($pkg)) {
        return;
    }
    $slots = array_values(array_filter(upcoming_slots((int) $pkg['id']), function ($s) {
        return $s['state'] !== 'closed';
    }));
    echo '<div class="departures">';
    echo '<p class="departures-title">Upcoming Departures</p>';
    if (!$slots) {
        echo '<p class="departures-empty">No dates are open yet. Send an inquiry to be notified.</p></div>';
        return;
    }
    echo '<ul class="departure-list">';
    foreach (array_slice($slots, 0, $limit) as $s) {
        echo '<li class="departure departure-' . e($s['state']) . '">'
           . '<span class="departure-date">' . e(fmt_date($s['departure_date'], 'M j, Y')) . '</span>'
           . '<span class="departure-seats">' . e(slot_state_label($s)) . '</span></li>';
    }
    echo '</ul>';
    if (count($slots) > $limit) {
        echo '<a class="departures-more" href="' . e(url('packages.php?q=' . urlencode($pkg['name']))) . '">See All ' . count($slots) . ' Dates &rarr;</a>';
    }
    echo '</div>';
}

/**
 * Outputs the data the forms need, then the shared scripts.
 * $extra lists page-specific scripts (file names in assets/js/), loaded first.
 */
function render_scripts(array $extra = []): void
{
    $u = current_user();
    $session = $u === null ? ['loggedIn' => false] : [
        'loggedIn'  => true,
        'role'      => $u['role'],
        'firstName' => $u['first_name'],
        'lastName'  => $u['last_name'],
        'email'     => $u['email'],
        'phone'     => $u['phone'] ? display_phone($u['phone']) : '',
    ];
    echo '<script>window.PH_ROOT = ' . json_for_script(url('')) . ';'
       . 'window.PH_SESSION = ' . json_for_script($session) . ';'
       . 'window.PH_PACKAGES = ' . json_for_script(packages_for_js()) . ';'
       . 'window.PH_ADDONS = ' . json_for_script(addons_for_js()) . ';</script>' . "\n";
    $scripts = array_merge($extra, ['confirm-dialog.js', 'form-utils.js', 'form-modal.js', 'auth-forms.js', 'booking-form.js', 'inquiry-form.js', 'account-menu.js', 'katheryne.js', 'motion.js']);
    // Katheryne invites visitors to book or inquire, so she is hidden from the Director.
    if ($u !== null && $u['role'] === 'director') {
        $scripts = array_values(array_diff($scripts, ['katheryne.js']));
    }
    foreach ($scripts as $s) {
        echo '<script src="' . e(asset('assets/js/' . $s)) . '" defer></script>' . "\n";
    }
}

/** Full-page error (403, 404 or 405) with a link home. Stops the script. */
function render_error_page(int $code, string $title, string $message): void
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= (int) $code ?> <?= e($title) ?> | Primordial Haven</title>
<link rel="icon" type="image/png" href="<?= e(url('assets/img/logo-shadow-transparent.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/portal.css')) ?>">
</head>
<body class="error-page">
  <main class="error-card">
    <img src="<?= e(url('assets/img/logo-shadow-transparent.png')) ?>" alt="Primordial Haven" width="64" height="64">
    <p class="error-code"><?= (int) $code ?></p>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <a class="btn" href="<?= e(url('index.php')) ?>">Back to Home</a>
  </main>
</body>
</html>
<?php
    exit;
}

/**
 * Day-by-day itinerary for a nation page that follows the number of days
 * the Director sets. The page provides the original route ($baseDays long).
 * - Longer trip: "Day at Leisure" entries are added before departure day.
 * - Shorter trip: a note explains that some stops are combined.
 */
function render_itinerary(string $html, array $pkg, int $baseDays): string
{
    $days = (int) ($pkg['duration_days'] ?? $baseDays);
    $nights = (int) ($pkg['duration_nights'] ?? 0);
    $extra = $days - $baseDays;
    if ($extra > 0) {
        preg_match_all('/Night (\d+)/', $html, $m);
        $night = $m[1] ? max(array_map('intval', $m[1])) : 0;
        $add = '';
        for ($i = 1; $i <= $extra; $i++) {
            $add .= '<li class="itinerary-added"><strong>Day at Leisure</strong>'
                  . '<span>A free day to revisit favourite spots, shop for souvenirs, or join an optional local activity with your guide.</span>';
            if ($night + 1 <= $nights) {
                $night++;
                $add .= '<div class="night-activity"><span class="time-label">Night ' . $night . '</span>'
                      . '<strong>Evening at Your Own Pace</strong><span>Dinner and the evening are yours to enjoy.</span></div>';
            }
            $add .= "</li>\n        ";
        }
        $pos = strrpos($html, '<li>');
        if ($pos !== false) {
            $html = substr($html, 0, $pos) . $add . substr($html, $pos);
        }
    } elseif ($extra < 0) {
        $html .= "\n      " . '<p class="itinerary-note">This package now runs for '
               . e(duration_label($days, $nights)) . ', so some of the stops below are combined. '
               . 'Your final day-by-day schedule comes with your booking confirmation.</p>';
    }
    return $html;
}

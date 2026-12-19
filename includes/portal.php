<?php
/**
 * Page layouts for the customer and Director portals.
 *
 * Customer pages reuse the website header and footer. Director pages use
 * the console layout: a sidebar on desktop and a bottom tab bar on phones.
 */
defined('PH_APP') or exit('No direct access.');

/** Opening HTML (head, styles, CSRF meta tag) shared by both portals. */
function portal_head(string $title, string $bodyClass): void
{
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title><?= e($title) ?> | Primordial Haven</title>
<link rel="icon" type="image/png" href="<?= e(url('assets/img/logo-shadow-transparent.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/forms.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/portal.css')) ?>">
<?php render_head_meta(); ?>
</head>
<body id="top" class="<?= e($bodyClass) ?>">
<?php
}

/* ---------- Customer ---------- */

/** Starts a customer page: website header, then the main content area. */
function customer_page_start(string $title): void
{
    portal_head($title, 'account-page');
    render_site_header('');
    echo '<main class="account-main">';
}

/** Ends a customer page: footer and scripts. */
function customer_page_end(): void
{
    echo '</main>';
    render_site_footer();
    render_scripts();
    echo "</body>\n</html>\n";
}

/* ---------- Director ---------- */

/** Starts a Director page: navigation (with pending and new-inquiry counts), search bar and user area. */
function director_page_start(string $title, string $active, array $user): void
{
    portal_head($title, 'director-page');
    $links = [
        'dashboard'  => ['index.php', 'Dashboard', '<path d="M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 9h8V3h-8z"/>'],
        'packages'   => ['packages.php', 'Packages &amp; Slots', '<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 12l9 4 9-4"/><path d="M3 17l9 4 9-4"/>'],
        'passengers' => ['passengers.php', 'Passengers', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>'],
        'inquiries'  => ['inquiries.php', 'Inquiries', '<path d="M21 12a8 8 0 0 1-11.8 7L3 21l2-6A8 8 0 1 1 21 12z"/>'],
        'profile'    => ['profile.php', 'My Profile', '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'],
    ];
    // Shorter labels for the phone tab bar.
    $short = ['dashboard' => 'Dashboard', 'packages' => 'Packages', 'passengers' => 'Passengers', 'inquiries' => 'Inquiries', 'profile' => 'Profile'];
    $newInquiries = (int) q("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
    $pending = (int) q("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
    ?>
<div class="console">
  <aside class="console-side" id="console-side">
    <a class="console-brand" href="<?= e(url('director/index.php')) ?>">
      <img src="<?= e(url('assets/img/logo-shadow-transparent.png')) ?>" alt="">
      <span>Primordial Haven<small>Director&rsquo;s Portal</small></span>
    </a>
    <nav class="console-nav" aria-label="Director">
      <?php foreach ($links as $key => [$href, $label, $icon]): ?>
      <a href="<?= e(url('director/' . $href)) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
        <span class="console-nav-label"><?= $label ?></span>
        <span class="console-nav-short" aria-hidden="true"><?= $short[$key] ?></span>
        <?php if ($key === 'dashboard' && $pending): ?><span class="console-count" title="Pending Bookings"><?= $pending ?></span><?php endif; ?>
        <?php if ($key === 'inquiries' && $newInquiries): ?><span class="console-count" title="New Inquiries"><?= $newInquiries ?></span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </nav>
    <div class="console-side-foot">
      <a href="<?= e(url('index.php')) ?>" class="console-site-link">View Website &rarr;</a>
    </div>
  </aside>
  <div class="console-body">
    <header class="console-top">
      <a class="console-top-brand" href="<?= e(url('director/index.php')) ?>" aria-label="Director's Dashboard">
        <img src="<?= e(url('assets/img/logo-shadow-transparent.png')) ?>" alt="">
      </a>
      <form class="console-search" method="get" action="<?= e(url('director/index.php')) ?>" role="search" data-quick-search="<?= e(url('api/director-search.php')) ?>">
        <label class="sr-only" for="console-search">Search Bookings</label>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" id="console-search" name="q" value="<?= e(input($_GET, 'q')) ?>" maxlength="60" placeholder="Search bookings by ID, invoice, name or email" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="console-search-results" aria-autocomplete="list">
        <div class="quick-results" id="console-search-results" role="listbox" aria-label="Search results" hidden></div>
      </form>
      <div class="console-user">
        <a class="console-user-link" href="<?= e(url('director/profile.php')) ?>" title="My Profile">
          <span class="avatar" aria-hidden="true"><?= e(initials($user['first_name'], $user['last_name'])) ?></span>
          <span class="console-user-name"><?= e($user['first_name']) ?><small>Director</small></span>
        </a>
        <form method="post" action="<?= e(url('actions/logout.php')) ?>" data-confirm="You’ll need to log in again to manage the portal." data-confirm-title="Log Out of the Director Portal?" data-confirm-ok="Log Out" data-confirm-tone="warn" data-confirm-icon="logout">
          <?= csrf_field() ?>
          <button type="submit" class="console-logout" aria-label="Log out">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/></svg>
            <span>Log Out</span>
          </button>
        </form>
      </div>
    </header>
    <?php render_flashes(); ?>
    <main class="console-main">
<?php
}

/** Ends a Director page and loads its scripts. */
function director_page_end(): void
{
    echo "    </main>\n  </div>\n</div>\n";
    echo '<script>window.PH_ROOT = ' . json_for_script(url('')) . ';</script>' . "\n";
    foreach (['confirm-dialog.js', 'account-menu.js', 'live-search.js'] as $js) {
        echo '<script src="' . e(asset('assets/js/' . $js)) . '" defer></script>' . "\n";
    }
    echo "</body>\n</html>\n";
}

/* ---------- Form helpers ---------- */

/** Error message under a field, from a remembered form. */
function field_error(array $errors, string $key): string
{
    if (empty($errors[$key])) {
        return '';
    }
    return '<p class="field-error">' . e($errors[$key]) . '</p>';
}

/** Adds aria-invalid="true" to a field that has an error (for screen readers and styling). */
function invalid_attr(array $errors, string $key): string
{
    return empty($errors[$key]) ? '' : ' aria-invalid="true"';
}

/** Value for a form field: the remembered input first, then the saved value. */
function old(array $input, string $key, $fallback = ''): string
{
    if (array_key_exists($key, $input) && is_string($input[$key])) {
        return $input[$key];
    }
    return (string) $fallback;
}

/** Days from today until a date (negative when it has passed). */
function days_until(string $date): int
{
    return (int) floor((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
}

/** A passenger record is complete once birthdate, nationality and ID number are filled in. */
function passenger_complete(array $p): bool
{
    return !empty($p['birthdate']) && !empty($p['nationality']) && !empty($p['id_number']);
}

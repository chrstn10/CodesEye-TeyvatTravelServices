<?php
/**
 * Package catalog: active packages with departure dates and seats left.
 *
 * Filters: search text, duration, group size, budget, travel month and
 * "open seats only". They are plain GET parameters, validated and bound
 * into the query. Results update while typing (live-search.js).
 */
$PH_ROOT = '';
require __DIR__ . '/includes/bootstrap.php';

/* ---------- Read and validate the filters ---------- */
$qText = mb_substr(input($_GET, 'q'), 0, 60);
[$guests, $gErr]   = v_int(input($_GET, 'guests'), 'guests', 1, 50, false);
[$maxPrice, $pErr] = v_money(input($_GET, 'max_price'), 'budget', 1, 10000000, false);
if ($gErr) $guests = null;   // Invalid filter values are ignored.
if ($pErr) $maxPrice = null;
$days = input($_GET, 'days');
$days = ctype_digit($days) && (int) $days >= 1 && (int) $days <= 30 ? (int) $days : null;
$month = input($_GET, 'month');
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : '';
$openOnly = input($_GET, 'open') === '1';

/* ---------- Packages matching the package-level filters ---------- */
$sql = 'SELECT * FROM packages WHERE is_active = 1';
$params = [];
if ($qText !== '') {
    $sql .= ' AND (name LIKE ? OR title LIKE ? OR tagline LIKE ?)';
    $like = '%' . addcslashes($qText, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
if ($days !== null) {
    $sql .= ' AND duration_days = ?';
    $params[] = $days;
}
if ($guests !== null) {
    $sql .= ' AND min_guests <= ? AND max_guests >= ?';
    array_push($params, $guests, $guests);
}
if ($maxPrice !== null) {
    $sql .= ' AND price_per_person <= ?';
    $params[] = $maxPrice;
}
$sql .= ' ORDER BY sort_order, name';
$packages = q($sql, $params)->fetchAll();

// Departures for those packages, filtered by month / seats.
$results = [];
foreach ($packages as $p) {
    $slots = array_values(array_filter(upcoming_slots((int) $p['id']), function ($s) use ($month, $guests, $openOnly) {
        if ($s['state'] === 'closed') return false;
        if ($month !== '' && substr($s['departure_date'], 0, 7) !== $month) return false;
        if ($openOnly && !$s['bookable']) return false;
        if ($guests !== null && $openOnly && $s['seats_left'] < $guests) return false;
        return true;
    }));
    if (($month !== '' || $openOnly) && !$slots) {
        continue; // No departures match the date filters for this package.
    }
    $results[] = ['pkg' => $p, 'slots' => $slots];
}

// Options for the dropdowns.
$allActive = all_packages(true);
$dayOptions = array_values(array_unique(array_map(function ($p) { return (int) $p['duration_days']; }, $allActive)));
sort($dayOptions);
$months = [];
for ($i = 0; $i < 9; $i++) {
    $ts = strtotime(date('Y-m-01') . " +$i months");
    $months[date('Y-m', $ts)] = date('F Y', $ts);
}
$hasFilters = $qText !== '' || $days !== null || $guests !== null || $maxPrice !== null || $month !== '' || $openOnly;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tour Packages &amp; Availability | Primordial Haven</title>
<meta name="description" content="Browse every Primordial Haven tour package with live departure dates and seats left across the seven nations of Teyvat.">
<link rel="icon" type="image/png" href="assets/img/logo-shadow-transparent.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/forms.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/portal.css')) ?>">
<?php render_head_meta(); ?>
</head>
<body id="top" class="catalog-page">
  <?php render_site_header('packages'); ?>

  <main>
    <section class="catalog-hero">
      <div class="container">
        <span class="eyebrow">Tour Packages</span>
        <h1>Find Your <span class="accent-gold">Perfect Journey</span></h1>
        <p class="lede">Every package, every departure date, and how many seats are left, updated the moment someone books.</p>
      </div>
    </section>

    <section class="block catalog-block">
      <div class="container">
        <form class="catalog-filters" method="get" action="packages.php" role="search" aria-label="Filter packages" data-live>
          <div class="filter-search">
            <label for="f-q">Search</label>
            <div class="search-input">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
              <input type="search" id="f-q" name="q" value="<?= e($qText) ?>" maxlength="60" placeholder="Search destinations, e.g. Inazuma, hot springs">
            </div>
            <?php $moreFilters = (int) ($days !== null) + (int) ($guests !== null) + (int) ($maxPrice !== null) + (int) ($month !== '' && $month !== null) + (int) $openOnly; ?>
            <button type="button" class="filter-toggle" aria-expanded="false" aria-controls="f-days">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
              Filters<span class="filter-toggle-count"<?= $moreFilters ? '' : ' hidden' ?>><?= $moreFilters ?></span>
            </button>
          </div>
          <div class="filter-field">
            <label for="f-days">Duration</label>
            <select id="f-days" name="days">
              <option value="">Any Length</option>
              <?php foreach ($dayOptions as $d): ?>
              <option value="<?= (int) $d ?>"<?= $days === $d ? ' selected' : '' ?>><?= (int) $d ?> Days</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="filter-field">
            <label for="f-guests">Guests</label>
            <input type="number" id="f-guests" name="guests" min="1" max="50" value="<?= $guests !== null ? (int) $guests : '' ?>" placeholder="Any">
          </div>
          <div class="filter-field">
            <label for="f-price">Max Price / Person</label>
            <select id="f-price" name="max_price">
              <option value="">Any Budget</option>
              <?php foreach ([13000, 15000, 17000, 20000, 25000] as $b): ?>
              <option value="<?= $b ?>"<?= $maxPrice !== null && (int) $maxPrice === $b ? ' selected' : '' ?>>Up to &#8369;<?= e(num($b)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="filter-field">
            <label for="f-month">Travel Month</label>
            <select id="f-month" name="month">
              <option value="">Any Month</option>
              <?php foreach ($months as $val => $label): ?>
              <option value="<?= e($val) ?>"<?= $month === $val ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <label class="filter-check"><input type="checkbox" name="open" value="1"<?= $openOnly ? ' checked' : '' ?>> Open Seats Only</label>
          <div class="filter-actions">
            <button type="submit" class="pill-btn pill-btn-gold">Apply</button>
            <?php if ($hasFilters): ?><a class="filter-clear" href="packages.php">Clear</a><?php endif; ?>
          </div>
        </form>

        <div class="live-region" data-live-region="catalog" aria-live="polite">
        <p class="catalog-count" role="status"><?= count($results) ?> package<?= count($results) === 1 ? '' : 's' ?> found</p>

        <?php if (!$results): ?>
        <div class="empty-state">
          <p><strong>No packages match those filters.</strong></p>
          <p>Try another month or a bigger budget, or <a href="packages.php">show all packages</a>. Planning something custom?
          <a href="#inquire" data-open-form="inquiry">Send us an inquiry</a>.</p>
        </div>
        <?php endif; ?>

        <div class="catalog-grid">
          <?php foreach ($results as $r): $p = $r['pkg']; ?>
          <article class="pkg-card" id="pkg-<?= e($p['slug']) ?>" style="--nc:<?= e($p['accent_color']) ?>;">
            <div class="pkg-card-media">
              <img src="assets/img/<?= e($p['hero_image']) ?>" alt="<?= e($p['name']) ?>, Teyvat" loading="lazy">
              <span class="pkg-card-price">&#8369;<?= e(num($p['price_per_person'])) ?> <small>/ person</small></span>
            </div>
            <div class="pkg-card-body">
              <h2 class="pkg-card-title"><?= nation_icon($p['slug'], false) ?><?= e($p['name']) ?></h2>
              <p class="pkg-card-sub"><?= e($p['title']) ?></p>
              <ul class="pkg-card-facts">
                <li><?= e(pkg_duration($p)) ?></li>
                <li><?= (int) $p['min_guests'] ?>&ndash;<?= (int) $p['max_guests'] ?> guests per booking</li>
              </ul>
              <p class="pkg-card-desc"><?= e($p['description'] ?: $p['tagline']) ?></p>
              <h3 class="pkg-card-label">Departures</h3>
              <?php if (!$r['slots']): ?>
              <p class="departures-empty">No upcoming dates yet.</p>
              <?php else: ?>
              <ul class="slot-chips">
                <?php foreach (array_slice($r['slots'], 0, 6) as $s): ?>
                <li class="slot-chip slot-<?= e($s['state']) ?>">
                  <span><?= e(fmt_date($s['departure_date'], 'M j')) ?></span>
                  <small><?= e(slot_state_label($s)) ?></small>
                </li>
                <?php endforeach; ?>
              </ul>
              <?php endif; ?>
              <div class="pkg-card-actions">
                <?php if ($p['page_url']): ?><a class="btn btn-outline" href="<?= e($p['page_url']) ?>">View Itinerary</a><?php endif; ?>
                <a class="btn" href="#book=<?= e($p['slug']) ?>" data-open-form="booking" data-package="<?= e($p['slug']) ?>">Book Now</a>
              </div>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
        </div>
      </div>
    </section>
  </main>

  <?php render_site_footer(); ?>
<?php render_scripts(['live-search.js']); ?>
</body>
</html>

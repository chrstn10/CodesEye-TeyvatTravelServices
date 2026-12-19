<?php
/**
 * Mondstadt nation page: highlights, stops, package and departures, itinerary and FAQ.
 *
 * Prices, dates and seats come from the database (page_package()).
 */
$PH_ROOT = '';
require __DIR__ . '/includes/bootstrap.php';
$pkg = page_package('mondstadt');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pkg['name']) ?> Tour Package | Primordial Haven</title>
<meta name="description" content="<?= e($pkg['name']) ?> tour package by Primordial Haven: <?= e($pkg['title']) ?>. <?= e(pkg_duration_slash($pkg)) ?>, starting at PHP <?= e(num($pkg['price_per_person'])) ?> per person.">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($pkg['name']) ?> Tour Package | Primordial Haven">
<meta property="og:description" content="<?= e($pkg['name']) ?> tour package by Primordial Haven: <?= e($pkg['title']) ?>. <?= e(pkg_duration_slash($pkg)) ?>, starting at PHP <?= e(num($pkg['price_per_person'])) ?> per person.">
<meta property="og:image" content="assets/img/<?= e($pkg['hero_image']) ?>">
<link rel="icon" type="image/png" href="assets/img/logo-shadow-transparent.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link
  href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap"
  rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/forms.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/portal.css')) ?>">
<?php render_head_meta(); ?>
</head>
<body id="top" data-theme="mondstadt">
  <?php render_site_header('mondstadt'); ?>

<main>

  <!-- Hero: photo + big heading, first thing you see on the page -->
  <section class="hero hero-split">
    <div class="hero-content">
      <h1>
        <span class="nation-title-a"><?= e($pkg['name']) ?>:</span>
        <span class="nation-title-b"><?= e($pkg['title']) ?></span>
      </h1>
      <p class="lede"><?= e($pkg['description'] ?: $pkg['tagline']) ?></p>
      <div class="hero-meta">
        <span class="pill"><strong><?= e(pkg_duration_slash($pkg)) ?></strong></span>
        <span class="pill">Base Price: <strong>&#8369;<?= e(num($pkg['price_per_person'])) ?></strong> / person</span>
      </div>
      <?php render_package_notice($pkg); ?>
      <div class="btn-row">
        <a href="#package" class="btn">View Package Details</a>
        <a href="index.php#contact" class="btn btn-outline" data-open-form="inquiry" data-package="mondstadt">Inquire Now</a>
        <a href="#book" class="btn btn-outline btn-book" data-open-form="booking" data-package="mondstadt">Book Now</a>
      </div>
    </div>
    <div class="hero-media">
      <img class="media-sharp" src="assets/img/<?= e($pkg['hero_image']) ?>" alt="Scenic view of <?= e($pkg['name']) ?>, Teyvat">
    </div>
  </section>

  <!-- Traveler's Journal: short lore paragraph next to a photo -->
  <section class="block journal-section">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">About Mondstadt</span>
        <h2>
          <span class="nation-title-a">Traveler's</span>
          <span class="nation-title-b">Journal</span>
        </h2>
      </div>
      <div class="grid grid-2" style="align-items:center;">
        <div class="lore-block">
          <span class="lore-label">Field Notes &middot; Mondstadt</span>
          <p>A city of freedom built on an island at the heart of Cider Lake, in Teyvat's northeast.
          Mondstadt is known for its open hospitality, its love of music and wine, and the windmills
          that turn along its outer hills. Locals say the mountain breezes carry the scent of
          dandelion seeds across the water each spring, a small and welcome reminder that this is a
          place built for travelers to wander freely.</p>
        </div>
        <div class="photo-frame-wrap">
          <div class="photo-frame">
            <img src="assets/img/mondstadt-hero.png" alt="Scenic view of Mondstadt, Teyvat" loading="lazy">
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Featured Stops: 3 large cinematic landscape banners, alternating text side -->
  <section class="block alt" id="stops">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Featured Stops</span>
        <h2 class="nowrap-heading">
          <span class="nation-title-a">Highlights of the</span>
          <span class="nation-title-b">Mondstadt Route</span>
        </h2>
      </div>
      <div class="stop-banner-stack">
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/cider-lake.jpg" alt="Cider Lake, Mondstadt, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">1</span>
              <h3>Cider Lake</h3>
              <p>A wide, mirror-still lake ringed by windmills and wildflowers, clear enough to see the
              lakebed below. Its waters are said to give Mondstadt's ciders and wines their crisp, local
              character.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-right">
          <img class="stop-banner-img"
               src="assets/img/stops/windrise.jpg" alt="Windrise, Mondstadt, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">2</span>
              <h3>Windrise</h3>
              <p>A grassy hillside crowned by a single massive tree, long celebrated in local legend as a
              symbol of the city's heroes. Best visited at golden hour, when the whole hillside turns
              amber.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/cathedral.jpg" alt="Cathedral of Mondstadt, Mondstadt, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">3</span>
              <h3>Cathedral of Mondstadt</h3>
              <p>Soaring stone arches, stained glass, and a bell tower mark this former noble estate, now a
              quiet place of reflection open to all visitors.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Package Overview: what "View Package Details" scrolls to -->
  <section class="block" id="package">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Package Overview</span>
        <h2>
          <span class="nation-title-a">What's</span>
          <span class="nation-title-b">Included</span>
        </h2>
      </div>
      <!-- Postcard: a featured-stop photo on the left, the package details as the
           message, and the nation's stamp with Book Now on the right -->
      <div class="price-panel postcard">
        <figure class="postcard-photo">
          <img src="assets/img/stops/windrise.jpg" alt="Windrise, Mondstadt, Teyvat" loading="lazy">
          <figcaption>Greetings from Windrise</figcaption>
        </figure>
        <div class="postcard-body">
          <div class="price-info">
            <div>
              <div class="amount">&#8369;<?= e(num($pkg['price_per_person'])) ?> <span>per person</span></div>
              <p>Ideal for solo travelers, couples, and small groups of up to <?= (int) $pkg['max_guests'] ?>.</p>
            </div>
            <ul class="spec-list">
              <li><strong>Duration:</strong> <?= e(pkg_duration_slash($pkg)) ?></li>
              <li><strong>Covers:</strong> Guided stops, local transfers, welcome briefing, one picnic lunch</li>
              <li><strong>Not Included:</strong> Airfare, personal expenses, travel insurance</li>
            </ul>
            <?php render_departures($pkg); ?>
          </div>
          <div class="postcard-side">
            <svg class="nation-stamp" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="50" cy="50" r="46" stroke-width="2" stroke-dasharray="3.5 3.5"/><circle cx="50" cy="50" r="37" stroke-width="1.2"/><g transform="translate(26,26) scale(2)" stroke-width="0.9"><path d="M3 8h11a3 3 0 1 0-3-3"/><path d="M3 12h15a3 3 0 1 1-3 3"/><path d="M3 16h8"/></g></svg>
            <a href="#book=mondstadt" class="btn postcard-book" data-open-form="booking" data-package="mondstadt">Book Now</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Itinerary: day-by-day timeline -->
  <section class="block alt itinerary-section">
      <img class="itinerary-decor" src="assets/img/bg-elements/windmill-mondstadt.webp" alt="" aria-hidden="true" loading="lazy">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Itinerary</span>
        <h2>
          <span class="nation-title-a">Day-by-Day</span>
          <span class="nation-title-b">Outline</span>
        </h2>
      </div>
      <?php ob_start(); ?><ul class="itinerary">
        <li>
          <strong>Arrival &amp; City Orientation</strong>
          <span>Check-in, welcome briefing, and a walking tour of the city square, tavern district, and
          local markets.</span>
          <div class="night-activity">
            <span class="time-label">Night 1</span>
            <strong>Tavern Evening</strong>
            <span>An evening of live music and local cider at one of Mondstadt's taverns in the town square, a
            relaxed way to settle in after arrival.</span>
          </div>
        </li>
        <li>
          <strong>Countryside &amp; Cider Lake</strong>
          <span>Full-day countryside excursion to Windrise and Cider Lake, including a guided picnic lunch.</span>
          <div class="night-activity">
            <span class="time-label">Night 2</span>
            <strong>Stargazing by the Lake</strong>
            <span>A quiet return to Cider Lake after dark, watching the stars reflect off the water away from
            the city lights.</span>
          </div>
        </li>
        <li>
          <strong>Cathedral Visit &amp; Farewell</strong>
          <span>Morning visit to the Cathedral of Mondstadt, free time for souvenir shopping, and afternoon
          departure.</span>
        </li>
      </ul><?= render_itinerary(ob_get_clean(), $pkg, 3) ?>
    </div>
  </section>

  <!-- Common Questions: this nation's own FAQ list -->
  <section class="block faq-section">
    <div class="container faq-layout">
      <div class="faq-content">
        <div class="section-head">
          <span class="eyebrow">Common Questions</span>
          <h2>
            <span class="nation-title-a">Mondstadt</span>
            <span class="nation-title-b">Package FAQs</span>
          </h2>
        </div>
        <div class="faq-item">
          <h4>Is this package available for a group of 4?</h4>
          <p>Yes. The Mondstadt package is priced per person and comfortably accommodates groups of up to
          <?= (int) $pkg['max_guests'] ?> without any change in the itinerary.</p>
        </div>
        <div class="faq-item">
          <h4>What is included in the base price?</h4>
          <p>Accommodation for 2 nights, all listed guided stops, a welcome briefing, and one picnic
          lunch. Airfare and personal expenses are not included.</p>
        </div>
        <div class="faq-item">
          <h4>What is the best time of year to book this tour?</h4>
          <p>Mondstadt is pleasant year-round, though many guests prefer the spring months when the
          countryside is in full bloom.</p>
        </div>
      </div>
      <img class="faq-chibi" src="assets/img/chibis/venti-mondstadt.png"
           alt="Venti, thinking" loading="lazy">
    </div>
  </section>

  <!-- Closing call-to-action -->
  <section class="block alt">
    <div class="container" style="text-align:center;">
      <h2>
        <span class="nation-title-a">Ready to Explore</span>
        <span class="nation-title-b">Mondstadt?</span>
      </h2>
      <p style="max-width:52ch;margin:0 auto 20px;">
        Your Mondstadt route is already planned. Choose your dates, group size, and package in our
        booking form and we&rsquo;ll confirm availability within 24 hours. Have a question first? Katheryne
        is waiting in the corner of the page.
      </p>
      <a href="#book=mondstadt" class="btn" data-open-form="booking" data-package="mondstadt">Book This Journey</a>
    </div>
  </section>

  <!-- Page navigation: back to home, plus the previous/next nation -->
  <nav class="page-nav-section" aria-label="Nation pages">
    <div class="container page-nav">
      <span class="page-nav-prev"></span>
      <span class="page-nav-home"><a href="index.php">&larr; Back to Home</a><a href="#top" class="page-nav-top">&uarr; Back to Top</a></span>
      <span class="page-nav-next"><a href="liyue.php" class="page-nav-link">Liyue &rarr;</a></span>
    </div>
  </nav>

</main>
  <?php render_site_footer(); ?>
<?php render_scripts(); ?>
</body>
</html>

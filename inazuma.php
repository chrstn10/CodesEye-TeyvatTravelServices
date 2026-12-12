<?php
/**
 * Inazuma nation page: highlights, stops, package and departures, itinerary and FAQ.
 *
 * Prices, dates and seats come from the database (page_package()).
 */
$PH_ROOT = '';
require __DIR__ . '/includes/bootstrap.php';
$pkg = page_package('inazuma');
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
<body id="top" data-theme="inazuma">
  <?php render_site_header('inazuma'); ?>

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
        <a href="index.php#contact" class="btn btn-outline" data-open-form="inquiry" data-package="inazuma">Inquire Now</a>
        <a href="#book" class="btn btn-outline btn-book" data-open-form="booking" data-package="inazuma">Book Now</a>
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
        <span class="eyebrow">About Inazuma</span>
        <h2>
          <span class="nation-title-a">Traveler's</span>
          <span class="nation-title-b">Journal</span>
        </h2>
      </div>
      <div class="grid grid-2" style="align-items:center;">
        <div class="lore-block">
          <span class="lore-label">Field Notes &middot; Inazuma</span>
          <p>An island nation east across the sea, wrapped in mist and known for keeping its own customs
          closely. Inazuma's shrines, torii gates, and seasonal cherry blossoms give the archipelago a
          quiet, ceremonial character, even in its busiest trading ports.</p>
        </div>
        <div class="photo-frame-wrap">
          <div class="photo-frame">
            <img src="assets/img/inazuma-hero.png" alt="Scenic view of Inazuma, Teyvat" loading="lazy">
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
          <span class="nation-title-b">Inazuma Route</span>
        </h2>
      </div>
      <div class="stop-banner-stack">
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/narukami-island.jpg" alt="Narukami Island Grand Shrine, Inazuma, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">1</span>
              <h3>Narukami Island Grand Shrine</h3>
              <p>Inazuma's largest shrine, reached by a long stone stairway lined with torii gates up Mt.
              Yougou. Visitors pass beneath the shrine's storied sakura tree before drawing a fortune slip
              at the top.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-right">
          <img class="stop-banner-img"
               src="assets/img/stops/ritou-port.jpg" alt="Ritou Trading Port, Inazuma, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">2</span>
              <h3>Ritou Trading Port</h3>
              <p>A lively checkpoint island connecting the archipelago's inner and outer regions, lined with
              street food stalls, artisan stands, and a small fishing village.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/tenshukaku.jpg" alt="Tenshukaku, Inazuma, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">3</span>
              <h3>Tenshukaku</h3>
              <p>Inazuma's iconic keep, an imposing tiered tower that dominates the island skyline. It is
              best viewed from the harbor at sunset.</p>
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
          <img src="assets/img/stops/ritou-port.jpg" alt="Ritou Trading Port, Inazuma, Teyvat" loading="lazy">
          <figcaption>Greetings from Ritou Trading Port</figcaption>
        </figure>
        <div class="postcard-body">
          <div class="price-info">
            <div>
              <div class="amount">&#8369;<?= e(num($pkg['price_per_person'])) ?> <span>per person</span></div>
              <p>Well-suited to culture-focused travelers and groups of <?= (int) $pkg['min_guests'] ?>&ndash;<?= (int) $pkg['max_guests'] ?>.</p>
            </div>
            <ul class="spec-list">
              <li><strong>Duration:</strong> <?= e(pkg_duration_slash($pkg)) ?></li>
              <li><strong>Covers:</strong> Guided stops, local transfers, traditional tea ceremony, shrine pilgrimage guide</li>
              <li><strong>Not Included:</strong> Airfare, personal expenses, travel insurance</li>
            </ul>
            <?php render_departures($pkg); ?>
          </div>
          <div class="postcard-side">
            <svg class="nation-stamp" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="50" cy="50" r="46" stroke-width="2" stroke-dasharray="3.5 3.5"/><circle cx="50" cy="50" r="37" stroke-width="1.2"/><g transform="translate(26,26) scale(2)" stroke-width="0.9"><path d="M13 3 6 13h5l-2 8 7-10h-5l2-8z"/></g></svg>
            <a href="#book=inazuma" class="btn postcard-book" data-open-form="booking" data-package="inazuma">Book Now</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Itinerary: day-by-day timeline -->
  <section class="block alt itinerary-section">
      <img class="itinerary-decor" src="assets/img/bg-elements/sakura-inazuma.webp" alt="" aria-hidden="true" loading="lazy">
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
          <strong>Arrival &amp; Ritou Port</strong>
          <span>Check-in and an afternoon exploring Ritou Trading Port's markets and street food scene.</span>
          <div class="night-activity">
            <span class="time-label">Night 1</span>
            <strong>Street Food After Dark</strong>
            <span>An evening back at Ritou Trading Port, when the food stalls light up and the harbor quiets
            down.</span>
          </div>
        </li>
        <li>
          <strong>Narukami Shrine Pilgrimage</strong>
          <span>Full-day guided visit to the Grand Shrine, including the torii-lined stairway and a
          traditional tea ceremony.</span>
          <div class="night-activity">
            <span class="time-label">Night 2</span>
            <strong>Lantern-Lit Shrine Grounds</strong>
            <span>A short evening walk near the shrine grounds, lit by lanterns once the daytime crowds have
            left.</span>
          </div>
        </li>
        <li>
          <strong>Tenshukaku Keep Visit</strong>
          <span>Daytime visit to Tenshukaku, Inazuma's iconic keep, taking in the tiered architecture up
          close.</span>
          <div class="night-activity">
            <span class="time-label">Night 3</span>
            <strong>Sunset Harbor Viewing</strong>
            <span>A sunset harbor viewing session as the keep lights up, a signature moment of the tour.</span>
          </div>
        </li>
        <li>
          <strong>Leisure &amp; Departure</strong>
          <span>Free morning for optional shopping before transfer to departure point.</span>
        </li>
      </ul><?= render_itinerary(ob_get_clean(), $pkg, 4) ?>
    </div>
  </section>

  <!-- Common Questions: this nation's own FAQ list -->
  <section class="block faq-section">
    <div class="container faq-layout">
      <div class="faq-content">
        <div class="section-head">
          <span class="eyebrow">Common Questions</span>
          <h2>
            <span class="nation-title-a">Inazuma</span>
            <span class="nation-title-b">Package FAQs</span>
          </h2>
        </div>
        <div class="faq-item">
          <h4>Is this date available for a group of 4?</h4>
          <p>Every departure date shows its seats left in the Package Overview above and in the
          booking form. A group of 4 can book any date with at least 4 seats left; sold-out dates are marked.</p>
        </div>
        <div class="faq-item">
          <h4>Is the tea ceremony included in the base price?</h4>
          <p>Yes, the traditional tea ceremony at Narukami Island Grand Shrine is included in the Day 2
          itinerary at no extra cost.</p>
        </div>
        <div class="faq-item">
          <h4>What should I pack for this tour?</h4>
          <p>Comfortable walking shoes are recommended, as the shrine pilgrimage involves an extended
          uphill stairway.</p>
        </div>
      </div>
      <img class="faq-chibi" src="assets/img/chibis/raiden-inazuma.png"
           alt="the Raiden Shogun, thinking" loading="lazy">
    </div>
  </section>

  <!-- Closing call-to-action -->
  <section class="block alt">
    <div class="container" style="text-align:center;">
      <h2>
        <span class="nation-title-a">Ready to Explore</span>
        <span class="nation-title-b">Inazuma?</span>
      </h2>
      <p style="max-width:52ch;margin:0 auto 20px;">
        Your Inazuma route is already planned. Choose your dates, group size, and package in our
        booking form and we&rsquo;ll confirm availability within 24 hours. Have a question first? Katheryne
        is waiting in the corner of the page.
      </p>
      <a href="#book=inazuma" class="btn" data-open-form="booking" data-package="inazuma">Book This Journey</a>
    </div>
  </section>

  <!-- Page navigation: back to home, plus the previous/next nation -->
  <nav class="page-nav-section" aria-label="Nation pages">
    <div class="container page-nav">
      <span class="page-nav-prev"><a href="liyue.php" class="page-nav-link">&larr; Liyue</a></span>
      <span class="page-nav-home"><a href="index.php">&larr; Back to Home</a><a href="#top" class="page-nav-top">&uarr; Back to Top</a></span>
      <span class="page-nav-next"><a href="sumeru.php" class="page-nav-link">Sumeru &rarr;</a></span>
    </div>
  </nav>

</main>
  <?php render_site_footer(); ?>
<?php render_scripts(); ?>
</body>
</html>

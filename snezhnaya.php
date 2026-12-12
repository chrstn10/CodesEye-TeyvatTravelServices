<?php
/**
 * Snezhnaya nation page: highlights, stops, package and departures, itinerary and FAQ.
 *
 * Prices, dates and seats come from the database (page_package()).
 */
$PH_ROOT = '';
require __DIR__ . '/includes/bootstrap.php';
$pkg = page_package('snezhnaya');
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
<body id="top" data-theme="snezhnaya">
  <?php render_site_header('snezhnaya'); ?>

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
        <a href="index.php#contact" class="btn btn-outline" data-open-form="inquiry" data-package="snezhnaya">Inquire Now</a>
        <a href="#book" class="btn btn-outline btn-book" data-open-form="booking" data-package="snezhnaya">Book Now</a>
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
        <span class="eyebrow">About Snezhnaya</span>
        <h2>
          <span class="nation-title-a">Traveler's</span>
          <span class="nation-title-b">Journal</span>
        </h2>
      </div>
      <div class="grid grid-2" style="align-items:center;">
        <div class="lore-block">
          <span class="lore-label">Field Notes &middot; Snezhnaya</span>
          <p>Teyvat's northernmost nation, a vast frozen frontier of palace architecture and quiet
          valleys. Snezhnaya's winters are long and severe, but travelers who make the trip are
          rewarded with some of the clearest aurora viewing on the continent.</p>
        </div>
        <div class="photo-frame-wrap">
          <div class="photo-frame">
            <img src="assets/img/snezhnaya-hero.png" alt="Scenic view of Snezhnaya, Teyvat" loading="lazy">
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
          <span class="nation-title-b">Snezhnaya Route</span>
        </h2>
      </div>
      <div class="stop-banner-stack">
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/zapolyarny-palace.jpg" alt="Zapolyarny Palace Outskirts, Snezhnaya, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">1</span>
              <h3>Zapolyarny Palace Outskirts</h3>
              <p>The imposing grounds surrounding the nation's seat of power, framed by snow-laden
              architecture and dramatic winter light.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-right">
          <img class="stop-banner-img"
               src="assets/img/stops/frost-bound-valleys.jpg" alt="Frost-bound Valleys, Snezhnaya, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">2</span>
              <h3>Frost-bound Valleys</h3>
              <p>Sweeping valley landscapes blanketed in snow, among the most photographed scenery in the
              entire region.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/glacial-outposts.jpg" alt="Glacial Outposts, Snezhnaya, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">3</span>
              <h3>Glacial Outposts</h3>
              <p>Remote outpost stations offering a rare, intimate look at life on Teyvat's coldest frontier.</p>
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
          <img src="assets/img/stops/frost-bound-valleys.jpg" alt="Frost-bound Valleys, Snezhnaya, Teyvat" loading="lazy">
          <figcaption>Greetings from Frost-bound Valleys</figcaption>
        </figure>
        <div class="postcard-body">
          <div class="price-info">
            <div>
              <div class="amount">&#8369;<?= e(num($pkg['price_per_person'])) ?> <span>per person</span></div>
              <p>Our premium cold-climate itinerary; best for small groups of <?= (int) $pkg['min_guests'] ?>&ndash;<?= (int) $pkg['max_guests'] ?>.</p>
            </div>
            <ul class="spec-list">
              <li><strong>Duration:</strong> <?= e(pkg_duration_slash($pkg)) ?></li>
              <li><strong>Covers:</strong> Guided stops, local transfers, cold-climate briefing, reserved aurora viewing evening</li>
              <li><strong>Not Included:</strong> Airfare, personal expenses, travel insurance</li>
            </ul>
            <?php render_departures($pkg); ?>
          </div>
          <div class="postcard-side">
            <svg class="nation-stamp" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="50" cy="50" r="46" stroke-width="2" stroke-dasharray="3.5 3.5"/><circle cx="50" cy="50" r="37" stroke-width="1.2"/><g transform="translate(26,26) scale(2)" stroke-width="0.9"><path d="M12 3v18M4.5 7.5l15 9M19.5 7.5l-15 9"/></g></svg>
            <a href="#book=snezhnaya" class="btn postcard-book" data-open-form="booking" data-package="snezhnaya">Book Now</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Itinerary: day-by-day timeline -->
  <section class="block alt itinerary-section">
      <img class="itinerary-decor" src="assets/img/bg-elements/snow-snezhnaya.webp" alt="" aria-hidden="true" loading="lazy">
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
          <strong>Arrival &amp; Cold-Weather Orientation</strong>
          <span>Check-in, cold-climate briefing, and an easy orientation walk near the outskirts of
          Zapolyarny Palace.</span>
          <div class="night-activity">
            <span class="time-label">Night 1</span>
            <strong>First Night by the Palace</strong>
            <span>A quiet first night near the outskirts of Zapolyarny Palace, settling in before the
            excursions begin.</span>
          </div>
        </li>
        <li>
          <strong>Frost-bound Valleys Excursion</strong>
          <span>Full-day guided excursion through the Frost-bound Valleys with photography stops at key
          viewpoints.</span>
          <div class="night-activity">
            <span class="time-label">Night 2</span>
            <strong>Fireside in the Valleys</strong>
            <span>An evening by the fire after a full day photographing the Frost-bound Valleys.</span>
          </div>
        </li>
        <li>
          <strong>Glacial Outposts Visit</strong>
          <span>Day trip to the Glacial Outposts for a rare look at frontier life and local hospitality.</span>
          <div class="night-activity">
            <span class="time-label">Night 3</span>
            <strong>Aurora Viewing Evening</strong>
            <span>An evening reserved for aurora viewing, weather and season permitting.</span>
          </div>
        </li>
        <li>
          <strong>Free Day at Leisure</strong>
          <span>A relaxed day to rest and explore at your own pace before departure preparations begin.</span>
          <div class="night-activity">
            <span class="time-label">Night 4</span>
            <strong>Final Evening in the Snow</strong>
            <span>One last quiet evening taking in Snezhnaya's frozen landscape before departure.</span>
          </div>
        </li>
        <li>
          <strong>Farewell &amp; Departure</strong>
          <span>Final morning at leisure before departure.</span>
        </li>
      </ul><?= render_itinerary(ob_get_clean(), $pkg, 5) ?>
    </div>
  </section>

  <!-- Common Questions: this nation's own FAQ list -->
  <section class="block faq-section">
    <div class="container faq-layout">
      <div class="faq-content">
        <div class="section-head">
          <span class="eyebrow">Common Questions</span>
          <h2>
            <span class="nation-title-a">Snezhnaya</span>
            <span class="nation-title-b">Package FAQs</span>
          </h2>
        </div>
        <div class="faq-item">
          <h4>Is aurora viewing guaranteed?</h4>
          <p>Aurora visibility depends on seasonal and weather conditions; while it cannot be guaranteed,
          Night 3 of the itinerary is reserved specifically to maximize viewing chances.</p>
        </div>
        <div class="faq-item">
          <h4>What should I pack for the Snezhnaya tour?</h4>
          <p>Heavy cold-weather clothing is essential; a detailed packing checklist is provided once your
          booking is confirmed.</p>
        </div>
        <div class="faq-item">
          <h4>Why does this tour cost more than the others?</h4>
          <p>Snezhnaya is our longest itinerary at 5 days / 4 nights and includes specialized
          cold-climate logistics and the reserved aurora viewing session.</p>
        </div>
      </div>
      <img class="faq-chibi" src="assets/img/chibis/childe-snezhnaya.png"
           alt="Childe, thinking" loading="lazy">
    </div>
  </section>

  <!-- Closing call-to-action -->
  <section class="block alt">
    <div class="container" style="text-align:center;">
      <h2>
        <span class="nation-title-a">Ready to Explore</span>
        <span class="nation-title-b">Snezhnaya?</span>
      </h2>
      <p style="max-width:52ch;margin:0 auto 20px;">
        Your Snezhnaya route is already planned. Choose your dates, group size, and package in our
        booking form and we&rsquo;ll confirm availability within 24 hours. Have a question first? Katheryne
        is waiting in the corner of the page.
      </p>
      <a href="#book=snezhnaya" class="btn" data-open-form="booking" data-package="snezhnaya">Book This Journey</a>
    </div>
  </section>

  <!-- Page navigation: back to home, plus the previous/next nation -->
  <nav class="page-nav-section" aria-label="Nation pages">
    <div class="container page-nav">
      <span class="page-nav-prev"><a href="natlan.php" class="page-nav-link">&larr; Natlan</a></span>
      <span class="page-nav-home"><a href="index.php">&larr; Back to Home</a><a href="#top" class="page-nav-top">&uarr; Back to Top</a></span>
      <span class="page-nav-next"></span>
    </div>
  </nav>

</main>
  <?php render_site_footer(); ?>
<?php render_scripts(); ?>
</body>
</html>

<?php
/**
 * Fontaine nation page: highlights, stops, package and departures, itinerary and FAQ.
 *
 * Prices, dates and seats come from the database (page_package()).
 */
$PH_ROOT = '';
require __DIR__ . '/includes/bootstrap.php';
$pkg = page_package('fontaine');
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
<body id="top" data-theme="fontaine">
  <?php render_site_header('fontaine'); ?>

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
        <a href="index.php#contact" class="btn btn-outline" data-open-form="inquiry" data-package="fontaine">Inquire Now</a>
        <a href="#book" class="btn btn-outline btn-book" data-open-form="booking" data-package="fontaine">Book Now</a>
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
        <span class="eyebrow">About Fontaine</span>
        <h2>
          <span class="nation-title-a">Traveler's</span>
          <span class="nation-title-b">Journal</span>
        </h2>
      </div>
      <div class="grid grid-2" style="align-items:center;">
        <div class="lore-block">
          <span class="lore-label">Field Notes &middot; Fontaine</span>
          <p>A coastal nation built around canals, courts, and mechanical ingenuity. Fontaine's justice
          system runs as visibly as its waterways, and its opera houses and fashion houses give the
          capital a distinct sense of theater and craft.</p>
        </div>
        <div class="photo-frame-wrap">
          <div class="photo-frame">
            <img src="assets/img/fontaine-hero.png" alt="Scenic view of Fontaine, Teyvat" loading="lazy">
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
          <span class="nation-title-b">Fontaine Route</span>
        </h2>
      </div>
      <div class="stop-banner-stack">
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/court-of-fontaine.jpg" alt="Court of Fontaine, Fontaine, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">1</span>
              <h3>Court of Fontaine</h3>
              <p>The nation's grand seat of justice, crowned by the Palais Mermonia, Fontaine's highest
              authority. Public proceedings are open to visitors curious about the nation's legal
              traditions.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-right">
          <img class="stop-banner-img"
               src="assets/img/stops/opera-epiclese.jpg" alt="Opera Epiclese, Fontaine, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">2</span>
              <h3>Opera Epiclese</h3>
              <p>A celebrated opera house in the Erinnyes district, known for its acoustics and elaborate
              stage design.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/lucine-fountain.jpg" alt="Lucine Fountain, Fontaine, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">3</span>
              <h3>Lucine Fountain</h3>
              <p>An elegant central fountain plaza and the meeting point for much of the city's public life,
              especially beautiful in the evening.</p>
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
          <img src="assets/img/stops/opera-epiclese.jpg" alt="Opera Epiclese, Fontaine, Teyvat" loading="lazy">
          <figcaption>Greetings from Opera Epiclese</figcaption>
        </figure>
        <div class="postcard-body">
          <div class="price-info">
            <div>
              <div class="amount">&#8369;<?= e(num($pkg['price_per_person'])) ?> <span>per person</span></div>
              <p>Designed for travelers seeking a longer, more immersive getaway; groups of <?= (int) $pkg['min_guests'] ?>&ndash;<?= (int) $pkg['max_guests'] ?>.</p>
            </div>
            <ul class="spec-list">
              <li><strong>Duration:</strong> <?= e(pkg_duration_slash($pkg)) ?></li>
              <li><strong>Covers:</strong> Guided stops, local transfers, reserved opera viewing, canal walking tour</li>
              <li><strong>Not Included:</strong> Airfare, personal expenses, travel insurance</li>
            </ul>
            <?php render_departures($pkg); ?>
          </div>
          <div class="postcard-side">
            <svg class="nation-stamp" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="50" cy="50" r="46" stroke-width="2" stroke-dasharray="3.5 3.5"/><circle cx="50" cy="50" r="37" stroke-width="1.2"/><g transform="translate(26,26) scale(2)" stroke-width="0.9"><path d="M12 3s7 8 7 13a7 7 0 0 1-14 0c0-5 7-13 7-13Z"/></g></svg>
            <a href="#book=fontaine" class="btn postcard-book" data-open-form="booking" data-package="fontaine">Book Now</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Itinerary: day-by-day timeline -->
  <section class="block alt itinerary-section">
      <img class="itinerary-decor itinerary-decor-sm" src="assets/img/bg-elements/fountain-fontaine.webp" alt="" aria-hidden="true" loading="lazy">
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
          <strong>Arrival &amp; Check-In</strong>
          <span>Check-in and a first look around the city center's canals.</span>
          <div class="night-activity">
            <span class="time-label">Night 1</span>
            <strong>Canal Walk to Lucine Fountain</strong>
            <span>An evening canal walk through the city center, ending at Lucine Fountain.</span>
          </div>
        </li>
        <li>
          <strong>Court of Fontaine Visit</strong>
          <span>Guided tour of the Court of Fontaine and surrounding judicial district.</span>
          <div class="night-activity">
            <span class="time-label">Night 2</span>
            <strong>Quiet Evening by the Water</strong>
            <span>A relaxed evening along the waterways near the judicial district, away from the day's
            crowds.</span>
          </div>
        </li>
        <li>
          <strong>Free Daytime Leisure</strong>
          <span>A free day to explore at your own pace before the evening's main event.</span>
          <div class="night-activity">
            <span class="time-label">Night 3</span>
            <strong>Opera Epiclese Evening</strong>
            <span>An evening performance at Opera Epiclese, subject to seasonal schedule.</span>
          </div>
        </li>
        <li>
          <strong>Artisan Quarter</strong>
          <span>A day exploring Fontaine's fashion and clockwork artisan workshops.</span>
          <div class="night-activity">
            <span class="time-label">Night 4</span>
            <strong>Fashion District by Lamplight</strong>
            <span>An evening stroll through the artisan quarter once the workshops close and the lamps come
            on.</span>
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
            <span class="nation-title-a">Fontaine</span>
            <span class="nation-title-b">Package FAQs</span>
          </h2>
        </div>
        <div class="faq-item">
          <h4>Is the opera performance guaranteed on every travel date?</h4>
          <p>Opera Epiclese follows a seasonal schedule; we confirm show availability for your specific
          dates once your itinerary is booked.</p>
        </div>
        <div class="faq-item">
          <h4>Why is this one of our longer, more premium packages?</h4>
          <p>The Fontaine tour runs 5 days / 4 nights and includes a reserved opera viewing, which is
          priced into the base rate.</p>
        </div>
        <div class="faq-item">
          <h4>Is formal attire required for the opera visit?</h4>
          <p>Smart-casual attire is recommended; we share a simple packing guide once your booking is
          confirmed.</p>
        </div>
      </div>
      <img class="faq-chibi" src="assets/img/chibis/furina-fontaine.png"
           alt="Furina, thinking" loading="lazy">
    </div>
  </section>

  <!-- Closing call-to-action -->
  <section class="block alt">
    <div class="container" style="text-align:center;">
      <h2>
        <span class="nation-title-a">Ready to Explore</span>
        <span class="nation-title-b">Fontaine?</span>
      </h2>
      <p style="max-width:52ch;margin:0 auto 20px;">
        Your Fontaine route is already planned. Choose your dates, group size, and package in our
        booking form and we&rsquo;ll confirm availability within 24 hours. Have a question first? Katheryne
        is waiting in the corner of the page.
      </p>
      <a href="#book=fontaine" class="btn" data-open-form="booking" data-package="fontaine">Book This Journey</a>
    </div>
  </section>

  <!-- Page navigation: back to home, plus the previous/next nation -->
  <nav class="page-nav-section" aria-label="Nation pages">
    <div class="container page-nav">
      <span class="page-nav-prev"><a href="sumeru.php" class="page-nav-link">&larr; Sumeru</a></span>
      <span class="page-nav-home"><a href="index.php">&larr; Back to Home</a><a href="#top" class="page-nav-top">&uarr; Back to Top</a></span>
      <span class="page-nav-next"><a href="natlan.php" class="page-nav-link">Natlan &rarr;</a></span>
    </div>
  </nav>

</main>
  <?php render_site_footer(); ?>
<?php render_scripts(); ?>
</body>
</html>

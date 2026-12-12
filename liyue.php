<?php
/**
 * Liyue nation page: highlights, stops, package and departures, itinerary and FAQ.
 *
 * Prices, dates and seats come from the database (page_package()).
 */
$PH_ROOT = '';
require __DIR__ . '/includes/bootstrap.php';
$pkg = page_package('liyue');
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
<body id="top" data-theme="liyue">
  <?php render_site_header('liyue'); ?>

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
        <a href="index.php#contact" class="btn btn-outline" data-open-form="inquiry" data-package="liyue">Inquire Now</a>
        <a href="#book" class="btn btn-outline btn-book" data-open-form="booking" data-package="liyue">Book Now</a>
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
        <span class="eyebrow">About Liyue</span>
        <h2>
          <span class="nation-title-a">Traveler's</span>
          <span class="nation-title-b">Journal</span>
        </h2>
      </div>
      <div class="grid grid-2" style="align-items:center;">
        <div class="lore-block">
          <span class="lore-label">Field Notes &middot; Liyue</span>
          <p>A wealthy harbor nation on Teyvat's eastern coast, framed by dramatic stone peaks and old
          mining country. Liyue built its fortune on trade, including tea, jade, and shipping routes
          that reach every corner of the continent, and it still marks the turning of each year with
          the Lantern Rite, when thousands of paper lanterns are released over the harbor at once.</p>
        </div>
        <div class="photo-frame-wrap">
          <div class="photo-frame">
            <img src="assets/img/liyue-hero.png" alt="Scenic view of Liyue, Teyvat" loading="lazy">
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
          <span class="nation-title-b">Liyue Route</span>
        </h2>
      </div>
      <div class="stop-banner-stack">
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/liyue-harbor.jpg" alt="Liyue Harbor, Liyue, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">1</span>
              <h3>Liyue Harbor</h3>
              <p>Teyvat's largest trading harbor, lined with terraced rooftops, lantern-lit streets, and
              stalls selling everything from tea to carved jade. Time your visit with the annual Lantern
              Rite to see thousands of lanterns released over the water at once.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-right">
          <img class="stop-banner-img"
               src="assets/img/stops/mt-aocang.jpg" alt="Mt. Aocang, Liyue, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">2</span>
              <h3>Mt. Aocang</h3>
              <p>A dramatic mountain range on the city's outskirts, known for scenic overlooks and local
              folklore passed down through generations of traders.</p>
            </div>
          </div>
        </div>
        <div class="stop-banner stop-left">
          <img class="stop-banner-img"
               src="assets/img/stops/wangshu-inn.jpg" alt="Wangshu Inn, Liyue, Teyvat" loading="lazy">
          <div class="stop-banner-overlay">
            <div class="stop-banner-text">
              <span class="stop-number">3</span>
              <h3>Wangshu Inn</h3>
              <p>A multi-tiered inn built atop a stone outcrop in Dihua Marsh, long favored by traveling
              merchants for its cliffside views stretching toward Mt. Qingce and the Jueyun Karst.</p>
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
          <img src="assets/img/stops/mt-aocang.jpg" alt="Mt. Aocang, Liyue, Teyvat" loading="lazy">
          <figcaption>Greetings from Mt. Aocang</figcaption>
        </figure>
        <div class="postcard-body">
          <div class="price-info">
            <div>
              <div class="amount">&#8369;<?= e(num($pkg['price_per_person'])) ?> <span>per person</span></div>
              <p>Popular with families and groups of <?= (int) $pkg['min_guests'] ?>&ndash;<?= (int) $pkg['max_guests'] ?> for shared meals and harbor tours.</p>
            </div>
            <ul class="spec-list">
              <li><strong>Duration:</strong> <?= e(pkg_duration_slash($pkg)) ?></li>
              <li><strong>Covers:</strong> Guided stops, local transfers, lantern-lit night market tour, regional lunch at Wangshu Inn</li>
              <li><strong>Not Included:</strong> Airfare, personal expenses, travel insurance</li>
            </ul>
            <?php render_departures($pkg); ?>
          </div>
          <div class="postcard-side">
            <svg class="nation-stamp" viewBox="0 0 100 100" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="50" cy="50" r="46" stroke-width="2" stroke-dasharray="3.5 3.5"/><circle cx="50" cy="50" r="37" stroke-width="1.2"/><g transform="translate(26,26) scale(2)" stroke-width="0.9"><path d="M12 3l7 6-7 12-7-12z"/><path d="M5 9h14"/></g></svg>
            <a href="#book=liyue" class="btn postcard-book" data-open-form="booking" data-package="liyue">Book Now</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Itinerary: day-by-day timeline -->
  <section class="block alt itinerary-section">
      <img class="itinerary-decor" src="assets/img/bg-elements/lanterns-liyue.webp" alt="" aria-hidden="true" loading="lazy">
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
          <strong>Arrival &amp; Check-in</strong>
          <span>Check-in at Liyue Harbor and a light afternoon walk through the market stalls before
          evening.</span>
          <div class="night-activity">
            <span class="time-label">Night 1</span>
            <strong>Harbor Night Market</strong>
            <span>An evening walking tour of Liyue Harbor's lantern-lit streets and night market.</span>
          </div>
        </li>
        <li>
          <strong>Mt. Aocang Day Trip</strong>
          <span>Full-day excursion to Mt. Aocang with a local-legends storytelling session at a scenic
          viewpoint.</span>
          <div class="night-activity">
            <span class="time-label">Night 2</span>
            <strong>Folklore by Lantern Light</strong>
            <span>A quiet evening back in the harbor, trading stories heard at Mt. Aocang over tea.</span>
          </div>
        </li>
        <li>
          <strong>Wangshu Inn Experience</strong>
          <span>Transfer to Wangshu Inn for a regional lunch and a relaxed afternoon taking in the cliffside
          views.</span>
          <div class="night-activity">
            <span class="time-label">Night 3</span>
            <strong>Cliffside Dinner</strong>
            <span>Dinner at Wangshu Inn as the lanterns come out along the coast, with the cliffside view lit
            up after dark.</span>
          </div>
        </li>
        <li>
          <strong>Markets &amp; Departure</strong>
          <span>Final morning free for souvenir shopping in the harbor markets before afternoon departure.</span>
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
            <span class="nation-title-a">Liyue</span>
            <span class="nation-title-b">Package FAQs</span>
          </h2>
        </div>
        <div class="faq-item">
          <h4>How much would this cost for a group of 4?</h4>
          <p>The Liyue package is <?= e(num($pkg['price_per_person'])) ?> PHP per person, so a group of 4 would total <?= e(num($pkg['price_per_person'] * 4)) ?> PHP; group
          rates and inclusions stay the same regardless of group size for parties up to <?= (int) $pkg['max_guests'] ?>.</p>
        </div>
        <div class="faq-item">
          <h4>Is Wangshu Inn accommodation included?</h4>
          <p>The visit to Wangshu Inn is a guided day experience with lunch included; overnight stays are
          based in Liyue Harbor for the full itinerary.</p>
        </div>
        <div class="faq-item">
          <h4>Can dietary preferences be accommodated?</h4>
          <p>Yes. Please inform us of any dietary restrictions at the time of inquiry so we can adjust
          the included meals.</p>
        </div>
      </div>
      <img class="faq-chibi" src="assets/img/chibis/hutao-liyue.png"
           alt="Hu Tao, thinking" loading="lazy">
    </div>
  </section>

  <!-- Closing call-to-action -->
  <section class="block alt">
    <div class="container" style="text-align:center;">
      <h2>
        <span class="nation-title-a">Ready to Explore</span>
        <span class="nation-title-b">Liyue?</span>
      </h2>
      <p style="max-width:52ch;margin:0 auto 20px;">
        Your Liyue route is already planned. Choose your dates, group size, and package in our
        booking form and we&rsquo;ll confirm availability within 24 hours. Have a question first? Katheryne
        is waiting in the corner of the page.
      </p>
      <a href="#book=liyue" class="btn" data-open-form="booking" data-package="liyue">Book This Journey</a>
    </div>
  </section>

  <!-- Page navigation: back to home, plus the previous/next nation -->
  <nav class="page-nav-section" aria-label="Nation pages">
    <div class="container page-nav">
      <span class="page-nav-prev"><a href="mondstadt.php" class="page-nav-link">&larr; Mondstadt</a></span>
      <span class="page-nav-home"><a href="index.php">&larr; Back to Home</a><a href="#top" class="page-nav-top">&uarr; Back to Top</a></span>
      <span class="page-nav-next"><a href="inazuma.php" class="page-nav-link">Inazuma &rarr;</a></span>
    </div>
  </nav>

</main>
  <?php render_site_footer(); ?>
<?php render_scripts(); ?>
</body>
</html>

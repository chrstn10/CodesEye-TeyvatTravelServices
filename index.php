<?php
/**
 * Home page: hero, agency story, the Director, nation cards, FAQ and contact links.
 *
 * Package prices and details come from the database, so the Director's changes appear here.
 */
$PH_ROOT = '';
require __DIR__ . '/includes/bootstrap.php';

// Load active packages for the nation cards.
$homePackages = all_packages(true);
$durations = [];
foreach ($homePackages as $p) {
    $durations[(int) $p['duration_days'] * 100 + (int) $p['duration_nights']] = pkg_duration($p);
}
ksort($durations);
$faqPkg = package_by_slug('liyue') ?: ($homePackages[0] ?? ['name' => 'Liyue', 'price_per_person' => 15000]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home | Primordial Haven</title>
<meta name="description" content="Primordial Haven is an independent travel agency founded by a former traveler, offering guided tours across all seven nations of Teyvat.">
<meta property="og:type" content="website">
<meta property="og:title" content="Home | Primordial Haven">
<meta property="og:description" content="Primordial Haven is an independent travel agency founded by a former traveler, offering guided tours across all seven nations of Teyvat.">
<meta property="og:image" content="assets/img/home-hero.png">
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
<body id="top" class="home-page">

  <?php render_site_header('home'); ?>

  <main>
  <!-- Hero: full-width photo with the main headline and two buttons -->
  <section class="hero hero-full">
    <div class="hero-media animate-pan">
      <img src="assets/img/home-hero.png" alt="Scenic view of Teyvat">
    </div>
    <div class="hero-content-full">
      <h1>Your Journey Across Seven Nations Begins Here</h1>
      <p class="lede">Independent Travel Agency &middot; Founded by a Former Traveler</p>
      <div class="btn-row">
        <a href="#nations" class="btn">Explore Teyvat</a>
        <a href="#contact" class="btn btn-outline" data-open-form="inquiry">Inquire Now</a>
        <a href="#book" class="btn btn-book" data-open-form="booking">Book Now</a>
      </div>
    </div>
    <a href="#about" class="scroll-cue" aria-label="Scroll down to learn more">&#9660;</a>
  </section>

   <!-- Our Story: how the agency started and why this site exists -->
  <section class="block story-section" id="about">
    <div class="container story-layout">
      <div class="story-text">
        <div class="section-head">
          <span class="eyebrow">Our Story</span>
          <h2>From Solo Traveler <span class="accent-gold">to Sole Proprietor</span></h2>
        </div>
        <p class="lede-center">Welcome to Teyvat, a land shaped by seven elements and watched
        over by seven Archons, where every nation carries its own customs, landscape, and story.
        Primordial Haven designs and guides tours through all seven of them.</p>
        <div class="story-body">
          <p>Primordial Haven began as a notebook of hand-drawn maps and travel notes,
          gathered over years of independent journeys across all seven nations. What started as
          word-of-mouth trip planning for friends grew into a full-time agency, though it is still
          run single-handedly by its Director, who now juggles every inquiry, itinerary, and
          booking by hand across Messenger, SMS, and email.</p>
          <p>With seven nations to cover, each with its own pricing and seasonal details, the same
          questions keep coming in one at a time: What are the packages for Liyue? How much for a
          group of four? Is this date open? This website is the agency's first step toward a
          single, organized home for its brand, its packages, and the answers clients ask for
          most.</p>
        </div>
      </div>
      <div class="photo-frame-wrap story-photo">
        <div class="photo-frame">
          <img src="assets/img/lumine-horizon.jpg" alt="Lumine looking out over a sea of clouds at sunset" loading="lazy">
        </div>
      </div>
    </div>
  </section>

  <!-- Meet the Director: Lumine's photo and bio -->
  <section class="block alt" id="director">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Meet the Director</span>
        <h2 class="nowrap-heading">A Traveler First, <span class="accent-gold">Now an Owner</span></h2>
      </div>
      <div class="profile-wrap">
        <div class="photo-frame-wrap">
          <div class="photo-frame portrait">
            <img src="assets/img/founder-portrait.jpg" alt="Lumine, Founder and Director of Primordial Haven" style="object-position:50% 8%;">
          </div>
        </div>
        <div>
          <h3 style="font-family:'Lora',serif;font-size:1.3rem;">Lumine, Founder &amp; Director</h3>
          <p>Before founding Primordial Haven, Lumine spent the better part of a decade
          traveling independently across all seven nations. She slept in countryside inns
          near Mondstadt, learned trade routes through Liyue Harbor, joined shrine rituals in
          Inazuma, studied in the academic quarters of Sumeru, watched opera performances in
          Fontaine, followed festival crowds in Natlan, and ventured into the frontier of
          Snezhnaya.</p>
          <blockquote>"I never wanted to build a travel agency that sells destinations it's never
          seen. Every route on this site is one I've walked myself. I just happen to also
          handle the invoices now."</blockquote>
          <p>That hands-on, seen-it-herself approach has always been the foundation of how Lumine
          runs the agency. It is also why this website carries her voice throughout, not as a
          generic agency page, but with the same personal touch she has built her business on, now
          available to answer the questions she used to field one message at a time.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Explore the Seven Nations: one card per nation -->
  <section class="block" id="nations">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Tour Packages</span>
        <h2 class="nowrap-heading">Explore the <span class="accent-gold">Seven Nations of Teyvat</span></h2>
        <p class="nations-caption">Click on a nation to explore its full itinerary.</p>
      </div>
      <!-- Package filters: narrow the nation cards by duration and group size -->
      <div class="package-filter">
        <p class="package-filter-intro">Find Your Perfect Package. Use the filters below to discover tours that suit your preferences.</p>
        <div class="package-filter-row">
          <div class="filter-field">
            <label for="filter-duration">Duration:</label>
            <select id="filter-duration">
              <option value="all">All</option>
              <?php foreach ($durations as $d): ?>
              <option value="<?= e($d) ?>"><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="filter-field">
            <label for="filter-guests">Guest Count:</label>
            <select id="filter-guests">
              <option value="all">All</option>
              <option value="1-2">1&ndash;2 Guests (Solo or Pair)</option>
              <option value="3-5">3&ndash;5 Guests (Small Group)</option>
              <option value="6-8">6&ndash;8 Guests (Group)</option>
              <option value="9-10">9&ndash;10 Guests (Large Group)</option>
            </select>
          </div>
        </div>
        <p class="package-filter-empty" id="filter-empty" role="status" aria-live="polite" hidden>
          No packages match those filters yet. Try a different duration or guest count, or
          <button type="button" class="filter-reset" id="filter-reset">show all packages</button>.
        </p>
      </div>
      <div class="nations-carousel">
        <div class="nations-track">
          <?php foreach ($homePackages as $i => $p): ?>
          <a id="slide-<?= e($p['slug']) ?>" class="nation-slide" href="<?= e(url($p['page_url'] ?: 'packages.php?q=' . urlencode($p['name']))) ?>"
             data-duration="<?= e(pkg_duration($p)) ?>" data-min-guests="<?= (int) $p['min_guests'] ?>" data-max-guests="<?= (int) $p['max_guests'] ?>"
             style="background-image:url('<?= e(url('assets/img/' . $p['hero_image'])) ?>');--nc:<?= e($p['accent_color']) ?>;">
            <div class="nation-slide-top">
              <span class="nation-slide-num"><?= $i + 1 ?></span>
              <h3><?= nation_icon($p['slug'], false) ?><?= e($p['name']) ?></h3>
            </div>
            <div class="nation-slide-bottom">
              <span class="region"><?= e(duration_short((int) $p['duration_days'], (int) $p['duration_nights'])) ?> &middot; &#8369;<?= e(num($p['price_per_person'])) ?></span>
              <p><?= e($p['tagline']) ?></p>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
      <p class="nations-more"><a href="<?= e(url('packages.php')) ?>" class="btn btn-outline">See All Packages &amp; Departure Dates</a></p>
    </div>
  </section>

  <!-- Why Book With Us: 3 plain cards, same style as every other card -->
  <section class="block">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Why Book With Us</span>
        <h2>Personal Service, <span class="accent-gold">From Someone Who's Been There</span></h2>
      </div>
      <div class="grid grid-3">
        <div class="card">
          <span class="tag">Firsthand Routes</span>
          <h3>Traveler-Tested Itineraries</h3>
          <p>Every stop on every package has been personally visited and vetted by the Director,
          with no third-party guesswork.</p>
        </div>
        <div class="card">
          <span class="tag">One Point of Contact</span>
          <h3>No Middlemen, No Hand-Offs</h3>
          <p>You work directly with the person planning your trip from your first inquiry to your
          final payment follow-up.</p>
        </div>
        <div class="card">
          <span class="tag">Seven Nations, One Agency</span>
          <h3>Full Coverage of Teyvat</h3>
          <p>Whether it's a weekend in Mondstadt or a five-day expedition to Snezhnaya, every
          region is planned with the same level of care.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- FAQ: general booking questions -->
  <section class="block faq-section" id="faq">
    <div class="container faq-layout">
      <div class="faq-content">
        <div class="section-head">
          <span class="eyebrow">Frequently Asked Questions</span>
          <h2>General <span class="accent-gold">Booking Questions</span></h2>
        </div>
        <div class="faq-item">
          <h4>How do I book a tour?</h4>
          <p>Log in or create a free account, then tap Katheryne in the corner of any page and choose &ldquo;Book a
          trip&rdquo;, or use the Book Now button on a nation&rsquo;s page. Pick a package, a departure date, and your
          travelers. You&rsquo;ll get a booking ID and invoice right away, and can track everything in My Bookings.</p>
        </div>
        <div class="faq-item">
          <h4>How much would a package cost for a group of 4?</h4>
          <p>All package prices are listed per person on each nation's page. Multiply the base price
          by your group size for an estimate. For example, the <?= e($faqPkg['name']) ?> package (&#8369;<?= e(num($faqPkg['price_per_person'])) ?> per person)
          would total &#8369;<?= e(num($faqPkg['price_per_person'] * 4)) ?> for a group of 4. Let us know your group size when you inquire and
          we will confirm the exact total.</p>
        </div>
        <div class="faq-item">
          <h4>Is my preferred date available?</h4>
          <p>Each package has set departure dates with a limited number of seats. The booking form and the
          <a href="<?= e(url('packages.php')) ?>">Packages page</a> show how many seats are left on every date, and
          sold-out dates are clearly marked.</p>
        </div>
        <div class="faq-item">
          <h4>What payment methods do you accept?</h4>
          <p>We currently accept bank transfer, GCash, and cash payment for down payments and full
          balances. Payment details are shared directly once your itinerary is confirmed.</p>
        </div>
        <div class="faq-item">
          <h4>Can an itinerary be customized?</h4>
          <p>Minor adjustments (meal preferences, added rest days) can often be accommodated on
          request. Let us know your needs when you inquire and we'll do our best to work them in.</p>
        </div>
        <div class="faq-item">
          <h4>What is your cancellation policy?</h4>
          <p>Cancellation terms depend on how close to the travel date the request is made. Full
          terms are shared and confirmed with each client at the time of booking.</p>
        </div>
      </div>
      <img class="faq-chibi" src="assets/img/chibis/lumine-home.png"
           alt="Lumine, thinking" loading="lazy">
    </div>
  </section>

  <!-- Get in Touch: follow and support the agency's social pages -->
  <section class="block alt" id="contact">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Get In Touch</span>
        <h2>Follow Our <span class="accent-gold">Journey Across Teyvat</span></h2>
      </div>
      <p class="contact-lede">Primordial Haven is a one-traveler agency that grows by word of mouth. Follow our pages
      for new routes, open travel dates, and stories from the road, and share them with a friend who
      has been dreaming of Teyvat. Every follow helps the next journey happen.</p>
      <div class="contact-grid">
        <div class="contact-item">
          <div class="contact-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8a0 0 0 0 1 0 0Z"/></svg>
          </div>
          <span class="label">Facebook</span>
          <p>Primordial Haven</p>
          <span class="hint">Announcements, open dates, and traveler stories</span>
        </div>
        <div class="contact-item">
          <div class="contact-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="0.6" fill="currentColor"/></svg>
          </div>
          <span class="label">Instagram</span>
          <p>@primordialhaven</p>
          <span class="hint">Photo diaries from all seven nations</span>
        </div>
        <div class="contact-item">
          <div class="contact-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.4 2.8 2.3 4.6 5 4.8"/></svg>
          </div>
          <span class="label">TikTok</span>
          <p>@primordialhaven</p>
          <span class="hint">Short clips from every route we guide</span>
        </div>
        <div class="contact-item">
          <div class="contact-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
          </div>
          <span class="label">Business Hours</span>
          <p>Monday &ndash; Saturday, 9:00 AM &ndash; 6:00 PM</p>
          <span class="hint">Inquiries and bookings are answered within these hours (GMT+8)</span>
        </div>
      </div>
    </div>
  </section>

  <!-- Bottom of page: back to the top -->
  <nav class="page-nav-section" aria-label="Page navigation">
    <div class="container page-nav page-nav-single">
      <span class="page-nav-home"><a href="#top" class="page-nav-top">&uarr; Back to Top</a></span>
    </div>
  </nav>
  </main>

  <?php render_site_footer(); ?>
<?php render_scripts(['package-filter.js']); ?>
</body>
</html>

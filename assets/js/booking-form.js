/**
 * Booking form, shown in the shared pop-up (registered with PHModal in
 * form-modal.js).
 *
 * Three steps: 1. trip details -> 2. itemized invoice preview -> 3. booking
 * reference. Customers must be logged in; guests go to the Log in pop-up
 * first and come back here afterwards.
 *
 * Packages, departure dates, seats left and add-ons come from the database
 * (window.PH_PACKAGES / PH_ADDONS, refreshed from api/packages.php each
 * time the form opens). The server (api/booking.php) re-checks every value,
 * recalculates every price and locks the departure while counting seats,
 * so two people can never take the last seat at the same time.
 */
(function () {
  "use strict";

  var F = window.PHForms;
  var DRAFT_KEY = "ph-booking-draft";
  var MAX_SPECIAL = 500;

  // Markup for all three steps.
  var TEMPLATE = `
  <!-- Step 1: trip details -->
  <section class="form-card booking-card" id="booking-step-1" aria-labelledby="booking-step-1-title">
    <button type="button" class="form-close" data-modal-close aria-label="Close booking form">&times;</button>
    <header class="form-head">
      <img class="form-logo" src="${F.root()}assets/img/logo-shadow-transparent.png" alt="Primordial Haven">
      <h2 id="booking-step-1-title" tabindex="-1">Booking Form</h2>
    </header>
    <ol class="form-steps" aria-label="Booking steps">
      <li class="is-current" aria-current="step">Trip Details</li><li>Review Invoice</li><li>Done</li>
    </ol>

    <form id="booking-form-el" class="form-body" novalidate>
      <h3 class="form-subhead">Contact Person</h3>
      <fieldset class="field-group">
        <legend class="field-label">Name:<span class="req" aria-hidden="true">*</span></legend>
        <div class="field-row field-row-2">
          <div class="field">
            <label class="sr-only" for="booking-first-name">First Name</label>
            <input class="pill-input" type="text" id="booking-first-name" name="firstName" placeholder="First Name"
                   autocomplete="given-name" maxlength="60" required aria-describedby="booking-first-name-error">
            <p class="field-error" id="booking-first-name-error" hidden></p>
          </div>
          <div class="field">
            <label class="sr-only" for="booking-last-name">Last Name</label>
            <input class="pill-input" type="text" id="booking-last-name" name="lastName" placeholder="Last Name"
                   autocomplete="family-name" maxlength="60" required aria-describedby="booking-last-name-error">
            <p class="field-error" id="booking-last-name-error" hidden></p>
          </div>
        </div>
      </fieldset>
      <div class="field-row field-row-2">
        <div class="field">
          <label class="field-label" for="booking-email">Email Address:<span class="req" aria-hidden="true">*</span></label>
          <input class="pill-input" type="email" id="booking-email" name="email" placeholder="example@email.com"
                 autocomplete="email" maxlength="120" required aria-describedby="booking-email-error">
          <p class="field-error" id="booking-email-error" hidden></p>
        </div>
        <div class="field">
          <label class="field-label" for="booking-phone">Phone Number:<span class="req" aria-hidden="true">*</span></label>
          <input class="pill-input" type="tel" id="booking-phone" name="phone" placeholder="(+63) 9XX-XXX-XXXX"
                 autocomplete="tel" inputmode="tel" maxlength="20" required aria-describedby="booking-phone-error">
          <p class="field-error" id="booking-phone-error" hidden></p>
        </div>
      </div>

      <h3 class="form-subhead">Select Your Package</h3>
      <div class="field">
        <label class="field-label" for="booking-package-select">Package:<span class="req" aria-hidden="true">*</span></label>
        <select class="pill-input pill-select" id="booking-package-select" name="package" required aria-describedby="booking-package-select-error">
          <option value="" selected>Select a Package</option>
        </select>
        <p class="field-error" id="booking-package-select-error" hidden></p>
      </div>

      <div class="field">
        <label class="field-label" for="booking-slot">Departure Date:<span class="req" aria-hidden="true">*</span></label>
        <select class="pill-input pill-select" id="booking-slot" name="slot" required aria-describedby="booking-slot-hint booking-slot-error" disabled>
          <option value="">Choose a Package First</option>
        </select>
        <p class="field-hint" id="booking-slot-hint">Only dates with open seats can be picked. Sold-out dates are shown for reference.</p>
        <p class="field-error" id="booking-slot-error" hidden></p>
      </div>

      <div class="field-row field-row-2 field-row-dates">
        <div class="field">
          <label class="field-label" for="booking-check-in">Check In Date:</label>
          <input class="pill-input" type="text" id="booking-check-in" placeholder="Pick a departure" readonly tabindex="-1">
        </div>
        <div class="field">
          <label class="field-label" for="booking-check-out">Check Out Date:</label>
          <input class="pill-input" type="text" id="booking-check-out" placeholder="Filled in for you" readonly tabindex="-1"
                 title="Check-in date plus the package's number of nights">
        </div>
      </div>

      <div class="field field-guests-row">
        <label class="field-label" for="booking-guests">Number of Guests:<span class="req" aria-hidden="true">*</span></label>
        <div class="stepper">
          <button type="button" class="stepper-btn" data-step="-1" aria-label="One guest fewer">&minus;</button>
          <input class="pill-input" type="number" id="booking-guests" name="guests" min="1" max="50" step="1" value="1"
                 inputmode="numeric" required aria-describedby="booking-guests-hint booking-guests-error">
          <button type="button" class="stepper-btn" data-step="1" aria-label="One guest more">+</button>
        </div>
        <p class="field-hint" id="booking-guests-hint"></p>
        <p class="field-error" id="booking-guests-error" hidden></p>
      </div>

      <fieldset class="field-group travelers" id="booking-travelers">
        <legend class="form-subhead">Traveler Names</legend>
        <p class="field-hint">Names as they appear on each traveler&rsquo;s ID. You can add birthdays and ID numbers later in My Bookings.</p>
        <div id="booking-traveler-list"></div>
        <p class="field-error" id="booking-travelers-error" hidden></p>
      </fieldset>

      <fieldset class="field-group addons" id="booking-addons" hidden>
        <legend class="form-subhead">Additional Services <span class="opt">(optional)</span></legend>
        <div id="booking-addon-list" class="addon-list"></div>
      </fieldset>

      <div class="field">
        <label class="field-label" for="booking-special">Special Requests: <span class="opt">(optional)</span></label>
        <textarea class="pill-input pill-textarea" id="booking-special" name="special" rows="3" maxlength="${MAX_SPECIAL}"
                  placeholder="Dietary needs, room preferences, accessibility, celebrations..."
                  aria-describedby="booking-special-error"></textarea>
        <p class="field-error" id="booking-special-error" hidden></p>
      </div>

      <div class="booking-estimate" id="booking-estimate" aria-live="polite" hidden></div>

      <div class="form-actions form-actions-center">
        <button type="submit" class="pill-btn pill-btn-gold">Review Invoice</button>
      </div>
    </form>
  </section>

  <!-- Step 2: itemized invoice preview -->
  <section class="form-card booking-card" id="booking-step-2" aria-labelledby="booking-step-2-title" hidden>
    <button type="button" class="form-close" data-modal-close aria-label="Close booking form">&times;</button>
    <header class="form-head">
      <img class="form-logo" src="${F.root()}assets/img/logo-shadow-transparent.png" alt="Primordial Haven">
      <h2 id="booking-step-2-title" tabindex="-1">Review Your Booking</h2>
    </header>
    <ol class="form-steps" aria-label="Booking steps">
      <li class="is-done">Trip Details</li><li class="is-current" aria-current="step">Review Invoice</li><li>Done</li>
    </ol>

    <div class="form-body">
      <div class="receipt">
        <h3 class="receipt-title">Trip</h3>
        <dl class="receipt-rows">
          <div class="receipt-row"><dt>Package</dt><dd data-confirm="package"></dd></div>
          <div class="receipt-row"><dt>Duration</dt><dd data-confirm="duration"></dd></div>
          <div class="receipt-row"><dt>Check In</dt><dd data-confirm="checkIn"></dd></div>
          <div class="receipt-row"><dt>Check Out</dt><dd data-confirm="checkOut"></dd></div>
          <div class="receipt-row"><dt>Travelers</dt><dd data-confirm="travelers"></dd></div>
        </dl>

        <h3 class="receipt-title">Contact</h3>
        <dl class="receipt-rows">
          <div class="receipt-row"><dt>Name</dt><dd data-confirm="name"></dd></div>
          <div class="receipt-row"><dt>Email</dt><dd data-confirm="email"></dd></div>
          <div class="receipt-row"><dt>Phone</dt><dd data-confirm="phone"></dd></div>
          <div class="receipt-row" data-confirm-row="special"><dt>Requests</dt><dd data-confirm="special"></dd></div>
        </dl>

        <h3 class="receipt-title">Invoice Preview</h3>
        <table class="invoice-lines">
          <thead><tr><th scope="col">Item</th><th scope="col">Qty</th><th scope="col">Price</th><th scope="col">Amount</th></tr></thead>
          <tbody id="booking-invoice-lines"></tbody>
          <tfoot><tr><th scope="row" colspan="3">Total</th><td id="booking-invoice-total"></td></tr></tfoot>
        </table>
      </div>
      <p class="confirm-intro">Your invoice number is issued when you submit. Full payment is due within
      3 days, or 7 days before departure, whichever comes first. Seats are held while your booking is pending.</p>

      <p class="field-error form-error" id="booking-submit-error" role="alert" hidden></p>

      <div class="form-actions form-actions-split">
        <button type="button" class="pill-btn pill-btn-cream" id="booking-back-btn">Back</button>
        <button type="button" class="pill-btn pill-btn-gold" id="booking-submit-btn">Submit Booking</button>
      </div>
    </div>
  </section>

  <!-- Step 3: booking reference -->
  <section class="form-card form-notice booking-card" id="booking-step-3" aria-labelledby="booking-step-3-title" hidden>
    <button type="button" class="form-close" data-modal-close aria-label="Close booking form">&times;</button>
    <div class="notice-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
    </div>
    <h2 id="booking-step-3-title" tabindex="-1">Your booking has been submitted!</h2>
    <p>Thank you for trusting Primordial Haven. Keep these references for your payment:</p>
    <dl class="ref-grid">
      <div><dt>Booking ID</dt><dd id="booking-ref"></dd></div>
      <div><dt>Invoice No.</dt><dd id="booking-invoice"></dd></div>
      <div><dt>Total</dt><dd id="booking-total"></dd></div>
      <div><dt>Pay By</dt><dd id="booking-deadline"></dd></div>
    </dl>
    <div class="form-actions form-actions-split">
      <button type="button" class="pill-btn pill-btn-light" id="booking-okay-btn">Close</button>
      <a class="pill-btn pill-btn-gold" id="booking-view-link" href="#">View My Booking</a>
    </div>
  </section>
`;

  // Package and add-on data printed into the page by PHP.
  function packages() { return window.PH_PACKAGES || []; }
  function addons() { return window.PH_ADDONS || []; }

  /** Finds a package by its slug, or null. */
  function pkgBySlug(slug) {
    var list = packages();
    for (var i = 0; i < list.length; i++) if (list[i].slug === slug) return list[i];
    return null;
  }

  /** Finds a departure of package p by ID, or null. */
  function slotById(p, id) {
    if (!p) return null;
    for (var i = 0; i < p.slots.length; i++) if (String(p.slots[i].id) === String(id)) return p.slots[i];
    return null;
  }

  /** Finds an add-on by ID, or null. */
  function addonById(id) {
    var list = addons();
    for (var i = 0; i < list.length; i++) if (String(list[i].id) === String(id)) return list[i];
    return null;
  }

  /** Departure label with its availability, e.g. "Sun, Dec 20, 2026 — 4 seats left". */
  function slotLabel(s) {
    var tail = {
      soldout: " — Sold Out",
      cutoff: " — Booking Closed",
      few: " — Only " + s.seatsLeft + " seat" + (s.seatsLeft === 1 ? "" : "s") + " left",
      open: " — " + s.seatsLeft + " seats left"
    }[s.state] || "";
    return s.label + tail;
  }

  /** Creates an element with an optional class and plain-text content. */
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  /** Builds the form inside the pop-up and wires up its behavior; returns the PHModal hooks. */
  function mount(container, api) {
    container.innerHTML = TEMPLATE;

    var $ = function (id) { return container.querySelector("#booking-" + id); };
    var steps = { 1: $("step-1"), 2: $("step-2"), 3: $("step-3") };
    var form = $("form-el");
    var fields = {
      firstName: $("first-name"),
      lastName: $("last-name"),
      email: $("email"),
      phone: $("phone"),
      package: $("package-select"),
      slot: $("slot"),
      guests: $("guests"),
      special: $("special")
    };
    var checkIn = $("check-in");
    var checkOut = $("check-out");
    var guestsHint = $("guests-hint");
    var travelerList = $("traveler-list");
    var travelersError = $("travelers-error");
    var addonBox = $("addons");
    var addonList = $("addon-list");
    var estimate = $("estimate");
    var submitBtn = $("submit-btn");
    var submitError = $("submit-error");

    var booking = null;     // Checked values kept between steps.
    var triedNext = false;
    var currentStep = 1;
    var travelerNames = []; // [{first, last}], kept while the guest count changes.

    F.setupPhoneField(fields.phone);

    /* ---------- Dropdowns ---------- */
/** Fills the package dropdown, keeping the current choice if still offered. */
    function fillPackages() {
      var keep = fields.package.value;
      while (fields.package.options.length > 1) fields.package.remove(1);
      packages().forEach(function (p) {
        var opt = el("option", "", p.label + " · " + p.duration + " · " + F.formatPHP(p.price) + "/pax");
        opt.value = p.slug;
        fields.package.appendChild(opt);
      });
      if (pkgBySlug(keep)) fields.package.value = keep;
    }

    /** Fills the departure dropdown for the chosen package. */
    function fillSlots() {
      var p = pkgBySlug(fields.package.value);
      var keep = fields.slot.value;
      fields.slot.innerHTML = "";
      if (!p) {
        fields.slot.appendChild(el("option", "", "Choose a package first")).value = "";
        fields.slot.disabled = true;
        return;
      }
      var open = p.slots.filter(function (s) { return s.bookable; });
      var first = el("option", "", open.length ? "Select a Departure Date" : "No open departures right now");
      first.value = "";
      fields.slot.appendChild(first);
      p.slots.forEach(function (s) {
        var opt = el("option", "", slotLabel(s));
        opt.value = s.id;
        opt.disabled = !s.bookable;
        fields.slot.appendChild(opt);
      });
      fields.slot.disabled = false;
      var kept = slotById(p, keep);
      if (kept && kept.bookable) fields.slot.value = keep;
    }

    /** Lists the add-ons as checkboxes. */
    function fillAddons() {
      addonList.innerHTML = "";
      addons().forEach(function (a) {
        var label = el("label", "addon-item");
        var box = el("input");
        box.type = "checkbox";
        box.name = "addons";
        box.value = a.id;
        var text = el("span", "addon-text");
        text.appendChild(el("strong", "", a.name));
        if (a.description) text.appendChild(el("small", "", a.description));
        var price = el("span", "addon-price", F.formatPHP(a.price) + (a.perPerson ? " / person" : " / booking"));
        label.appendChild(box);
        label.appendChild(text);
        label.appendChild(price);
        addonList.appendChild(label);
      });
      addonBox.hidden = addons().length === 0;
    }

    /** IDs of the ticked add-ons. */
    function selectedAddonIds() {
      return Array.prototype.filter.call(addonList.querySelectorAll("input:checked"), function (b) { return true; })
        .map(function (b) { return Number(b.value); });
    }

    /* ---------- Travelers (one name row per guest) ---------- */

    /** Reads the traveler name rows. */
    function readTravelers() {
      return Array.prototype.map.call(travelerList.querySelectorAll(".traveler-row"), function (row) {
        return {
          first: row.querySelector("[data-first]").value.trim(),
          last: row.querySelector("[data-last]").value.trim()
        };
      });
    }

    /** Draws one name row per guest, keeping names already typed. */
    function renderTravelers() {
      var current = readTravelers();
      current.forEach(function (t, i) { travelerNames[i] = t; });
      var n = Math.max(1, Math.min(50, parseInt(fields.guests.value, 10) || 1));
      travelerList.innerHTML = "";
      for (var i = 0; i < n; i++) {
        var row = el("div", "traveler-row");
        var num = el("span", "traveler-num", String(i + 1));
        num.setAttribute("aria-hidden", "true");
        var first = el("input", "pill-input");
        first.type = "text";
        first.maxLength = 60;
        first.placeholder = i === 0 ? "First Name (Lead Traveler)" : "First Name";
        first.setAttribute("aria-label", "Traveler " + (i + 1) + " first name");
        first.setAttribute("data-first", "");
        var last = el("input", "pill-input");
        last.type = "text";
        last.maxLength = 60;
        last.placeholder = "Last Name";
        last.setAttribute("aria-label", "Traveler " + (i + 1) + " last name");
        last.setAttribute("data-last", "");
        var saved = travelerNames[i];
        if (saved) {
          first.value = saved.first;
          last.value = saved.last;
        } else if (i === 0) {
          first.value = fields.firstName.value.trim();
          last.value = fields.lastName.value.trim();
        }
        row.appendChild(num);
        row.appendChild(first);
        row.appendChild(last);
        travelerList.appendChild(row);
      }
    }

    /* ---------- Derived values ---------- */

    /** Updates dates, guest limits and the estimate after the package or departure changes. */
    function updateDerived() {
      var p = pkgBySlug(fields.package.value);
      var s = slotById(p, fields.slot.value);
      checkIn.value = s ? s.label : "";
      checkOut.value = s ? s.returnLabel : "";
      var max = 50, min = 1;
      if (p) {
        min = p.minGuests;
        max = p.maxGuests;
        if (s) max = Math.min(max, s.seatsLeft);
        guestsHint.textContent = "Group size for this package: " + p.minGuests + "–" + p.maxGuests +
          (s ? " · " + s.seatsLeft + " seat" + (s.seatsLeft === 1 ? "" : "s") + " left on this date" : "");
      } else {
        guestsHint.textContent = "";
      }
      fields.guests.min = min;
      fields.guests.max = Math.max(min, max);
      renderEstimate();
    }

    /** Invoice lines for the form data: the package per guest plus each add-on. */
    function invoiceLines(d) {
      var p = pkgBySlug(d.package);
      if (!p) return [];
      var guests = Number(d.guests) || 0;
      var lines = [{ name: p.label + " (" + p.duration + ")", qty: guests, price: p.price }];
      d.addons.forEach(function (id) {
        var a = addonById(id);
        if (a) lines.push({ name: a.name, qty: a.perPerson ? guests : 1, price: a.price });
      });
      return lines;
    }

    /** Sum of all invoice lines. */
    function total(lines) {
      return lines.reduce(function (sum, l) { return sum + l.qty * l.price; }, 0);
    }

    /** Shows the running price estimate under the form. */
    function renderEstimate() {
      var d = readForm();
      var p = pkgBySlug(d.package);
      if (!p || !(Number(d.guests) > 0)) {
        estimate.hidden = true;
        return;
      }
      estimate.hidden = false;
      estimate.textContent = "Estimated total: " + F.formatPHP(total(invoiceLines(d)));
    }

    /* ---------- Reading and checking ---------- */

    /** Reads every field (text trimmed). */
    function readForm() {
      return {
        firstName: fields.firstName.value.trim(),
        lastName: fields.lastName.value.trim(),
        email: fields.email.value.trim(),
        phone: fields.phone.value.trim(),
        package: fields.package.value,
        slot: fields.slot.value,
        guests: fields.guests.value.trim(),
        special: fields.special.value.trim(),
        travelers: readTravelers(),
        addons: selectedAddonIds()
      };
    }

    var NAME = /^[A-Za-zÀ-ɏ][A-Za-zÀ-ɏ .'\-]*$/;

    /** Checks the form like the server does; returns { field: message }. */
    function validate(d) {
      var errors = {};
      if (!d.firstName) errors.firstName = "Please enter your first name.";
      else if (!NAME.test(d.firstName)) errors.firstName = "Use letters, spaces, apostrophes, hyphens and periods only.";
      if (!d.lastName) errors.lastName = "Please enter your last name.";
      else if (!NAME.test(d.lastName)) errors.lastName = "Use letters, spaces, apostrophes, hyphens and periods only.";
      var emailMsg = F.emailError(d.email, true);
      if (emailMsg) errors.email = emailMsg;
      var phoneMsg = F.phoneError(d.phone, true);
      if (phoneMsg) errors.phone = phoneMsg;

      var p = pkgBySlug(d.package);
      if (!p) errors.package = "Please choose a package.";
      var s = slotById(p, d.slot);
      if (p && !s) errors.slot = p.slots.some(function (x) { return x.bookable; })
        ? "Please choose a departure date."
        : "This package has no open departures. Please send us an inquiry instead.";
      else if (s && !s.bookable) errors.slot = "That date is no longer available. Please choose another.";

      var n = Number(d.guests);
      if (!d.guests) errors.guests = "Please enter the number of guests.";
      else if (!Number.isInteger(n) || n < 1) errors.guests = "Number of guests must be a whole number, at least 1.";
      else if (p && n < p.minGuests) errors.guests = "This package needs at least " + p.minGuests + " guests.";
      else if (p && n > p.maxGuests) errors.guests = "This package allows up to " + p.maxGuests + " guests per booking.";
      else if (s && n > s.seatsLeft) errors.guests = "Only " + s.seatsLeft + " seat" + (s.seatsLeft === 1 ? "" : "s") + " left on this date.";

      var badTraveler = d.travelers.some(function (t) {
        return !t.first || !t.last || !NAME.test(t.first) || !NAME.test(t.last);
      });
      if (badTraveler) errors.travelers = "Please enter a first and last name (letters only) for every traveler.";

      if (d.special.length > MAX_SPECIAL) errors.special = "Please keep special requests under " + MAX_SPECIAL + " characters.";
      return errors;
    }

    /** Shows field errors, including the travelers list. */
    function showErrors(errors) {
      F.showErrors(fields, errors);
      travelersError.textContent = errors.travelers || "";
      travelersError.hidden = !errors.travelers;
      travelerList.classList.toggle("has-error", !!errors.travelers);
    }

    /** Saves the form and current step so nothing is lost on close or reload. */
    function saveDraft(step) {
      var d = readForm();
      F.save(DRAFT_KEY, { data: d, step: step });
    }

    /* ---------- Steps ---------- */

    /** Shows step n, labels the dialog with its heading and moves focus there. */
    function showStep(n) {
      currentStep = n;
      Object.keys(steps).forEach(function (k) { steps[k].hidden = Number(k) !== n; });
      var heading = steps[n].querySelector("h2");
      api.setLabel(heading.id);
      api.scrollTop();
      heading.focus({ preventScroll: true });
    }

    /** Fills step 2 with the trip summary and itemized invoice. */
    function renderConfirmation(d) {
      var p = pkgBySlug(d.package);
      var s = slotById(p, d.slot);
      var values = {
        package: p.label,
        duration: p.duration,
        checkIn: s.label,
        checkOut: s.returnLabel,
        travelers: d.travelers.map(function (t) { return t.first + " " + t.last; }).join(", "),
        name: d.firstName + " " + d.lastName,
        email: d.email,
        phone: F.formatPhone(d.phone),
        special: d.special || "None"
      };
      Object.keys(values).forEach(function (key) {
        // textContent: typed text is always shown as plain text, never HTML.
        steps[2].querySelector('[data-confirm="' + key + '"]').textContent = values[key];
      });
      var body = $("invoice-lines");
      body.innerHTML = "";
      var lines = invoiceLines(d);
      lines.forEach(function (l) {
        var tr = el("tr");
        tr.appendChild(el("td", "", l.name));
        tr.appendChild(el("td", "", String(l.qty)));
        tr.appendChild(el("td", "", F.formatPHP(l.price)));
        tr.appendChild(el("td", "", F.formatPHP(l.qty * l.price)));
        body.appendChild(tr);
      });
      $("invoice-total").textContent = F.formatPHP(total(lines));
    }

    /** Validates step 1 and moves to step 2; returns false if there are errors. */
    function goToConfirm() {
      var d = readForm();
      if (Object.keys(validate(d)).length) return false;
      booking = d;
      saveDraft(2);
      renderConfirmation(d);
      submitError.hidden = true;
      showStep(2);
      return true;
    }

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      triedNext = true;
      var errors = validate(readForm());
      showErrors(errors);
      if (Object.keys(errors).length) {
        var bad = F.firstInvalid(fields, errors) || travelerList.querySelector("input");
        if (errors.travelers && !F.firstInvalid(fields, errors)) {
          bad = Array.prototype.filter.call(travelerList.querySelectorAll("input"), function (i) { return !i.value.trim(); })[0] || bad;
        }
        if (bad) bad.focus();
        return;
      }
      goToConfirm();
    });

    ["input", "change"].forEach(function (type) {
      form.addEventListener(type, function (e) {
        if (e.target === fields.package && type === "change") {
          fillSlots();
          var p = pkgBySlug(fields.package.value);
          if (p && Number(fields.guests.value) < p.minGuests) fields.guests.value = p.minGuests;
          renderTravelers();
        }
        if (e.target === fields.guests) renderTravelers();
        if ((e.target === fields.firstName || e.target === fields.lastName) && travelerList.querySelector(".traveler-row")) {
          // Keep traveler 1 in sync with the contact name until it's edited separately.
          var row = travelerList.querySelector(".traveler-row");
          var t1 = travelerNames[0];
          var f = row.querySelector("[data-first]"), l = row.querySelector("[data-last]");
          if (!t1 || (t1.first === f.value && t1.last === l.value)) {
            if (e.target === fields.firstName) f.value = fields.firstName.value.trim();
            else l.value = fields.lastName.value.trim();
            travelerNames[0] = { first: f.value, last: l.value };
          }
        }
        updateDerived();
        saveDraft(1);
        if (triedNext) showErrors(validate(readForm()));
      });
    });

    Object.keys(fields).forEach(function (key) {
      fields[key].addEventListener("blur", function () {
        var v = fields[key].value.trim();
        if ((!v || v === "(+63) 9") && !triedNext) return;
        var errors = validate(readForm());
        if (errors[key]) F.setError(fields[key], errors[key]);
        else F.clearError(fields[key]);
      });
    });

    // − / + buttons around the guest count.
    Array.prototype.forEach.call(container.querySelectorAll(".stepper-btn"), function (btn) {
      btn.addEventListener("click", function () {
        var n = (parseInt(fields.guests.value, 10) || 0) + Number(btn.getAttribute("data-step"));
        var min = Number(fields.guests.min) || 1, max = Number(fields.guests.max) || 50;
        fields.guests.value = Math.max(min, Math.min(max, n));
        fields.guests.dispatchEvent(new Event("input", { bubbles: true }));
      });
    });

    $("back-btn").addEventListener("click", function () {
      saveDraft(1);
      showStep(1);
    });

    /* ---------- Submitting to api/booking.php ---------- */

    submitBtn.addEventListener("click", function () {
      if (!booking) return;
      var payload = {
        firstName: booking.firstName,
        lastName: booking.lastName,
        email: booking.email,
        phone: F.formatPhone(booking.phone),
        package: booking.package,
        slotId: Number(booking.slot),
        guests: Number(booking.guests),
        travelers: booking.travelers,
        addons: booking.addons,
        special: booking.special
      };
      submitBtn.disabled = true;
      submitBtn.textContent = "Submitting...";
      submitError.hidden = true;

      F.postJSON("api/booking.php", payload).then(function (res) {
        var b = res.body;
        if (b.ok) {
          F.remove(DRAFT_KEY);
          booking = null;
          triedNext = false;
          travelerNames = [];
          form.reset();
          showErrors({});
          $("ref").textContent = b.booking.ref;
          $("invoice").textContent = b.booking.invoice;
          $("total").textContent = F.formatPHP(b.booking.total);
          $("deadline").textContent = b.booking.deadlineLabel;
          $("view-link").href = F.root() + "account/booking.php?ref=" + encodeURIComponent(b.booking.ref);
          showStep(3);
          return;
        }
        if (res.status === 401) {
          api.close();
          window.PHModal.open("login", { message: "Your session ended. Please log in again to finish booking.", next: { form: "booking", package: payload.package } });
          return;
        }
        // Seats changed or a field was rejected: go back to step 1 and show why.
        if (b.refresh) refreshPackages();
        if (b.errors && Object.keys(b.errors).length) {
          showStep(1);
          showErrors(b.errors);
          var bad = F.firstInvalid(fields, b.errors);
          if (bad) bad.focus();
        }
        submitError.textContent = b.message || "Sorry, we couldn't save your booking. Please try again.";
        submitError.hidden = false;
      }).catch(function () {
        submitError.textContent = "We couldn't reach the server. Check that Laragon is running, then try again.";
        submitError.hidden = false;
      }).then(function () {
        submitBtn.disabled = false;
        submitBtn.textContent = "Submit Booking";
      });
    });

    /** Closes the pop-up without asking. */
    function close() {
      api.close();
    }
    $("okay-btn").addEventListener("click", close);

    // Loads the latest seats left (another traveler may have just booked).
    function refreshPackages() {
      return F.getJSON("api/packages.php").then(function (data) {
        if (data && data.packages) {
          window.PH_PACKAGES = data.packages;
          window.PH_ADDONS = data.addons || window.PH_ADDONS;
          fillPackages();
          fillSlots();
          updateDerived();
        }
      }).catch(function () { /* Offline or server error: keep the data printed into the page. */ });
    }

    fillPackages();
    fillAddons();

    /* ---------- What the pop-up calls ---------- */

    return {
      open: function (options) {
        var session = window.PH_SESSION || {};
        if (currentStep === 3) currentStep = 1;
        var saved = F.load(DRAFT_KEY);
        var d = saved && saved.data ? saved.data : {};

        fields.firstName.value = d.firstName || session.firstName || "";
        fields.lastName.value = d.lastName || session.lastName || "";
        fields.email.value = d.email || session.email || "";
        fields.phone.value = d.phone || session.phone || "";
        F.fixPhone(fields.phone);
        fields.special.value = d.special || "";
        travelerNames = d.travelers || [];

        var theme = document.body.getAttribute("data-theme") || "";
        var pick = pkgBySlug(options.package || "") ? options.package : (d.package || (pkgBySlug(theme) ? theme : ""));
        fields.package.value = pkgBySlug(pick) ? pick : "";
        fillSlots();
        if (d.slot && d.package === fields.package.value) {
          var s = slotById(pkgBySlug(d.package), d.slot);
          if (s && s.bookable) fields.slot.value = d.slot;
        }
        var p = pkgBySlug(fields.package.value);
        fields.guests.value = d.guests || (p ? p.minGuests : 1);
        Array.prototype.forEach.call(addonList.querySelectorAll("input"), function (box) {
          box.checked = (d.addons || []).indexOf(Number(box.value)) !== -1;
        });
        renderTravelers();
        updateDerived();
        submitError.hidden = true;

        if (!(saved && saved.step === 2 && goToConfirm())) showStep(1);
        refreshPackages();
      },
      onClose: function () {
        if (currentStep === 3) currentStep = 1;
      },
      askBeforeClose: function () {
        return currentStep !== 3;
      },
      save: function () {
        saveDraft(currentStep === 2 ? 2 : 1);
      },
      discard: function () {
        F.remove(DRAFT_KEY);
        booking = null;
        triedNext = false;
        travelerNames = [];
        form.reset();
        renderTravelers();
        showErrors({});
        submitError.hidden = true;
        currentStep = 1;
      }
    };
  }

  // Customers only: guests log in first, Directors are told to use the portal.
  window.PHModal.register("booking", {
    mount: mount,
    guard: function (options) {
      var session = window.PH_SESSION || {};
      if (!session.loggedIn) {
        window.PHModal.open("login", {
          message: "Please log in or create an account to book a trip. We’ll bring you right back to your booking.",
          next: { form: "booking", package: (options && options.package) || "" }
        });
        return false;
      }
      if (session.role === "director") {
        window.PHDirectorNotice({
          title: "Directors can’t book trips",
          message: "You’re logged in as the Director, so booking is turned off for this account. Manage customer bookings, seats and payments in the Director Portal.",
          ok: "Open Director Portal",
          href: "director/index.php"
        });
        return false;
      }
      return true;
    }
  });
})();

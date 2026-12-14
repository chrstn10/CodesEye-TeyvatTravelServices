/**
 * Small behaviors shared by the public site and both portals:
 * profile menu, dismissible flash messages, live countdowns, copy buttons,
 * the mail-app fallback, auto-submitting filters, the phone menu (☰) and
 * card labels for tables on phones.
 *
 * Confirmation dialogs live in confirm-dialog.js.
 */
(function () {
  "use strict";

  /* ---------- Profile menu ---------- */
  var menuBtn = document.querySelector(".profile-btn");
  var menu = document.getElementById("profile-menu-list");

  /** Opens or closes the profile menu and updates aria-expanded. */
  function setMenu(open) {
    if (!menu) return;
    menu.hidden = !open;
    menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
  }

  if (menuBtn && menu) {
    menuBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      setMenu(menu.hidden);
      if (!menu.hidden) {
        var first = menu.querySelector("a, button");
        if (first) first.focus();
      }
    });
    document.addEventListener("click", function (e) {
      if (!menu.hidden && !menu.contains(e.target)) setMenu(false);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !menu.hidden) {
        setMenu(false);
        menuBtn.focus();
      }
    });
  }

  /* ---------- Flash messages ---------- */
  Array.prototype.forEach.call(document.querySelectorAll(".flash"), function (flash) {
    var close = flash.querySelector(".flash-close");
    /** Fades the message out, then removes it. */
    function dismiss() {
      flash.classList.add("is-leaving");
      setTimeout(function () { flash.remove(); }, 200);
    }
    if (close) close.addEventListener("click", dismiss);
    if (!flash.classList.contains("flash-error")) setTimeout(dismiss, 6000);
  });

  /* ---------- Countdowns ----------
     <span data-countdown="2026-12-15T23:59:00+08:00" data-countdown-done="Overdue"></span>
     shows "2d 04h 13m" and updates every 30 seconds. */
  var countdowns = Array.prototype.slice.call(document.querySelectorAll("[data-countdown]"));

  /** Pads a number to two digits (4 becomes 04). */
  function pad(n) { return (n < 10 ? "0" : "") + n; }

  /** Updates every countdown on the page. */
  function tick() {
    var now = Date.now();
    countdowns.forEach(function (el) {
      var end = Date.parse(el.getAttribute("data-countdown"));
      if (isNaN(end)) return;
      var left = end - now;
      var holder = el.closest("[data-countdown-wrap]");
      if (left <= 0) {
        el.textContent = el.getAttribute("data-countdown-done") || "Time's Up";
        if (holder) holder.classList.add("is-overdue");
        return;
      }
      var mins = Math.floor(left / 60000);
      var days = Math.floor(mins / 1440);
      var hours = Math.floor((mins % 1440) / 60);
      var m = mins % 60;
      el.textContent = days > 0
        ? days + "d " + pad(hours) + "h " + pad(m) + "m"
        : pad(hours) + "h " + pad(m) + "m";
      if (holder) holder.classList.toggle("is-urgent", left < 24 * 3600 * 1000);
    });
  }

  if (countdowns.length) {
    tick();
    setInterval(tick, 30000);
  }

  /* ---------- Copy to clipboard ----------
     <button data-copy="text"> copies the text and shows "Copied!" briefly. */
  document.addEventListener("click", function (e) {
    var btn = e.target.closest && e.target.closest("[data-copy]");
    if (!btn) return;
    var label = btn.textContent;
    copyText(btn.getAttribute("data-copy"), function (ok) {
      btn.textContent = ok ? "Copied!" : "Press Ctrl+C";
      btn.classList.toggle("is-copied", ok);
      setTimeout(function () { btn.textContent = label; btn.classList.remove("is-copied"); }, 1800);
    });
  });

  /* ---------- "Open mail app" ----------
     A mailto: link does nothing when no email app is set up on the computer
     (common on school and shared PCs). If the page still has focus shortly
     after the click, no app opened, so offer Gmail or copying the address. */
  document.addEventListener("click", function (e) {
    var link = e.target.closest && e.target.closest("a[data-mailto]");
    if (!link || e.button !== 0 || e.ctrlKey || e.metaKey) return;
    var left = false;
    /** Records that the page lost focus, meaning an email app opened. */
    function onLeave() { left = true; }
    window.addEventListener("blur", onLeave, { once: true });
    document.addEventListener("visibilitychange", onLeave, { once: true });
    setTimeout(function () {
      window.removeEventListener("blur", onLeave);
      document.removeEventListener("visibilitychange", onLeave);
      if (left || !window.PHConfirm) return;
      var email = link.getAttribute("data-email");
      window.PHConfirm({
        title: "No email app opened",
        message: "This computer doesn’t seem to have an email app set up for links like this. You can reply in Gmail instead, or copy " + email + " and paste it into any email service.",
        ok: "Copy Email",
        cancel: "Close",
        alt: { label: "Reply in Gmail", href: link.getAttribute("data-gmail"), target: "_blank" },
        icon: "mail"
      }).then(function (yes) {
        if (yes) copyText(email, function (ok) {
          link.classList.toggle("is-copied", ok);
          setTimeout(function () { link.classList.remove("is-copied"); }, 1800);
        });
      });
    }, 1200);
  });

  /** Copies text to the clipboard, then calls done(true/false). */
  function copyText(text, done) {
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
    } else {
      // Clipboard API needs a secure context (e.g. plain http): use a hidden textarea instead.
      var ta = document.createElement("textarea");
      ta.value = text;
      ta.setAttribute("readonly", "");
      ta.style.position = "fixed";
      ta.style.opacity = "0";
      document.body.appendChild(ta);
      ta.select();
      var ok = false;
      try { ok = document.execCommand("copy"); } catch (err) { ok = false; }
      document.body.removeChild(ta);
      done(ok);
    }
  }

  /* ---------- Nights follow days ----------
     <input data-nights-from="pk-days" readonly> always shows days - 1, never below 0. */
  Array.prototype.forEach.call(document.querySelectorAll("[data-nights-from]"), function (nights) {
    var days = document.getElementById(nights.getAttribute("data-nights-from"));
    if (!days) return;
    var sync = function () {
      var d = parseInt(days.value, 10);
      nights.value = d >= 1 ? String(d - 1) : "";
    };
    days.addEventListener("input", sync);
    days.addEventListener("change", sync);
    sync();
  });

  /* ---------- Auto-submit filters ----------
     <select data-autosubmit> submits its form on change (no JS = Apply button). */
  Array.prototype.forEach.call(document.querySelectorAll("[data-autosubmit]"), function (el) {
    el.addEventListener("change", function () {
      if (!el.form) return;
      if (el.form.hasAttribute("data-live") && window.PHLiveSearch) return; // live-search.js handles it.
      el.form.submit();
    });
  });

  /* ---------- Phone menu (public header) ----------
     The ☰ button shows the main links as a panel under the header. */
  var header = document.querySelector(".site-header");
  var menuToggle = header && header.querySelector(".nav-menu-btn");
  if (menuToggle) {
    /** Opens or closes the phone menu and updates its button label. */
    var setNav = function (open) {
      header.classList.toggle("is-menu-open", open);
      menuToggle.setAttribute("aria-expanded", open ? "true" : "false");
      menuToggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
    };
    menuToggle.addEventListener("click", function (e) {
      e.stopPropagation();
      setNav(!header.classList.contains("is-menu-open"));
    });
    document.addEventListener("click", function (e) {
      if (header.classList.contains("is-menu-open") && !header.contains(e.target)) setNav(false);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && header.classList.contains("is-menu-open")) { setNav(false); menuToggle.focus(); }
    });
    // Opening a pop-up (Log in, Book Now...) from the menu closes it.
    header.addEventListener("click", function (e) {
      if (e.target.closest("#primary-nav a")) setNav(false);
    });
    window.matchMedia("(min-width: 641px)").addEventListener("change", function (mq) { if (mq.matches) setNav(false); });
  }

  /* ---------- Tables become cards on phones ----------
     Each cell gets its column name (data-label) so the phone layout can
     show "Customer: ..." in a stacked card. Re-run after live search. */
  function labelTables(root) {
    Array.prototype.forEach.call((root || document).querySelectorAll("table.data-table"), function (table) {
      var heads = Array.prototype.map.call(table.querySelectorAll("thead th"), function (th) { return th.textContent.trim(); });
      Array.prototype.forEach.call(table.querySelectorAll("tbody tr"), function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
          if (heads[i] && !td.hasAttribute("data-label")) td.setAttribute("data-label", heads[i]);
        });
      });
      table.classList.add("is-labelled");
    });
  }
  labelTables();
  window.PHLabelTables = labelTables;

  /* ---------- Catalog: "Filters" button on phones ---------- */
  var filterForm = document.querySelector(".catalog-filters");
  var filterBtn = filterForm && filterForm.querySelector(".filter-toggle");
  if (filterBtn) {
    var countEl = filterBtn.querySelector(".filter-toggle-count");
    filterBtn.addEventListener("click", function () {
      var open = !filterForm.classList.contains("is-open");
      filterForm.classList.toggle("is-open", open);
      filterBtn.setAttribute("aria-expanded", open ? "true" : "false");
    });
    filterForm.addEventListener("change", function () {
      var n = 0;
      Array.prototype.forEach.call(filterForm.elements, function (el) {
        if (!el.name || el.name === "q") return;
        if (el.type === "checkbox" ? el.checked : String(el.value).trim() !== "") n++;
      });
      countEl.textContent = n;
      countEl.hidden = n === 0;
    });
  }
})();

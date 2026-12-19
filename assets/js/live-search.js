/**
 * Live search: results update while the user types.
 *
 * 1. Filter forms (<form method="get" data-live>) on the catalog, booking
 *    queue and passenger list. After a short pause in typing, or when a
 *    dropdown or checkbox changes, the page is fetched in the background
 *    with the new filters and every [data-live-region] is swapped in place.
 *    The address bar is updated, so Back and refresh keep the filters.
 *    Without JavaScript the form still works with its Apply/Filter button.
 *
 * 2. Director top search (<form data-quick-search="api URL">) shows a
 *    dropdown of matching bookings and passengers while typing. Enter still
 *    opens the full results in the booking queue.
 */
(function () {
  "use strict";

  // Tells account-menu.js not to reload the page for these filters.
  window.PHLiveSearch = true;

  /** Returns a version of fn that runs only after ms milliseconds without new calls. */
  function debounce(fn, ms) {
    var t;
    return function () {
      var args = arguments, self = this;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(self, args); }, ms);
    };
  }

  // Builds "page.php?a=1&b=2" from the form, leaving out empty fields.
  function formUrl(form) {
    var params = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      if (String(value).trim() !== "") params.append(key, value);
    });
    var action = form.getAttribute("action") || location.pathname;
    var qs = params.toString();
    return action.split("?")[0] + (qs ? "?" + qs : "");
  }

  /* ---------- 1. Live filter forms ---------- */
  Array.prototype.forEach.call(document.querySelectorAll("form[data-live]"), function (form) {
    var controller = null;
    var lastUrl = formUrl(form);
    form.classList.add("is-live"); // Results update by themselves; CSS can hide the Apply button on phones.
    var regions = function () { return document.querySelectorAll("[data-live-region]"); };

    /** Fetches the page for the current filters and swaps in the new results. */
    function load() {
      var url = formUrl(form);
      if (url === lastUrl) return;
      lastUrl = url;
      if (controller) controller.abort();
      controller = typeof AbortController === "function" ? new AbortController() : null;
      Array.prototype.forEach.call(regions(), function (r) { r.classList.add("is-loading"); });
      form.setAttribute("aria-busy", "true");

      fetch(url, { credentials: "same-origin", signal: controller ? controller.signal : undefined, headers: { "X-Live-Search": "1" } })
        .then(function (res) {
          if (!res.ok) throw new Error("HTTP " + res.status);
          return res.text();
        })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, "text/html");
          Array.prototype.forEach.call(regions(), function (r) {
            var fresh = doc.querySelector('[data-live-region="' + r.getAttribute("data-live-region") + '"]');
            if (fresh) r.innerHTML = fresh.innerHTML;
            r.classList.remove("is-loading");
          });
          if (window.PHLabelTables) window.PHLabelTables();
          // Keep the "Clear" link in step with the filters.
          var freshForm = doc.querySelector("form[data-live]");
          var clear = form.querySelector(".filter-clear, .link-btn");
          var freshClear = freshForm && freshForm.querySelector(".filter-clear, .link-btn");
          if (clear && !freshClear) clear.hidden = true;
          if (clear && freshClear) clear.hidden = false;
          if (!clear && freshClear) (form.querySelector(".filter-actions") || form).appendChild(document.importNode(freshClear, true));
          if (history.replaceState) history.replaceState(null, "", url + location.hash);
          form.removeAttribute("aria-busy");
        })
        .catch(function (err) {
          if (err && err.name === "AbortError") return;
          // Network or server problem: fall back to a normal page load.
          location.href = url;
        });
    }

    var typed = debounce(load, 280);

    form.addEventListener("input", function (e) {
      var t = e.target;
      if (t.matches('input[type="search"], input[type="text"], input[type="number"]')) typed();
    });
    form.addEventListener("change", function (e) {
      if (e.target.matches("select, input[type=checkbox], input[type=radio]")) load();
    });
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      lastUrl = null; // Enter always refreshes
      load();
    });
  });

  /* ---------- 2. Director quick search ---------- */
  var qs = document.querySelector("form[data-quick-search]");
  if (!qs) return;
  var input = qs.querySelector('input[type="search"]');
  var box = qs.querySelector(".quick-results");
  var api = qs.getAttribute("data-quick-search");
  var ctrl = null, active = -1;

  /** Creates an element with an optional class and plain-text content. */
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  /** Shows or hides the results dropdown and keeps the ARIA state in sync. */
  function setOpen(open) {
    box.hidden = !open;
    // Lift the top bar above flash messages while the list is open.
    var bar = qs.closest(".console-top");
    if (bar) bar.classList.toggle("is-search-open", open);
    input.setAttribute("aria-expanded", open ? "true" : "false");
    if (!open) { active = -1; input.removeAttribute("aria-activedescendant"); }
  }

  /** All result links currently in the dropdown. */
  function options() { return box.querySelectorAll('[role="option"]'); }

  /** Highlights result i (wrapping around) for arrow-key navigation. */
  function highlight(i) {
    var opts = options();
    if (!opts.length) return;
    active = (i + opts.length) % opts.length;
    Array.prototype.forEach.call(opts, function (o, j) { o.classList.toggle("is-active", j === active); o.setAttribute("aria-selected", j === active ? "true" : "false"); });
    input.setAttribute("aria-activedescendant", opts[active].id);
    opts[active].scrollIntoView({ block: "nearest" });
  }

  /** Rebuilds the dropdown from the API response (text only, never HTML). */
  function render(data) {
    box.textContent = "";
    var n = 0;
    /** Adds a titled group of results (Bookings or Passengers). */
    function group(title, items, build) {
      if (!items.length) return;
      box.appendChild(el("p", "quick-results-label", title));
      items.forEach(function (it) {
        var a = el("a", "quick-result");
        a.href = it.url;
        a.id = "qr-" + (n++);
        a.setAttribute("role", "option");
        build(a, it);
        box.appendChild(a);
      });
    }
    group("Bookings", data.bookings, function (a, b) {
      var top = el("span", "quick-result-top");
      top.appendChild(el("strong", null, b.ref));
      top.appendChild(el("span", null, b.name));
      top.appendChild(el("span", "badge badge-" + b.tone, b.status));
      a.appendChild(top);
      a.appendChild(el("span", "quick-result-sub", b.detail));
    });
    group("Passengers", data.passengers, function (a, p) {
      var top = el("span", "quick-result-top");
      top.appendChild(el("strong", null, p.name));
      a.appendChild(top);
      a.appendChild(el("span", "quick-result-sub", p.detail));
    });
    if (!n) {
      box.appendChild(el("p", "quick-results-empty", "No bookings or passengers match “" + data.q + "”."));
    } else {
      var all = el("a", "quick-results-all", "See all results in the booking queue →");
      all.href = data.all_url;
      box.appendChild(all);
    }
    setOpen(true);
  }

  var search = debounce(function () {
    var term = input.value.trim();
    if (term.length < 2) { setOpen(false); return; }
    if (ctrl) ctrl.abort();
    ctrl = typeof AbortController === "function" ? new AbortController() : null;
    qs.classList.add("is-searching");
    fetch(api + "?q=" + encodeURIComponent(term), { credentials: "same-origin", headers: { Accept: "application/json" }, signal: ctrl ? ctrl.signal : undefined })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        qs.classList.remove("is-searching");
        if (data && data.ok && input.value.trim() === data.q) render(data);
      })
      .catch(function (err) {
        if (!err || err.name !== "AbortError") qs.classList.remove("is-searching");
      });
  }, 220);

  input.addEventListener("input", search);
  input.addEventListener("focus", function () { if (box.childNodes.length && input.value.trim().length >= 2) setOpen(true); });
  input.addEventListener("keydown", function (e) {
    if (box.hidden) return;
    if (e.key === "ArrowDown") { e.preventDefault(); highlight(active + 1); }
    else if (e.key === "ArrowUp") { e.preventDefault(); highlight(active - 1); }
    else if (e.key === "Escape") { setOpen(false); }
    else if (e.key === "Enter" && active >= 0) { e.preventDefault(); location.href = options()[active].href; }
  });
  document.addEventListener("click", function (e) { if (!qs.contains(e.target)) setOpen(false); });
})();

/**
 * Styled confirmation dialog that replaces the browser's plain confirm().
 *
 * From code:
 *   PHConfirm({ title: "Log Out?", message: "...", ok: "Log Out", tone: "warn" })
 *     .then(function (yes) { ... });
 *   Tones: "info" (default), "warn", "danger", "success", "director".
 *   Optional alt: { label, href, target } adds a third button that opens a link.
 *
 * From HTML (no page script needed):
 *   <form data-confirm="Delete this passenger?"
 *         data-confirm-title="Delete Passenger"
 *         data-confirm-ok="Delete"
 *         data-confirm-tone="danger"> ... </form>
 *
 * The form submits only after OK is pressed. Without JavaScript it submits
 * directly, and the server's rules still apply.
 */
(function () {
  "use strict";

  var ICONS = {
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 7.5h.01"/>',
    warn: '<path d="M12 3 2.5 20h19z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
    danger: '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/>',
    success: '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.7 2.7L16 10"/>',
    director: '<path d="M3 21h18"/><path d="M5 21V8l7-4 7 4v13"/><path d="M9 21v-6h6v6"/>',
    logout: '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/>',
    key: '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9"/><path d="m17 6 3 3"/>',
    save: '<path d="M5 3h11l3 3v15H5z"/><path d="M8 3v6h8V3"/><path d="M8 21v-7h8v7"/>',
    mail: '<path d="M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/><path d="m3 7 9 6 9-6"/>'
  };

  var dlg, els, resolver = null, lastFocus = null;

  /** Creates the dialog once and wires up its buttons, backdrop and keyboard. */
  function build() {
    dlg = document.createElement("div");
    dlg.className = "ph-confirm";
    dlg.hidden = true;
    dlg.innerHTML =
      '<div class="ph-confirm-backdrop" data-close></div>' +
      '<div class="ph-confirm-card" role="alertdialog" aria-modal="true" aria-labelledby="ph-confirm-title" aria-describedby="ph-confirm-msg">' +
        '<span class="ph-confirm-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"></svg></span>' +
        '<h2 class="ph-confirm-title" id="ph-confirm-title"></h2>' +
        '<p class="ph-confirm-msg" id="ph-confirm-msg"></p>' +
        '<div class="ph-confirm-actions">' +
          '<button type="button" class="ph-confirm-btn ph-confirm-cancel" data-close></button>' +
          '<a class="ph-confirm-btn ph-confirm-alt" hidden></a>' +
          '<button type="button" class="ph-confirm-btn ph-confirm-ok"></button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(dlg);
    els = {
      card: dlg.querySelector(".ph-confirm-card"),
      icon: dlg.querySelector(".ph-confirm-icon svg"),
      title: dlg.querySelector(".ph-confirm-title"),
      msg: dlg.querySelector(".ph-confirm-msg"),
      cancel: dlg.querySelector(".ph-confirm-cancel"),
      alt: dlg.querySelector(".ph-confirm-alt"),
      ok: dlg.querySelector(".ph-confirm-ok")
    };
    dlg.addEventListener("click", function (e) {
      if (e.target.closest("[data-close]")) close(false);
    });
    els.ok.addEventListener("click", function () { close(true); });
    els.alt.addEventListener("click", function () { close(false); });
    document.addEventListener("keydown", function (e) {
      if (dlg.hidden) return;
      if (e.key === "Escape") { e.preventDefault(); close(false); }
      if (e.key === "Tab") {
        // Keep keyboard focus inside the dialog.
        var items = Array.prototype.filter.call(els.card.querySelectorAll("button, a[href]"), function (n) { return !n.hidden; });
        var first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  }

  /** Closes the dialog, restores focus and resolves the pending promise. */
  function close(result) {
    if (!dlg || dlg.hidden) return;
    dlg.classList.remove("is-open");
    document.documentElement.classList.remove("ph-confirm-open");
    setTimeout(function () { dlg.hidden = true; }, 160);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
    var r = resolver;
    resolver = null;
    if (r) r(result);
  }

  /** Opens the dialog; resolves true for OK, false for Cancel/Esc/backdrop. */
  function PHConfirm(opts) {
    opts = opts || {};
    if (!dlg) build();
    if (resolver) resolver(false);
    var tone = opts.tone || "info";
    lastFocus = document.activeElement;

    els.card.className = "ph-confirm-card ph-confirm-" + tone;
    els.icon.innerHTML = ICONS[opts.icon] || ICONS[tone] || ICONS.info;
    els.title.textContent = opts.title || "Are you sure?";
    els.msg.textContent = opts.message || "";
    els.msg.hidden = !opts.message;
    els.ok.textContent = opts.ok || "Confirm";
    els.cancel.textContent = opts.cancel || "Cancel";
    els.cancel.hidden = opts.cancel === false;
    els.card.classList.toggle("has-alt", !!(opts.alt && opts.alt.href));
    if (opts.alt && opts.alt.href) {
      els.alt.hidden = false;
      els.alt.textContent = opts.alt.label;
      els.alt.href = opts.alt.href;
      if (opts.alt.target) { els.alt.target = opts.alt.target; els.alt.rel = "noopener"; }
      else { els.alt.removeAttribute("target"); els.alt.removeAttribute("rel"); }
    } else {
      els.alt.hidden = true;
      els.alt.removeAttribute("href");
    }

    dlg.hidden = false;
    document.documentElement.classList.add("ph-confirm-open");
    // Next frame, so the open animation runs.
    requestAnimationFrame(function () { dlg.classList.add("is-open"); });
    (tone === "danger" ? els.cancel : els.ok).focus();

    return new Promise(function (resolve) { resolver = resolve; });
  }

  window.PHConfirm = PHConfirm;

  /** Asks before following the Director's Book Now / Inquire links on the public site. */
  window.PHDirectorNotice = function (o) {
    var go = (window.PH_ROOT || "") + o.href;
    PHConfirm({ title: o.title, message: o.message, ok: o.ok, cancel: "Stay on This Page", tone: "director" })
      .then(function (yes) { if (yes) location.href = go; });
  };

  /* ---------- <form data-confirm="..."> ----------
     Runs in the bubbling phase, after any validation handler on the form
     itself, so the dialog only appears for a submit that would really go. */
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form.getAttribute || e.defaultPrevented) return;
    var msg = form.getAttribute("data-confirm");
    if (msg === null) return;
    if (form._phConfirmed) { form._phConfirmed = false; return; }
    e.preventDefault();
    var submitter = e.submitter || null;
    PHConfirm({
      title: form.getAttribute("data-confirm-title") || "Are you sure?",
      message: msg,
      ok: form.getAttribute("data-confirm-ok") || "Confirm",
      cancel: form.getAttribute("data-confirm-cancel") || "Cancel",
      tone: form.getAttribute("data-confirm-tone") || "info",
      icon: form.getAttribute("data-confirm-icon") || ""
    }).then(function (yes) {
      if (!yes) return;
      form._phConfirmed = true;
      if (submitter && submitter.name) {
        // Keep the value of the button that was pressed.
        var hidden = document.createElement("input");
        hidden.type = "hidden";
        hidden.name = submitter.name;
        hidden.value = submitter.value;
        form.appendChild(hidden);
      }
      if (submitter) submitter.disabled = true;
      HTMLFormElement.prototype.submit.call(form);
    });
  });
})();

/**
 * Log in and Sign up pop-ups.
 *
 * Both open in the shared pop-up (form-modal.js) from any element with
 * data-open-form="login" / "signup", or an address ending in #login / #signup.
 * They post to api/login.php and api/register.php, which check everything
 * again and start the session.
 *
 * After logging in, the Director goes to the Director Portal; a customer
 * stays on the page (the header now shows the profile button), and the
 * Booking form reopens if they were trying to book.
 */
(function () {
  "use strict";

  var F = window.PHForms;

  // Picture side of the pop-ups: the Traveler at the horizon for Log in, the open fields of Windrise for Sign up.
  function visual(title, text, image, modifier) {
    return '' +
      '<div class="auth-visual ' + (modifier || "") + '" aria-hidden="true">' +
        '<img src="' + F.root() + 'assets/img/' + image + '" alt="">' +
        '<div class="auth-visual-text">' +
          '<p class="auth-visual-title">' + title + '</p>' +
          '<p>' + text + '</p>' +
        '</div>' +
      '</div>';
  }

  /** Logo and name shown at the top of each form. */
  function brand() {
    return '<div class="auth-brand"><img src="' + F.root() + 'assets/img/logo-shadow-transparent.png" alt="">Primordial Haven</div>';
  }

  var EYE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash-gap" d="M4 3.5 20.5 20"/><path class="eye-slash" d="M3 3l18 18"/></svg>';

  /** HTML for a password field with a show/hide button and an error line. */
  function passwordField(id, name, label, autocomplete, hint) {
    return '' +
      '<div class="field">' +
        '<label class="field-label" for="' + id + '">' + label + '<span class="req" aria-hidden="true">*</span></label>' +
        '<div class="password-wrap">' +
          '<input class="pill-input" type="password" id="' + id + '" name="' + name + '" autocomplete="' + autocomplete + '" maxlength="72" required aria-describedby="' + (hint ? id + '-hint ' : '') + id + '-error">' +
          '<button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">' + EYE + '</button>' +
        '</div>' +
        (hint ? '<p class="field-hint" id="' + id + '-hint">' + hint + '</p>' : '') +
        '<p class="field-error" id="' + id + '-error" hidden></p>' +
      '</div>';
  }

  // Eye buttons show or hide the password.
  function setupPasswordToggles(container) {
    Array.prototype.forEach.call(container.querySelectorAll(".password-toggle"), function (btn) {
      btn.addEventListener("click", function () {
        var input = btn.parentNode.querySelector("input");
        var show = input.type === "password";
        input.type = show ? "text" : "password";
        btn.setAttribute("aria-pressed", show ? "true" : "false");
        btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
        input.focus();
      });
    });
  }

  // After logging in or signing up: go where the server says, or reload this page (reopening the Booking form if needed).
  function finish(body, next) {
    if (body.redirect) {
      location.href = F.root() + body.redirect;
      return;
    }
    var base = location.pathname + location.search;
    if (next && next.form === "booking") {
      location.replace(base + "#book" + (next.package ? "=" + next.package : ""));
      location.reload();
      return;
    }
    location.replace(base);
  }

  /* ---------- Log in ---------- */

  var LOGIN_TEMPLATE = '' +
    '<section class="form-card auth-card" aria-labelledby="login-title">' +
      '<button type="button" class="form-close" data-modal-close aria-label="Close log in">&times;</button>' +
      visual("The Seven Nations Await", "Your next journey across Teyvat is only a few steps away.", "lumine-horizon.jpg", "auth-visual-login") +
      '<div class="auth-panel">' +
        brand() +
        '<h2 id="login-title" tabindex="-1">Welcome, Traveler</h2>' +
        '<p class="auth-context" id="login-context" hidden></p>' +
        '<form id="login-form" class="form-body" novalidate>' +
          '<div class="field">' +
            '<label class="field-label" for="login-identifier">Email or Phone Number<span class="req" aria-hidden="true">*</span></label>' +
            '<input class="pill-input" type="text" id="login-identifier" name="identifier" placeholder="example@email.com" autocomplete="username" maxlength="120" required aria-describedby="login-identifier-hint login-identifier-error">' +
            '<p class="field-hint" id="login-identifier-hint">Director? Use your username.</p>' +
            '<p class="field-error" id="login-identifier-error" hidden></p>' +
          '</div>' +
          passwordField("login-password", "password", "Password", "current-password") +
          '<p class="field-error form-error" id="login-error" role="alert" hidden></p>' +
          '<div class="form-actions"><button type="submit" class="pill-btn pill-btn-gold auth-submit" id="login-submit">Log In</button></div>' +
        '</form>' +
        '<p class="auth-switch">New to Primordial Haven? <a href="#signup" data-open-form="signup">Create an account</a></p>' +
        '<p class="auth-terms">By signing in or registering, you agree to Primordial Haven’s Terms and Conditions and Privacy Statement.</p>' +
      '</div>' +
    '</section>';

  /** Builds the Log in form inside the pop-up. */
  function mountLogin(container, api) {
    container.innerHTML = LOGIN_TEMPLATE;
    var form = container.querySelector("#login-form");
    var fields = {
      identifier: container.querySelector("#login-identifier"),
      password: container.querySelector("#login-password")
    };
    var errorBox = container.querySelector("#login-error");
    var context = container.querySelector("#login-context");
    var submit = container.querySelector("#login-submit");
    var next = null; // e.g. { form: "booking", package: "liyue" } when a guest tried to book.
    setupPasswordToggles(container);

    /** Checks that both fields are filled in; returns { field: message }. */
    function validate() {
      var errors = {};
      if (!fields.identifier.value.trim()) errors.identifier = "Please enter your email, phone number, or username.";
      if (!fields.password.value) errors.password = "Please enter your password.";
      return errors;
    }

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      errorBox.hidden = true;
      var errors = validate();
      F.showErrors(fields, errors);
      var bad = F.firstInvalid(fields, errors);
      if (bad) {
        bad.focus();
        return;
      }
      submit.disabled = true;
      submit.textContent = "Logging in...";
      F.postJSON("api/login.php", {
        identifier: fields.identifier.value.trim(),
        password: fields.password.value
      }).then(function (res) {
        if (res.body.ok) {
          finish(res.body, next);
          return;
        }
        var badField = F.showServerErrors(fields, res.body.errors);
        errorBox.textContent = res.body.message || "Sorry, something went wrong. Please try again.";
        errorBox.hidden = false;
        fields.password.value = "";
        (badField || fields.password).focus();
        submit.disabled = false;
        submit.textContent = "Log In";
      }).catch(function () {
        errorBox.textContent = "We couldn’t reach the server. Check that Laragon is running, then try again.";
        errorBox.hidden = false;
        submit.disabled = false;
        submit.textContent = "Log In";
      });
    });

    return {
      open: function (options) {
        next = options && options.next ? options.next : null;
        context.hidden = !(options && options.message);
        context.textContent = (options && options.message) || "";
        errorBox.hidden = true;
        F.showErrors(fields, {});
        api.setLabel("login-title");
        setTimeout(function () { fields.identifier.focus(); }, 30);
      },
      askBeforeClose: function () { return false; }
    };
  }

  /* ---------- Sign up ---------- */

  var SIGNUP_TEMPLATE = '' +
    '<section class="form-card auth-card auth-card-signup" aria-labelledby="signup-title">' +
      '<button type="button" class="form-close" data-modal-close aria-label="Close sign up">&times;</button>' +
      visual("Your Journey Starts Here", "Book tours, keep every invoice in one place, and manage the travelers in your group.", "stops/windrise.jpg", "auth-visual-signup") +
      '<div class="auth-panel">' +
        brand() +
        '<h2 id="signup-title" tabindex="-1">Create Your Account</h2>' +
        '<form id="signup-form" class="form-body" novalidate>' +
          '<fieldset class="field-group">' +
            '<legend class="field-label">Name<span class="req" aria-hidden="true">*</span></legend>' +
            '<div class="field-row field-row-2">' +
              '<div class="field"><label class="sr-only" for="signup-first-name">First Name</label>' +
                '<input class="pill-input" type="text" id="signup-first-name" name="firstName" placeholder="First Name" autocomplete="given-name" maxlength="60" required aria-describedby="signup-first-name-error">' +
                '<p class="field-error" id="signup-first-name-error" hidden></p></div>' +
              '<div class="field"><label class="sr-only" for="signup-last-name">Last Name</label>' +
                '<input class="pill-input" type="text" id="signup-last-name" name="lastName" placeholder="Last Name" autocomplete="family-name" maxlength="60" required aria-describedby="signup-last-name-error">' +
                '<p class="field-error" id="signup-last-name-error" hidden></p></div>' +
            '</div>' +
          '</fieldset>' +
          '<div class="field">' +
            '<label class="field-label" for="signup-email">Email Address<span class="req" aria-hidden="true">*</span></label>' +
            '<input class="pill-input" type="email" id="signup-email" name="email" placeholder="example@email.com" autocomplete="email" maxlength="120" required aria-describedby="signup-email-error">' +
            '<p class="field-error" id="signup-email-error" hidden></p>' +
          '</div>' +
          '<div class="field">' +
            '<label class="field-label" for="signup-phone">Mobile Number<span class="req" aria-hidden="true">*</span></label>' +
            '<input class="pill-input" type="tel" id="signup-phone" name="phone" placeholder="(+63) 9XX-XXX-XXXX" autocomplete="tel" inputmode="tel" maxlength="20" required aria-describedby="signup-phone-error">' +
            '<p class="field-error" id="signup-phone-error" hidden></p>' +
          '</div>' +
          '<div class="field-row field-row-2">' +
            passwordField("signup-password", "password", "Password", "new-password", "At least 8 characters, with a letter and a number.") +
            passwordField("signup-confirm", "confirm", "Confirm Password", "new-password") +
          '</div>' +
          '<label class="check-row"><input type="checkbox" id="signup-terms" name="terms" aria-describedby="signup-terms-error"> I agree to the Terms and Conditions and Privacy Statement.</label>' +
          '<p class="field-error" id="signup-terms-error" hidden></p>' +
          '<p class="field-error form-error" id="signup-error" role="alert" hidden></p>' +
          '<div class="form-actions"><button type="submit" class="pill-btn pill-btn-gold auth-submit" id="signup-submit">Create Account</button></div>' +
        '</form>' +
        '<p class="auth-switch">Already have an account? <a href="#login" data-open-form="login">Log in here</a></p>' +
      '</div>' +
    '</section>';

  /** Builds the Sign up form inside the pop-up. */
  function mountSignup(container, api) {
    container.innerHTML = SIGNUP_TEMPLATE;
    var $ = function (id) { return container.querySelector("#signup-" + id); };
    var form = $("form");
    var fields = {
      firstName: $("first-name"),
      lastName: $("last-name"),
      email: $("email"),
      phone: $("phone"),
      password: $("password"),
      confirm: $("confirm"),
      terms: $("terms")
    };
    var errorBox = $("error");
    var submit = $("submit");
    var triedSubmit = false;
    F.setupPhoneField(fields.phone);
    setupPasswordToggles(container);

    /** Reads the form's current values (text trimmed). */
    function read() {
      return {
        firstName: fields.firstName.value.trim(),
        lastName: fields.lastName.value.trim(),
        email: fields.email.value.trim(),
        phone: fields.phone.value.trim(),
        password: fields.password.value,
        confirm: fields.confirm.value,
        terms: fields.terms.checked
      };
    }

    // Same rules as the server (api/register.php), so most mistakes are caught right away.
    function validate(d) {
      var errors = {};
      var NAME = /^[A-Za-zÀ-ɏ][A-Za-zÀ-ɏ .'\-]*$/;
      if (!d.firstName) errors.firstName = "Please enter your first name.";
      else if (!NAME.test(d.firstName)) errors.firstName = "Use letters, spaces, apostrophes, hyphens and periods only.";
      if (!d.lastName) errors.lastName = "Please enter your last name.";
      else if (!NAME.test(d.lastName)) errors.lastName = "Use letters, spaces, apostrophes, hyphens and periods only.";
      var emailMsg = F.emailError(d.email, true);
      if (emailMsg) errors.email = emailMsg;
      var phoneMsg = F.phoneError(d.phone, true);
      if (phoneMsg) errors.phone = phoneMsg;
      if (!d.password) errors.password = "Please enter a password.";
      else if (d.password.length < 8) errors.password = "Password must be at least 8 characters.";
      else if (!/[A-Za-z]/.test(d.password) || !/\d/.test(d.password)) errors.password = "Include at least one letter and one number.";
      if (!d.confirm) errors.confirm = "Please type your password again.";
      else if (d.confirm !== d.password) errors.confirm = "Passwords don’t match.";
      if (!d.terms) errors.terms = "Please agree to the Terms and Privacy Statement to continue.";
      return errors;
    }

    form.addEventListener("input", function () {
      if (triedSubmit) F.showErrors(fields, validate(read()));
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      triedSubmit = true;
      errorBox.hidden = true;
      var d = read();
      var errors = validate(d);
      F.showErrors(fields, errors);
      var bad = F.firstInvalid(fields, errors);
      if (bad) {
        bad.focus();
        return;
      }
      submit.disabled = true;
      submit.textContent = "Creating account...";
      d.phone = F.formatPhone(d.phone);
      F.postJSON("api/register.php", d).then(function (res) {
        if (res.body.ok) {
          finish(res.body, null);
          return;
        }
        var badField = F.showServerErrors(fields, res.body.errors);
        errorBox.textContent = res.body.message || "Please check the highlighted fields.";
        errorBox.hidden = false;
        if (badField) badField.focus();
        submit.disabled = false;
        submit.textContent = "Create Account";
      }).catch(function () {
        errorBox.textContent = "We couldn’t reach the server. Check that Laragon is running, then try again.";
        errorBox.hidden = false;
        submit.disabled = false;
        submit.textContent = "Create Account";
      });
    });

    return {
      open: function () {
        errorBox.hidden = true;
        api.setLabel("signup-title");
        setTimeout(function () { fields.firstName.focus(); }, 30);
      },
      // Ask before closing only when something was typed.
      askBeforeClose: function () {
        var d = read();
        return !!(d.firstName || d.lastName || d.email || d.password);
      },
      discard: function () {
        form.reset();
        triedSubmit = false;
        F.showErrors(fields, {});
      },
      save: function () { /* Passwords are never stored; the fields just stay filled in. */ }
    };
  }

  window.PHModal.register("login", { mount: mountLogin });
  window.PHModal.register("signup", { mount: mountSignup });
})();

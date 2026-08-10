(function () {
    'use strict';

    var googleBtn = document.querySelector('[data-google-login]');
    if (googleBtn) {
        googleBtn.addEventListener('click', function () {
            document.body.classList.add('login-oauth-loading');
            googleBtn.classList.add('is-loading');
            googleBtn.setAttribute('aria-busy', 'true');
            var spinner = googleBtn.querySelector('[data-google-spinner]');
            var label = googleBtn.querySelector('[data-google-label]');
            if (spinner) {
                spinner.hidden = false;
            }
            if (label) {
                label.textContent = 'Connecting to Google…';
            }
        });
    }

    var form = document.querySelector('[data-login-form]');
    if (form) {
        form.addEventListener('submit', function () {
            var submit = form.querySelector('.login-submit');
            if (submit) {
                submit.disabled = true;
                submit.classList.add('is-loading');
                var label = submit.querySelector('[data-login-submit-label]');
                if (label) {
                    label.textContent = 'Signing in…';
                }
            }
        });
    }

    var toggle = document.querySelector('[data-login-toggle-password]');
    var passwordInput = document.querySelector('[data-login-password]');
    var toggleIcon = document.querySelector('[data-login-toggle-icon]');
    if (toggle && passwordInput) {
        toggle.addEventListener('click', function () {
            var showing = passwordInput.getAttribute('type') === 'text';
            passwordInput.setAttribute('type', showing ? 'password' : 'text');
            toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
            toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            toggle.setAttribute('title', showing ? 'Show password' : 'Hide password');
            if (toggleIcon) {
                toggleIcon.classList.toggle('bi-eye', showing);
                toggleIcon.classList.toggle('bi-eye-slash', !showing);
            }
        });
    }
})();

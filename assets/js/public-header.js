(function () {
    'use strict';

    var header = document.querySelector('[data-public-header]');
    if (!header) {
        return;
    }

    var toggle = document.getElementById('publicMenuToggle');
    var menu = document.getElementById('publicMobileMenu');

    if (!toggle || !menu) {
        return;
    }

    function setOpen(isOpen) {
        header.classList.toggle('is-menu-open', isOpen);
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        toggle.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');

        if (isOpen) {
            menu.hidden = false;
            // Allow CSS transition on next frame
            requestAnimationFrame(function () {
                menu.classList.add('is-open');
            });
        } else {
            menu.classList.remove('is-open');
            window.setTimeout(function () {
                if (!header.classList.contains('is-menu-open')) {
                    menu.hidden = true;
                }
            }, 220);
        }
    }

    toggle.addEventListener('click', function () {
        var isOpen = toggle.getAttribute('aria-expanded') === 'true';
        setOpen(!isOpen);
    });

    // Close when a mobile nav link is used
    menu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            setOpen(false);
        });
    });

    // Close on larger screens if menu was left open
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 768 && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
        }
    });
})();

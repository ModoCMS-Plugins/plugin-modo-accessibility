(function () {
    'use strict';

    var root = document.documentElement;
    var key = 'modoA11y';
    var state = {};
    try {
        state = JSON.parse(localStorage.getItem(key) || '{}') || {};
    } catch (error) {
        state = {};
    }

    var toggles = ['contrast', 'grayscale', 'underline', 'readable', 'motion'];

    function save() {
        try {
            localStorage.setItem(key, JSON.stringify(state));
        } catch (error) {
            // Storage may be unavailable.
        }
    }

    function apply() {
        root.classList.remove('mac-font--2', 'mac-font--1', 'mac-font-0', 'mac-font-1', 'mac-font-2');
        var font = parseInt(state.font || '0', 10);
        if (font !== 0 && font >= -2 && font <= 2) {
            root.classList.add('mac-font-' + font);
        }
        toggles.forEach(function (toggle) {
            root.classList.toggle('mac-' + toggle, !!state[toggle]);
        });
        document.querySelectorAll('[data-mac-toggle]').forEach(function (button) {
            var on = !!state[button.getAttribute('data-mac-toggle')];
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    function widget() {
        return document.querySelector('[data-mac-widget]');
    }

    function panel() {
        return document.querySelector('[data-mac-panel]');
    }

    function trigger() {
        return document.querySelector('[data-mac-trigger]');
    }

    function openPanel(open) {
        var p = panel();
        var t = trigger();
        if (!p || !t) {
            return;
        }
        p.hidden = !open;
        t.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            var first = p.querySelector('button');
            if (first) {
                first.focus();
            }
        } else {
            t.focus();
        }
    }

    document.addEventListener('click', function (event) {
        var t = event.target.closest('[data-mac-trigger]');
        if (t) {
            event.preventDefault();
            var p = panel();
            openPanel(!p || p.hidden);
            return;
        }

        if (event.target.closest('[data-mac-close]')) {
            event.preventDefault();
            openPanel(false);
            return;
        }

        var font = event.target.closest('[data-mac-font]');
        if (font) {
            event.preventDefault();
            var direction = font.getAttribute('data-mac-font');
            var value = parseInt(state.font || '0', 10);
            if (direction === 'inc') {
                value = Math.min(2, value + 1);
            } else if (direction === 'dec') {
                value = Math.max(-2, value - 1);
            } else {
                value = 0;
            }
            state.font = value;
            save();
            apply();
            return;
        }

        var toggle = event.target.closest('[data-mac-toggle]');
        if (toggle) {
            event.preventDefault();
            var name = toggle.getAttribute('data-mac-toggle');
            if (name) {
                state[name] = !state[name];
                save();
                apply();
            }
            return;
        }

        var reset = event.target.closest('[data-mac-reset]');
        if (reset) {
            event.preventDefault();
            state = {};
            save();
            apply();
            return;
        }

        var w = widget();
        if (w && !w.contains(event.target)) {
            var p = panel();
            if (p && !p.hidden) {
                openPanel(false);
            }
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            var p = panel();
            if (p && !p.hidden) {
                openPanel(false);
            }
        }
    });

    apply();
})();

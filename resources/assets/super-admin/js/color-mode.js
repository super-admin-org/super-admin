/* The colours of the panel: bright, dark, or those of the system. Loaded in <head> without defer, so that a page never
   flashes in the wrong colours: <script src=".../color-mode.js" data-color-mode="light|dark|system"></script>.
   The attribute is the panel's default. What the visitor picks in the top bar is kept in this browser and wins. */
(function () {
    'use strict';
    var KEY = 'sa-color-mode';
    var MODES = ['light', 'dark', 'system'];
    var root = document.documentElement;
    var script = document.currentScript;
    var fallback = known(script && script.getAttribute('data-color-mode')) || 'light';
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    var picked = stored();

    function known(mode) {
        mode = mode === 'auto' ? 'system' : mode;
        return MODES.indexOf(mode) < 0 ? null : mode;
    }

    function stored() {
        try { return known(window.localStorage.getItem(KEY)); } catch (e) { return null; }
    }

    function apply() {
        var mode = picked || fallback;
        var theme = mode === 'system' ? (media && media.matches ? 'dark' : 'light') : mode;
        if (root.getAttribute('data-bs-theme') !== theme) { root.setAttribute('data-bs-theme', theme); }
        if (root.getAttribute('data-color-mode') !== mode) { root.setAttribute('data-color-mode', mode); }
    }

    // The three buttons and the icon of the menu that holds them.
    function mark() {
        var mode = picked || fallback;
        each('[data-color-mode-set]', function (button) {
            var on = button.getAttribute('data-color-mode-set') === mode;
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            button.classList.toggle('active', on);
        });
        each('[data-color-mode-icon]', function (icon) { icon.hidden = icon.getAttribute('data-color-mode-icon') !== mode; });
    }

    function each(selector, run) {
        Array.prototype.forEach.call(document.querySelectorAll(selector), run);
    }

    function refresh() { apply(); mark(); }

    apply();

    document.addEventListener('click', function (event) {
        var button = event.target.closest && event.target.closest('[data-color-mode-set]');
        if (!button) { return; }
        picked = known(button.getAttribute('data-color-mode-set'));
        try { window.localStorage.setItem(KEY, picked); } catch (e) { /* The choice lasts until the page closes. */ }
        refresh();
    });
    window.addEventListener('storage', function (event) {
        if (event.key === KEY || event.key === null) { picked = stored(); refresh(); }
    });
    if (media) {
        if (media.addEventListener) { media.addEventListener('change', apply); } else if (media.addListener) { media.addListener(apply); }
    }
    // Navigation without a full page load can reset the attributes of <html> and replace the buttons.
    if (window.MutationObserver) {
        new MutationObserver(apply).observe(root, { attributes: true, attributeFilter: ['data-bs-theme'] });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', mark); } else { mark(); }
    window.addEventListener('pageshow', mark);
})();

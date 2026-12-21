/*
 * The user manual under each admin page. It stays closed on a page where the
 * admin closed it, leaves out the steps whose part is not on the page, scrolls
 * to a step's part when the step is clicked, and can put each step's number
 * on its part of the page. Runs again after every page the panel loads.
 */
(function () {
    'use strict';

    var marks = [];
    var frame = 0;

    function shown(element) {
        return element.getClientRects().length > 0;
    }

    function visiblePart(element) {
        while (element && element !== document.body && !shown(element)) {
            element = element.parentElement;
        }

        return element && element !== document.body ? element : null;
    }

    function place() {
        marks.forEach(function (mark) {
            var rect = mark.target.getBoundingClientRect();
            mark.badge.hidden = !shown(mark.target);
            mark.badge.style.top = Math.max(rect.top - 10, 0) + 'px';
            mark.badge.style.left = Math.max(rect.left - 10, 0) + 'px';
        });
    }

    function later() {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(place);
    }

    function unmark() {
        marks.forEach(function (mark) {
            mark.badge.remove();
            mark.target.classList.remove('sa-manual-target');
        });
        marks = [];
        window.removeEventListener('scroll', later, true);
        window.removeEventListener('resize', later);
    }

    function start() {
        unmark();

        var box = document.querySelector('[data-manual-box]');

        document.querySelectorAll('[data-manual-open]').forEach(function (button) {
            button.hidden = !box;
        });

        if (!box || box.dataset.manualReady) {
            return;
        }

        box.dataset.manualReady = '1';

        var key = 'super-admin-manual-closed:' + box.dataset.manualPage;

        try {
            if (localStorage.getItem(key)) {
                box.open = false;
            }
        } catch (e) {}

        box.addEventListener('toggle', function () {
            try {
                if (box.open) {
                    localStorage.removeItem(key);
                } else {
                    localStorage.setItem(key, '1');
                }
            } catch (e) {}
        });

        var steps = [];

        box.querySelectorAll('[data-manual-step]').forEach(function (item) {
            var target = null;

            try {
                target = document.querySelector(item.dataset.manualStep);
            } catch (e) {}

            if (!target || box.contains(target)) {
                item.hidden = true;

                return;
            }

            steps.push({ item: item, target: target });
        });

        var items = Array.prototype.filter.call(box.querySelectorAll('.sa-manual-steps > li'), function (item) {
            return !item.hidden;
        });

        steps.forEach(function (step) {
            step.item.addEventListener('click', function () {
                var part = visiblePart(step.target);

                if (!part) {
                    return;
                }

                part.scrollIntoView({ behavior: 'smooth', block: 'center' });
                part.classList.remove('sa-manual-flash');
                void part.offsetWidth;
                part.classList.add('sa-manual-flash');
            });
        });

        var button = box.querySelector('[data-manual-mark]');

        if (!button || steps.length === 0) {
            return;
        }

        button.hidden = false;
        button.addEventListener('click', function () {
            var on = button.getAttribute('aria-pressed') !== 'true';
            button.setAttribute('aria-pressed', String(on));
            unmark();

            if (!on) {
                return;
            }

            steps.forEach(function (step) {
                var part = visiblePart(step.target);

                if (!part) {
                    return;
                }

                var badge = document.createElement('span');
                badge.className = 'sa-manual-badge';
                badge.setAttribute('aria-hidden', 'true');
                badge.textContent = items.indexOf(step.item) + 1;
                document.body.appendChild(badge);
                part.classList.add('sa-manual-target');
                marks.push({ badge: badge, target: part });
            });

            place();
            window.addEventListener('scroll', later, true);
            window.addEventListener('resize', later);

            if (marks.length) {
                marks[0].target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest ? event.target.closest('[data-manual-open]') : null;
        var box = document.querySelector('[data-manual-box]');

        if (!opener || !box) {
            return;
        }

        event.preventDefault();
        box.open = true;
        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    document.addEventListener('pjax:complete', start);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();

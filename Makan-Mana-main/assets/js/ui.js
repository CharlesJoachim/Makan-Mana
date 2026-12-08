/*
 * assets/js/ui.js - global polish loaded on every page (after app.js).
 * Styles live in assets/css/ui.css. No module needs to change anything.
 *
 * 1. Toasts
 *      mmToast('Saved!');                       // info (peach)
 *      mmToast('Food spot added', 'success');   // green
 *      mmToast('Could not save', 'error');      // red
 *      mmToast('Hi', { type: 'info', duration: 5000 });
 *    Toasts stack at the bottom (above the nav) and fade out by themselves.
 *
 * 2. Submit loading state (stops double-submits)
 *    Every <form method="post"> - and any form with data-loading - gets:
 *      - the submit button disabled with a small spinner while the page loads,
 *      - a second submit (double tap, Enter twice) is ignored.
 *    The button comes back when the user returns with the Back button.
 *    Opt out:     <form method="post" data-loading="off">
 *    Busy text:   <button type="submit" data-loading-text="Saving...">Save</button>
 *    Forms whose submit is cancelled (confirm() "Cancel", lobby.js AJAX)
 *    are left alone, because we check event.defaultPrevented.
 */
(function () {
    'use strict';

    /* ---------------- 1. Toasts ---------------- */
    var toastBox = null;

    function mmToast(message, options) {
        if (typeof options === 'string') {
            options = { type: options };
        }
        options = options || {};
        var type = options.type || 'info';
        var duration = options.duration || 3000;

        if (!toastBox) {
            toastBox = document.createElement('div');
            toastBox.className = 'mm-toasts';
            toastBox.setAttribute('aria-live', 'polite');
            toastBox.setAttribute('role', 'status');
            document.body.appendChild(toastBox);
        }

        var toast = document.createElement('div');
        toast.className = 'mm-toast mm-toast--' + type;
        toast.textContent = message; // textContent: never runs HTML
        toast.addEventListener('click', function () { hide(toast); });
        toastBox.appendChild(toast);

        // Next frame -> CSS transition slides it in.
        requestAnimationFrame(function () { toast.classList.add('is-visible'); });
        setTimeout(function () { hide(toast); }, duration);
        return toast;
    }

    function hide(toast) {
        if (!toast.parentNode) {
            return;
        }
        toast.classList.remove('is-visible');
        setTimeout(function () {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 250);
    }

    window.mmToast = mmToast;

    /* ---------------- 2. Submit loading state ---------------- */
    function wantsLoading(form) {
        var flag = form.getAttribute('data-loading');
        if (flag === 'off' || flag === 'false') {
            return false;
        }
        if (flag !== null) {
            return true;
        }
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') {
            return false;
        }
        // Opening in a new tab/window: this page does not navigate away.
        var target = form.getAttribute('target');
        return !target || target === '_self';
    }

    function startLoading(form, submitter) {
        form.setAttribute('data-submitting', '1');
        form.setAttribute('aria-busy', 'true');

        var buttons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
        // Disable on the next tick: a button disabled *during* the submit
        // event would be left out of the posted data (name="..." value="...").
        setTimeout(function () {
            Array.prototype.forEach.call(buttons, function (btn) {
                if (btn.hasAttribute('data-mm-loading')) {
                    return;
                }
                btn.setAttribute('data-mm-loading', btn.disabled ? 'was-disabled' : '1');
                btn.disabled = true;
            });
            if (submitter && submitter.tagName === 'BUTTON') {
                submitter.setAttribute('data-mm-html', submitter.innerHTML);
                var busyText = submitter.getAttribute('data-loading-text');
                if (busyText) {
                    submitter.textContent = busyText;
                }
                var spinner = document.createElement('span');
                spinner.className = 'mm-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                submitter.insertBefore(spinner, submitter.firstChild);
                submitter.classList.add('is-loading');
            }
        }, 0);
    }

    function stopLoading(form) {
        form.removeAttribute('data-submitting');
        form.removeAttribute('aria-busy');
        Array.prototype.forEach.call(form.querySelectorAll('[data-mm-loading]'), function (btn) {
            btn.disabled = btn.getAttribute('data-mm-loading') === 'was-disabled';
            btn.removeAttribute('data-mm-loading');
            if (btn.hasAttribute('data-mm-html')) {
                btn.innerHTML = btn.getAttribute('data-mm-html');
                btn.removeAttribute('data-mm-html');
            }
            btn.classList.remove('is-loading');
        });
    }

    // Capture phase: runs first, so a second submit is stopped before any
    // other script sees it.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form.getAttribute('data-submitting') === '1' && wantsLoading(form)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    // Bubble phase: runs last, after confirm() / page scripts had their say.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (event.defaultPrevented || !wantsLoading(form)) {
            return;
        }
        startLoading(form, event.submitter || form.querySelector('[type="submit"], button:not([type])'));
    });

    // Back button (page restored from the back/forward cache): un-freeze.
    window.addEventListener('pageshow', function () {
        Array.prototype.forEach.call(document.querySelectorAll('form[data-submitting]'), stopLoading);
    });
})();

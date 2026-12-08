/*
 * assets/js/pwa.js - "install as an app" support (loaded by includes/header.php)
 * ------------------------------------------------------------------------------
 *  1. Registers the service worker (sw.js at the app root, see that file).
 *  2. Shows a small dismissible "Install app" banner:
 *       - Chrome / Edge / Android: uses the beforeinstallprompt event.
 *       - iPhone / iPad Safari: shows the "Share -> Add to Home Screen" hint
 *         (iOS has no install prompt API).
 *     Hidden when already running as an installed app, and for 14 days after
 *     the user taps "Not now".
 * The <script> tag passes the URLs in data-sw / data-scope so this also works
 * when the app is in a sub-folder (XAMPP).
 */
(function () {
    'use strict';

    var script = document.currentScript;
    var swUrl = (script && script.dataset.sw) || 'sw.js';
    var scope = (script && script.dataset.scope) || './';
    var DISMISS_KEY = 'mm-install-dismissed';
    var DISMISS_DAYS = 14;

    // ---------- 1. Service worker ----------
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(swUrl, { scope: scope }).catch(function (err) {
                console.warn('Service worker not registered:', err);
            });
        });
    }

    // ---------- 2. Install banner ----------
    var isStandalone = window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true;
    if (isStandalone) return;

    function recentlyDismissed() {
        try {
            var at = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
            return at && (Date.now() - at) < DISMISS_DAYS * 864e5;
        } catch (e) { return false; }
    }
    if (recentlyDismissed()) return;

    var ua = navigator.userAgent;
    var isIos = /iphone|ipad|ipod/i.test(ua) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1); // iPadOS
    var isIosSafari = isIos && /safari/i.test(ua) && !/crios|fxios|edgios/i.test(ua);

    var deferredPrompt = null;
    var banner = null;

    function addStyles() {
        if (document.getElementById('pwa-banner-styles')) return;
        var css =
            '.pwa-banner{position:fixed;left:0;right:0;z-index:50;max-width:448px;margin:0 auto;' +
            'bottom:calc(16px + env(safe-area-inset-bottom));display:flex;align-items:center;gap:12px;' +
            'padding:12px 12px 12px 14px;background:var(--color-peach,#fdeee3);color:var(--color-text,#1f1f1f);' +
            'border-radius:20px;box-shadow:0 6px 24px rgba(0,0,0,.14);font-size:.95rem;width:calc(100% - 32px)}' +
            '.pwa-banner--above-nav{bottom:calc(96px + env(safe-area-inset-bottom))}' +
            '.pwa-banner__icon{width:44px;height:44px;border-radius:12px;flex:none}' +
            '.pwa-banner__text{flex:1;line-height:1.3}' +
            '.pwa-banner__text strong{display:block}' +
            '.pwa-banner__text span{color:var(--color-muted,#6f6f6f);font-size:.85rem}' +
            '.pwa-banner .btn{min-height:40px;padding:0 16px;font-size:.95rem;flex:none}' +
            '.pwa-banner__close{background:none;border:0;font:inherit;font-size:1.4rem;line-height:1;' +
            'color:var(--color-muted,#6f6f6f);cursor:pointer;padding:4px 6px;flex:none}';
        var style = document.createElement('style');
        style.id = 'pwa-banner-styles';
        style.textContent = css;
        document.head.appendChild(style);
    }

    function iconUrl() {
        return swUrl.replace(/sw\.js$/, 'assets/icons/icon-192.png');
    }

    function hideBanner() {
        if (banner) { banner.remove(); banner = null; }
    }

    function dismiss() {
        try { localStorage.setItem(DISMISS_KEY, String(Date.now())); } catch (e) { /* private mode */ }
        hideBanner();
    }

    function showBanner(mode) {
        if (banner || !document.body) return;
        addStyles();
        banner = document.createElement('div');
        banner.className = 'pwa-banner';
        banner.setAttribute('role', 'region');
        banner.setAttribute('aria-label', 'Install Makan Mana');
        if (document.querySelector('.bottom-nav')) banner.classList.add('pwa-banner--above-nav');

        var img = document.createElement('img');
        img.className = 'pwa-banner__icon';
        img.src = iconUrl();
        img.alt = '';

        var text = document.createElement('div');
        text.className = 'pwa-banner__text';
        var title = document.createElement('strong');
        title.textContent = 'Install Makan Mana';
        var hint = document.createElement('span');
        hint.textContent = mode === 'ios'
            ? 'Tap Share → Add to Home Screen'
            : 'Open it like an app from your home screen';
        text.appendChild(title);
        text.appendChild(hint);

        banner.appendChild(img);
        banner.appendChild(text);

        if (mode === 'prompt') {
            var install = document.createElement('button');
            install.type = 'button';
            install.className = 'btn btn--accent';
            install.textContent = 'Install';
            install.addEventListener('click', function () {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function (choice) {
                    if (choice.outcome !== 'accepted') dismiss(); else hideBanner();
                    deferredPrompt = null;
                });
            });
            banner.appendChild(install);
        }

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'pwa-banner__close';
        close.setAttribute('aria-label', 'Not now');
        close.innerHTML = '&times;';
        close.addEventListener('click', dismiss);
        banner.appendChild(close);

        document.body.appendChild(banner);
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();          // use our own banner instead of the mini-infobar
        deferredPrompt = event;
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () { showBanner('prompt'); });
        } else {
            showBanner('prompt');
        }
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        hideBanner();
    });

    if (isIosSafari) {
        document.addEventListener('DOMContentLoaded', function () { showBanner('ios'); });
    }

    // Demo / testing helper: add ?pwa-banner=1 to any URL to preview the banner.
    if (/[?&]pwa-banner=1\b/.test(location.search)) {
        document.addEventListener('DOMContentLoaded', function () { showBanner(isIos ? 'ios' : 'prompt'); });
    }
})();

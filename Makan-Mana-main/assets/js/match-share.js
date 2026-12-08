/*
 * assets/js/match-share.js  (Module C - session/match.php)
 * -------------------------------------------------------
 * 1. "Share to group": uses the phone's share sheet (navigator.share) when the
 *    browser has one. Otherwise the button is left as its normal wa.me link,
 *    so it still opens WhatsApp with the message ready to send.
 * 2. Confetti: one short burst on a real match. Skipped completely when the
 *    user's device asks for less motion (prefers-reduced-motion: reduce).
 */
(function () {
    'use strict';

    // ---------- 1. Share to group ----------
    var shareBtn = document.getElementById('share-group');
    var status = document.getElementById('share-status');

    if (shareBtn && typeof navigator.share === 'function') {
        shareBtn.addEventListener('click', function (event) {
            var data = {
                title: shareBtn.getAttribute('data-share-title') || document.title,
                text: shareBtn.getAttribute('data-share-text') || ''
            };
            if (typeof navigator.canShare === 'function' && !navigator.canShare(data)) {
                return; // cannot share this -> follow the wa.me link instead
            }
            event.preventDefault();
            navigator.share(data).then(function () {
                if (status) { status.textContent = 'Shared! See you there.'; }
            }).catch(function (err) {
                if (err && err.name === 'AbortError') { return; } // user closed the share sheet
                window.open(shareBtn.href, '_blank', 'noopener'); // share failed -> WhatsApp
            });
        });
    }

    // ---------- 2. Confetti ----------
    // Each piece gets a random spot, size and delay so it looks like a burst.
    // Phones/laptops set to "reduce motion" (or "remove animations") get a
    // gentle version: the pieces fade in and out where they are, no falling.
    var confetti = document.getElementById('match-confetti');
    if (!confetti) { return; }

    var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    var gentle = !!(motionQuery && motionQuery.matches);

    var pieces = confetti.querySelectorAll('span');
    for (var i = 0; i < pieces.length; i++) {
        var piece = pieces[i];
        piece.style.left = (3 + Math.random() * 90) + '%';
        piece.style.fontSize = (1.6 + Math.random() * 1.4) + 'rem';
        piece.style.animationDelay = (Math.random() * 1.2).toFixed(2) + 's';
        piece.style.animationDuration = (2.4 + Math.random() * 1.4).toFixed(2) + 's';
        if (gentle) {
            piece.style.top = (5 + Math.random() * 60) + '%';
        }
    }
    if (gentle) {
        confetti.classList.add('is-gentle');
    }
    confetti.classList.add('is-playing');

    window.setTimeout(function () {
        if (confetti.parentNode) { confetti.parentNode.removeChild(confetti); }
    }, 5000);
}());

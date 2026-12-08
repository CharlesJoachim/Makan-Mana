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

    // ---------- 2. Confetti (respects prefers-reduced-motion) ----------
    var confetti = document.getElementById('match-confetti');
    if (!confetti) { return; }

    var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    if (motionQuery && motionQuery.matches) {
        confetti.parentNode.removeChild(confetti);
        return;
    }

    confetti.classList.add('is-playing');
    var removeConfetti = function () {
        if (confetti.parentNode) { confetti.parentNode.removeChild(confetti); }
    };
    // Stop at once if the user turns on "reduce motion" while it is playing.
    if (motionQuery) {
        if (motionQuery.addEventListener) {
            motionQuery.addEventListener('change', removeConfetti);
        } else if (motionQuery.addListener) {
            motionQuery.addListener(removeConfetti);
        }
    }
    window.setTimeout(removeConfetti, 4500);
}());

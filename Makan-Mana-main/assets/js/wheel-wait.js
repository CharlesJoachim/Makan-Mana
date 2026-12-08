/*
 * assets/js/wheel-wait.js - "Waiting for the leader to spin" (Module B, Charles).
 * ----------------------------------------------------------------------------
 * Used on wheel/index.php and session/match.php (tie). The page prints
 *     <section id="wait-for-leader" data-status-url="..." data-result-url="...">
 * Every second we ask session/api/match_status.php for the session status.
 * As soon as the leader's spin is saved (status 'matched') every phone on the
 * wheel page plays the same spin (wheel.js), then everyone opens the result.
 */
(function () {
    var box = document.getElementById('wait-for-leader');
    if (!box || !window.fetch) {
        return;
    }
    var statusUrl = box.getAttribute('data-status-url');
    var resultUrl = box.getAttribute('data-result-url');

    var timer = setInterval(function () {
        if (document.hidden) {
            return;
        }
        fetch(statusUrl, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok && data.status === 'matched') {
                    clearInterval(timer);
                    // On the wheel page: show the leader's spin landing on the
                    // same spot (wheel.js). Anywhere else: open the result.
                    if (window.mmWheelWatch && data.matched_spot) {
                        window.mmWheelWatch(data.matched_spot.spot_id, resultUrl);
                    } else {
                        window.location.href = resultUrl;
                    }
                }
            })
            .catch(function () { /* try again in 1 s */ });
    }, 1000);
})();

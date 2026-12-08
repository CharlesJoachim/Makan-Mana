/*
 * assets/js/live-sessions.js - live "session started" banner (Module C, Siaw).
 * --------------------------------------------------------------------------
 * Used on home.php, session/index.php and group/view.php. The page prints:
 *     <div id="live-sessions" data-url=".../session/api/live.php"></div>
 * Every 3 seconds we ask the server which sessions are waiting or swiping in
 * my groups (same idea as lobby.js, plain AJAX polling, no websockets).
 *   - a NEW session appears   -> show a big "Join now" banner at the top
 *   - an existing one changes -> reload the page so the lists are up to date
 *   - group page: someone joins or leaves the group -> reload (member list)
 * Polling pauses while the tab is hidden, to save battery and data.
 */
(function () {
    var box = document.getElementById('live-sessions');
    if (!box || !window.fetch) {
        return;
    }
    var url = box.getAttribute('data-url');
    var known = null;   // { session_id: status } from the first answer
    var members = null; // group member count (group page only)
    var timer = null;

    function banner(s) {
        if (document.getElementById('live-session-' + s.session_id)) {
            return;
        }
        var card = document.createElement('a');
        card.className = 'live-banner';
        card.id = 'live-session-' + s.session_id;
        card.href = s.url;

        var text = document.createElement('span');
        text.className = 'live-banner__text';
        var strong = document.createElement('strong');
        strong.textContent = s.started_by + ' started "' + s.title + '"';
        var small = document.createElement('span');
        small.textContent = s.group_name + (s.status === 'swiping' ? ' · already swiping' : ' · waiting in the lobby');
        text.appendChild(strong);
        text.appendChild(small);

        var go = document.createElement('span');
        go.className = 'live-banner__go';
        go.textContent = 'Join now';

        card.appendChild(document.createTextNode('🔥 '));
        card.appendChild(text);
        card.appendChild(go);
        box.appendChild(card);
        if (navigator.vibrate) {
            navigator.vibrate(120);
        }
    }

    function check() {
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    return;
                }
                var now = {};
                data.sessions.forEach(function (s) { now[s.session_id] = s.status; });
                if (known === null) {          // first answer = what the page already shows
                    known = now;
                    members = data.member_count;
                    return;
                }
                if (data.member_count !== null && data.member_count !== members) {
                    window.location.reload();  // someone joined / left the group
                    return;
                }
                var changed = false;
                data.sessions.forEach(function (s) {
                    if (!(s.session_id in known)) {
                        banner(s);             // brand new session
                    } else if (known[s.session_id] !== s.status) {
                        changed = true;        // lobby -> swiping
                    }
                });
                Object.keys(known).forEach(function (id) {
                    if (!(id in now)) {
                        changed = true;        // finished or cancelled
                    }
                });
                known = now;
                if (changed) {
                    window.location.reload();
                }
            })
            .catch(function () { /* try again next time */ });
    }

    function start() {
        if (!timer) {
            check();
            timer = setInterval(check, 3000);
        }
    }
    function stop() {
        clearInterval(timer);
        timer = null;
    }
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stop();
        } else {
            start();   // back on the tab: check straight away
        }
    });
    start();
})();

/*
 * assets/js/lobby.js - live group lobby (session/lobby.php), Module C1 (Siaw).
 * ---------------------------------------------------------------------------
 * 1. Every 2 seconds: GET session/api/lobby_status.php?id=  (JSON)
 *    and redraw "X of N ready", every member's pill and the Continue button.
 * 2. "I'm ready" / "Not ready": POST to session/api/ready.php (AJAX).
 * 3. Ticking a dietary chip: POST the chips to session/lobby.php (AJAX), which
 *    saves them in user_dietary.
 * The page also works without JavaScript (plain form posts), this file just
 * makes it live.
 */
(function () {
    var form = document.getElementById('lobby-form');
    if (!form) {
        return;
    }

    var POLL_MS = 2000; // 2 seconds
    var statusUrl = form.getAttribute('data-status-url');
    var readyUrl = form.getAttribute('data-ready-url');
    var startStatus = form.getAttribute('data-status');
    var sessionId = form.getAttribute('data-session-id');
    var csrfToken = form.querySelector('input[name="csrf_token"]').value;

    var readyButton = document.getElementById('ready-button');
    var continueButton = document.getElementById('continue-button');
    var readyCount = document.getElementById('ready-count');
    var memberList = document.getElementById('member-list');
    var hint = document.getElementById('lobby-hint');
    var note = document.getElementById('dietary-note');
    var timer = null;

    /* Send a POST with fields {name: value} and get the JSON answer back. */
    function postJson(url, fields) {
        var body = new FormData();
        body.append('csrf_token', csrfToken);
        body.append('ajax', '1');
        Object.keys(fields).forEach(function (name) {
            var value = fields[name];
            if (Array.isArray(value)) {
                value.forEach(function (v) { body.append(name, v); });
            } else {
                body.append(name, value);
            }
        });
        return fetch(url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (response) { return response.json(); });
    }

    /* Build one <li class="member-row"> (same HTML as lobby.php). */
    function memberRow(member) {
        var li = document.createElement('li');
        li.className = 'member-row';

        var avatar;
        if (member.avatar_url) {
            avatar = document.createElement('img');
            avatar.className = 'avatar';
            avatar.src = member.avatar_url;
            avatar.alt = '';
        } else {
            avatar = document.createElement('span');
            avatar.className = 'avatar avatar--initials';
            avatar.setAttribute('aria-hidden', 'true');
            avatar.textContent = member.initials;
        }

        var text = document.createElement('span');
        text.className = 'member-row__text';
        var name = document.createElement('strong');
        name.textContent = member.name;
        var needs = document.createElement('span');
        needs.className = 'muted';
        if (member.is_me) {
            needs.textContent = member.needs ? 'You · ' + member.needs : 'You';
        } else {
            needs.textContent = member.needs || 'No dietary needs';
        }
        text.appendChild(name);
        text.appendChild(needs);

        var pill = document.createElement('span');
        pill.className = 'pill ' + (member.ready ? 'pill--ready' : 'pill--choosing');
        pill.textContent = member.ready ? 'Ready' : 'Choosing…';

        li.appendChild(avatar);
        li.appendChild(text);
        li.appendChild(pill);
        return li;
    }

    /* Show the latest data from lobby_status.php on the page. */
    function render(data) {
        // Cancelled / no match / matched: reload so PHP shows the right message.
        if (data.status !== startStatus && data.status !== 'swiping') {
            window.location.reload();
            return;
        }

        readyCount.textContent = data.ready_count + ' of ' + data.total + ' ready';

        memberList.innerHTML = '';
        data.members.forEach(function (member) {
            memberList.appendChild(memberRow(member));
        });

        // My button: "I'm ready" <-> "Not ready". Locked once swiping starts.
        readyButton.textContent = data.me_ready ? 'Not ready' : "I'm ready";
        readyButton.value = data.me_ready ? '0' : '1';
        readyButton.disabled = data.status !== 'lobby';

        // Filters can only be edited in the lobby: hide "Edit filters" after that.
        var editLink = document.getElementById('edit-filters-link');
        if (editLink && data.status !== 'lobby') {
            editLink.remove();
        }

        // Continue: a link only works when it has an href.
        if (data.continue_url) {
            continueButton.href = data.continue_url;
            continueButton.classList.remove('is-disabled');
            continueButton.removeAttribute('aria-disabled');
            hint.textContent = 'Everyone is ready – let\'s swipe!';
        } else {
            continueButton.removeAttribute('href');
            continueButton.classList.add('is-disabled');
            continueButton.setAttribute('aria-disabled', 'true');
            hint.textContent = data.all_ready ? 'Everyone is ready!' : 'Continue unlocks when everyone is ready.';
        }
    }

    /* Ask the server for the latest lobby state. */
    function poll() {
        if (document.hidden) {
            return; // tab in the background: skip this round
        }
        fetch(statusUrl, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.ok) {
                    render(data);
                }
            })
            .catch(function () { /* network hiccup: try again in 2 s */ });
    }

    // ---- "I'm ready" button ----
    readyButton.addEventListener('click', function (event) {
        event.preventDefault(); // do not submit the form, use AJAX instead
        readyButton.disabled = true;
        postJson(readyUrl, { id: sessionId, ready: readyButton.value })
            .then(function (data) {
                if (!data.ok) {
                    alert(data.message);
                }
            })
            .catch(function () { alert('Could not reach the server. Please try again.'); })
            .then(function () {
                readyButton.disabled = false;
                poll(); // show the change straight away
            });
    });

    // ---- Dietary chips: save every change ----
    form.addEventListener('change', function (event) {
        if (event.target.name !== 'dietary[]') {
            return;
        }
        var chosen = [];
        form.querySelectorAll('input[name="dietary[]"]:checked').forEach(function (box) {
            chosen.push(box.value);
        });
        note.textContent = 'Saving…';
        postJson(form.action, { 'dietary[]': chosen })
            .then(function (data) {
                note.textContent = data.ok ? 'Saved. Your choices are shared with the group.' : data.error;
                poll();
            })
            .catch(function () { note.textContent = 'Could not save. Please try again.'; });
    });

    // Only poll while people can still change their status.
    if (startStatus === 'lobby' || startStatus === 'swiping') {
        timer = setInterval(poll, POLL_MS);
    }
    window.addEventListener('beforeunload', function () { clearInterval(timer); });
})();

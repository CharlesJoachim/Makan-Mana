/*
 * assets/js/swipe.js  (Module C - Siaw) - used by session/swipe.php
 * -----------------------------------------------------------------
 * 1. Load the deck            GET  session/api/deck.php?id=
 * 2. Drag a card (touch OR mouse, using Pointer Events) or press ✖ / ♥
 *    or the arrow keys.
 * 3. Save each swipe          POST session/api/swipe.php  (with the CSRF token)
 * 4. Every 2 seconds ask      GET  session/api/match_status.php?id=
 *    When status is "matched" show the full-screen "It's a Match!" overlay
 *    on THIS phone, then open session/match.php?id=.
 *    When status is "no_match" (everyone finished, no match) go there too.
 *
 * Plain JavaScript, no libraries. Card text is set with textContent
 * (never innerHTML) so names from the database cannot inject HTML.
 */
(function () {
    'use strict';

    var app = document.getElementById('swipe-app');
    if (!app) {
        return; // not the swipe page
    }

    // ---------- Settings from the data-* attributes ----------
    var sessionId = app.dataset.sessionId;
    var csrfToken = app.dataset.csrf;
    var deckUrl = app.dataset.deckUrl;
    var swipeUrl = app.dataset.swipeUrl;
    var statusUrl = app.dataset.statusUrl;
    var resultUrl = app.dataset.resultUrl;

    var POLL_EVERY_MS = 2000;   // match engine polling: every 2 seconds
    var SWIPE_DISTANCE = 100;   // drag at least 100px to count as a swipe

    // ---------- Page elements ----------
    var deckEl = document.getElementById('deck');
    var progressEl = document.getElementById('swipe-progress');
    var emptyEl = document.getElementById('swipe-empty');
    var waitingEl = document.getElementById('swipe-waiting');
    var messageEl = document.getElementById('swipe-message');
    var actionsEl = document.getElementById('swipe-actions');
    var btnNo = document.getElementById('btn-no');
    var btnYes = document.getElementById('btn-yes');
    var overlay = document.getElementById('match-overlay');

    // ---------- State ----------
    var cards = [];          // cards still to swipe (cards[0] = the top one)
    var matchShown = false;  // so the overlay only appears once
    var pollTimer = null;

    /* =================================================================
     * 1. Loading and drawing the cards
     * ================================================================= */

    function loadDeck() {
        fetch(deckUrl, { credentials: 'same-origin' })
            .then(readJson)
            .then(function (data) {
                if (!data.ok) {
                    showMessage(data.error || 'Could not load the cards.');
                    startPolling();
                    return;
                }
                if (data.status !== 'swiping') {
                    handleStatus(data.status, null);
                    return;
                }
                cards = data.cards;
                if (!cards.length && !data.swiped_count) {
                    // Empty from the start: the server ends the session ('no_match'),
                    // so stay on this explanation instead of polling and redirecting.
                    showNoSpotsFit();
                    drawDeck();
                    return;
                }
                drawDeck();
                startPolling();
            })
            .catch(function () {
                showMessage('Could not load the cards. Check your connection and reload.');
                startPolling();
            });
    }

    /** Draw the top 3 cards (the rest are drawn when they move up). */
    function drawDeck() {
        deckEl.innerHTML = '';
        var visible = cards.slice(0, 3);
        // Add from the back to the front, so the top card is the LAST child (drawn on top).
        for (var i = visible.length - 1; i >= 0; i--) {
            var el = buildCard(visible[i]);
            el.style.setProperty('--depth', i);   // swipe.css uses this to stack the cards
            if (i === 0) {
                el.classList.add('is-top');
                enableDrag(el);
            }
            deckEl.appendChild(el);
        }
        updateProgress();
    }

    /** Make the HTML for one food spot card. */
    function buildCard(card) {
        var el = make('article', 'spot-card');
        el.dataset.spotId = card.spot_id;
        el.setAttribute('aria-label', card.name);

        // Photo (or a coloured placeholder with the first letter).
        var photo = make('div', 'spot-card__photo');
        if (card.photo_url) {
            photo.style.backgroundImage = 'url("' + card.photo_url.replace(/"/g, '%22') + '")';
        } else {
            photo.classList.add('spot-card__photo--empty');
            photo.appendChild(make('span', 'spot-card__initial spot-card__initial--emoji', spotEmoji(card.name, card.cuisine)));
        }
        // "YUM" / "NOPE" stamps that fade in while dragging.
        photo.appendChild(make('span', 'stamp stamp--yes', 'YUM'));
        photo.appendChild(make('span', 'stamp stamp--no', 'NOPE'));
        el.appendChild(photo);

        var body = make('div', 'spot-card__body');
        body.appendChild(make('h2', 'spot-card__name', card.name));

        // Badges: halal status, cuisine, price.
        var badges = make('div', 'spot-card__badges');
        badges.appendChild(make('span', 'badge badge--' + card.halal_status, card.halal_label));
        badges.appendChild(make('span', 'badge', card.cuisine));
        badges.appendChild(make('span', 'badge', card.price));
        // Group needs this spot is not tagged for (allergies, no beef): warn, don't hide.
        (card.unconfirmed_needs || []).forEach(function (need) {
            var warn = make('span', 'badge badge--check', '⚠ Check: ' + need);
            warn.title = 'Not confirmed by the food spot. Ask before ordering.';
            badges.appendChild(warn);
        });
        body.appendChild(badges);

        // Average rating from the reviews (Module C2 -> view food_spot_ratings).
        var rating = card.avg_rating !== null
            ? '★ ' + card.avg_rating.toFixed(1) + ' (' + card.review_count + ' review' + (card.review_count === 1 ? '' : 's') + ')'
            : '☆ No reviews yet';
        body.appendChild(make('p', 'spot-card__rating', rating));

        // Featured signature dish (Module B2).
        if (card.dish) {
            var dish = make('div', 'spot-card__dish');
            if (card.dish.photo_url) {
                var img = document.createElement('img');
                img.src = card.dish.photo_url;
                img.alt = '';
                img.className = 'spot-card__dish-photo';
                dish.appendChild(img);
            }
            var dishText = make('div', '');
            dishText.appendChild(make('span', 'spot-card__dish-label', 'Must try'));
            dishText.appendChild(make('strong', '', card.dish.name + ' · ' + card.dish.price));
            dish.appendChild(dishText);
            body.appendChild(dish);
        } else if (card.description) {
            body.appendChild(make('p', 'muted spot-card__desc', card.description));
        }

        el.appendChild(body);
        return el;
    }

    /** Small helper: create an element with a class and (safe) text. */
    function make(tag, className, text) {
        var el = document.createElement(tag);
        if (className) {
            el.className = className;
        }
        if (text !== undefined) {
            el.textContent = text;
        }
        return el;
    }

    /**
     * The deck was empty before this person swiped anything: say why,
     * instead of "You've swiped every card".
     */
    function showNoSpotsFit() {
        emptyEl.querySelector('h2').textContent = 'No food spots fit this session';
        waitingEl.hidden = true;
        var why = document.createElement('p');
        why.className = 'muted';
        why.textContent = 'The filters and everyone\u2019s dietary needs leave no spots right now. ' +
            '\u201cOpen now\u201d also hides places that are closed or have no opening hours. ' +
            'Start a new session with fewer filters.';
        emptyEl.insertBefore(why, waitingEl);
        // Nothing was liked, so there is nothing for the wheel either.
        document.getElementById('swipe-nomatch').hidden = true;
        var wheelLink = emptyEl.querySelector('a.btn');
        if (!wheelLink) {               // non-leaders have no wheel button: add one
            wheelLink = document.createElement('a');
            wheelLink.className = 'btn btn--secondary btn--block';
            emptyEl.appendChild(wheelLink);
        }
        wheelLink.textContent = 'Back to sessions';
        wheelLink.href = resultUrl.replace(/session\/match\.php\?id=\d+$/, 'session/index.php');
    }

    function updateProgress() {
        var left = cards.length;
        progressEl.textContent = left === 1 ? '1 card left' : left + ' cards left';
        btnNo.disabled = btnYes.disabled = left === 0 || matchShown;
        if (left === 0) {
            emptyEl.hidden = false;
            actionsEl.hidden = true;
        }
    }

    /* =================================================================
     * 2. Dragging (Pointer Events = mouse, touch and pen in one API)
     * ================================================================= */

    function enableDrag(el) {
        var startX = 0;
        var startY = 0;
        var dx = 0;
        var dragging = false;

        el.addEventListener('pointerdown', function (event) {
            dragging = true;
            startX = event.clientX;
            startY = event.clientY;
            dx = 0;
            el.setPointerCapture(event.pointerId); // keep getting moves outside the card
            el.classList.add('is-dragging');
        });

        el.addEventListener('pointermove', function (event) {
            if (!dragging) {
                return;
            }
            dx = event.clientX - startX;
            var dy = (event.clientY - startY) * 0.3;  // a little vertical movement looks natural
            moveCard(el, dx, dy);
        });

        function endDrag() {
            if (!dragging) {
                return;
            }
            dragging = false;
            el.classList.remove('is-dragging');
            if (dx > SWIPE_DISTANCE) {
                swipe('right');
            } else if (dx < -SWIPE_DISTANCE) {
                swipe('left');
            } else {
                moveCard(el, 0, 0);    // not far enough: snap back
            }
        }
        el.addEventListener('pointerup', endDrag);
        el.addEventListener('pointercancel', endDrag);
    }

    /** Move/rotate the card and fade in the YUM / NOPE stamp. */
    function moveCard(el, dx, dy) {
        el.style.transform = 'translate(' + dx + 'px, ' + dy + 'px) rotate(' + (dx / 15) + 'deg)';
        var strength = Math.min(Math.abs(dx) / SWIPE_DISTANCE, 1);
        el.querySelector('.stamp--yes').style.opacity = dx > 0 ? strength : 0;
        el.querySelector('.stamp--no').style.opacity = dx < 0 ? strength : 0;
    }

    /* =================================================================
     * 3. Swiping a card and saving it
     * ================================================================= */

    function swipe(direction) {
        if (!cards.length || matchShown) {
            return;
        }
        var card = cards.shift();   // take the top card off the list
        var el = deckEl.querySelector('.spot-card.is-top');

        // Fly the card off the screen, then draw the next ones.
        if (el) {
            el.classList.add('is-leaving');
            moveCard(el, direction === 'right' ? 600 : -600, 40);
        }
        setTimeout(drawDeck, 250);

        saveSwipe(card.spot_id, direction);
    }

    function saveSwipe(spotId, direction) {
        var form = new FormData();
        form.append('csrf_token', csrfToken);
        form.append('session_id', sessionId);
        form.append('spot_id', spotId);
        form.append('direction', direction);

        fetch(swipeUrl, { method: 'POST', body: form, credentials: 'same-origin' })
            .then(function (response) {
                if (response.status === 419) {
                    throw new Error('expired');   // CSRF token too old
                }
                return readJson(response);
            })
            .then(function (data) {
                if (data.matched) {
                    checkStatus();          // show the overlay right away
                } else if (!data.ok && data.status && data.status !== 'swiping') {
                    handleStatus(data.status, null);
                } else if (!data.ok) {
                    showMessage(data.error || 'Could not save that swipe.');
                }
            })
            .catch(function (error) {
                if (error.message === 'expired') {
                    showMessage('Your page expired. Please reload it.');
                    return;
                }
                // Network problem: reload the deck so the unsaved card comes back.
                showMessage('Could not save that swipe - please try again.');
                loadDeck();
            });
    }

    btnNo.addEventListener('click', function () { swipe('left'); });
    btnYes.addEventListener('click', function () { swipe('right'); });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') {
            swipe('left');
        } else if (event.key === 'ArrowRight') {
            swipe('right');
        }
    });

    /* =================================================================
     * 4. Match engine polling (every 2 seconds)
     * ================================================================= */

    function checkStatus() {
        fetch(statusUrl, { credentials: 'same-origin' })
            .then(readJson)
            .then(function (data) {
                if (!data.ok) {
                    return;
                }
                if (data.status === 'swiping' && cards.length === 0) {
                    waitingEl.textContent = 'Waiting for the others: ' + data.done_count +
                        ' of ' + data.participant_count + ' finished swiping…';
                }
                handleStatus(data.status, data.matched_spot);
            })
            .catch(function () { /* try again on the next tick */ });
    }

    /** React to a session status from the server. */
    function handleStatus(status, matchedSpot) {
        if (status === 'matched') {
            showMatch(matchedSpot);
        } else if (status === 'no_match' || status === 'cancelled' || status === 'lobby') {
            stopPolling();
            window.location.href = resultUrl;   // match.php explains what happened
        }
    }

    /** The full-screen "It's a Match! 🎉" overlay, then go to the result page. */
    function showMatch(spot) {
        if (matchShown) {
            return;
        }
        matchShown = true;
        stopPolling();
        updateProgress();

        if (spot) {
            document.getElementById('match-name').textContent = spot.name;
            // Spin the Wheel can also decide the spot: then it is not a swipe match.
            if (spot.decided_by === 'wheel') {
                document.getElementById('match-title').textContent = 'The wheel picked! 🎡';
                document.getElementById('match-lead').textContent = 'Your group is eating at';
            } else if (spot.decided_by === 'votes') {
                document.getElementById('match-title').textContent = 'Most votes wins! 🗳️';
                document.getElementById('match-lead').textContent = 'Your group\u2019s top pick is';
            }
            var photo = document.getElementById('match-photo');
            if (spot.photo_url) {
                photo.style.backgroundImage = 'url("' + spot.photo_url.replace(/"/g, '%22') + '")';
            } else {
                photo.textContent = spotEmoji(spot.name, spot.cuisine);
                photo.classList.add('match-overlay__photo--empty');
            }
        }
        overlay.hidden = false;
        document.body.classList.add('has-overlay');
        document.getElementById('match-go').focus();

        if (navigator.vibrate) {
            navigator.vibrate([120, 60, 120]);   // little buzz on phones that support it
        }
        // Give everyone a moment to celebrate, then show the result page.
        setTimeout(function () { window.location.href = resultUrl; }, 4000);
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    /* =================================================================
     * Helpers + start
     * ================================================================= */

    /**
     * A food emoji for a spot without a photo, from its name and cuisine.
     * Keep in step with spot_emoji() in includes/helpers.php.
     */
    function spotEmoji(name, cuisine) {
        var byName = [
            [/roti|mamak|kandar|malabar/i, '\ud83e\uded3'],
            [/pizza|domino/i, '\ud83c\udf55'], [/kfc|chicken|marrybrown|texas/i, '\ud83c\udf57'],
            [/mcdonald|burger/i, '\ud83c\udf54'], [/sushi|japan/i, '\ud83c\udf63'],
            [/tealive|mixue|boba|bubble|tea\b/i, '\ud83e\uddcb'], [/steamboat|hotpot/i, '\ud83c\udf72'],
            [/coffee|kopi|cafe/i, '\u2615'], [/cake|recipe/i, '\ud83c\udf70']
        ];
        for (var i = 0; i < byName.length; i++) {
            if (byName[i][0].test(name || '')) {
                return byName[i][1];
            }
        }
        var byCuisine = {
            'Malay': '\ud83c\udf5b', 'Chinese': '\ud83c\udf5c', 'Indian / Mamak': '\ud83c\udf5b',
            'Fast Food': '\ud83c\udf54', 'Japanese': '\ud83c\udf63', 'Thai': '\ud83c\udf5c',
            'Cafe': '\u2615', 'Dessert & Drinks': '\ud83c\udf67'
        };
        return byCuisine[cuisine] || '\ud83c\udf5c';
    }

    /** Turn a fetch() response into JSON (and fail on non-JSON replies). */
    function readJson(response) {
        if (response.status === 401) {
            window.location.reload();   // logged out: the page will send us to login
        }
        return response.json();
    }

    var messageTimer = null;
    function showMessage(text) {
        messageEl.textContent = text;
        messageEl.hidden = false;
        clearTimeout(messageTimer);
        messageTimer = setTimeout(function () { messageEl.hidden = true; }, 4000);
    }

    /*
     * Make the swipe column fit exactly between its own top and the fixed
     * bottom nav (or the admin bar above it), so the ✖ / ♥ buttons are never
     * hidden. swipe.css has a first guess (100dvh - top bar - nav); here we
     * measure the real positions, which also counts a flash message above it.
     */
    function fitToScreen() {
        var cover = document.querySelector('.admin-bar') || document.querySelector('.bottom-nav');
        var bottom = cover ? cover.getBoundingClientRect().top : window.innerHeight;
        var top = app.getBoundingClientRect().top + window.scrollY;   // position on the page
        app.style.height = Math.max(400, bottom - top - 8) + 'px';     // 8px gap above the nav
    }
    fitToScreen();
    window.addEventListener('resize', fitToScreen);

    /* Start the match-engine polling (only once the deck has loaded). */
    function startPolling() {
        if (!pollTimer) {
            checkStatus();
            pollTimer = setInterval(checkStatus, POLL_EVERY_MS);
        }
    }

    loadDeck();
})();

/*
 * assets/js/wheel.js - "Spin the wheel" (used by wheel/index.php)
 * ---------------------------------------------------------------
 * 1. Read the food spots from the data-spots attribute (JSON made by PHP).
 * 2. Draw one coloured slice per spot on the <canvas>.
 * 3. "Spin!" rotates the wheel so the winning spot stops under the pointer
 *    at the top (easing = fast start, slow end).
 *    - Group decision (leader): the server picks + saves the spot
 *      (POST action=group_spin), then everyone's phone shows the same spin:
 *      the others get the spot from wheel-wait.js -> window.mmWheelWatch().
 *    - Already decided: a random spin just for fun, nothing is saved.
 * 4. Show the result card with the spot's details and links.
 *
 * Plain JavaScript, no libraries.
 */
(function () {
    var wheel = document.getElementById('wheel');
    if (!wheel) {
        return; // no candidates -> the page shows a message instead
    }

    var spots = JSON.parse(wheel.getAttribute('data-spots'));
    var participants = parseInt(wheel.getAttribute('data-participants'), 10) || 0;
    var viewUrl = wheel.getAttribute('data-view-url');

    var canvas = document.getElementById('wheel-canvas');
    var ctx = canvas.getContext('2d');
    var spinButton = document.getElementById('spin-button');

    // Slice colours: peach / orange tones from app.css
    var colours = ['#f07b3f', '#fdeee3', '#f5a273', '#fbe2d2'];
    var textColours = ['#ffffff', '#b9461a', '#ffffff', '#b9461a'];

    var sliceAngle = (Math.PI * 2) / spots.length; // angle of one slice (radians)
    var rotation = 0;                              // current wheel rotation (radians)
    var spinning = false;

    /* Make the canvas sharp on phone screens (devicePixelRatio = 2 or 3). */
    var size = canvas.width;
    var ratio = window.devicePixelRatio || 1;
    canvas.style.width = size + 'px';
    canvas.style.height = size + 'px';
    canvas.width = size * ratio;
    canvas.height = size * ratio;
    ctx.scale(ratio, ratio);

    /* Shorten long names so they fit inside a slice. */
    function shorten(text, maxWidth) {
        if (ctx.measureText(text).width <= maxWidth) {
            return text;
        }
        while (text.length > 1 && ctx.measureText(text + '…').width > maxWidth) {
            text = text.slice(0, -1);
        }
        return text + '…';
    }

    /* Draw the whole wheel at the current rotation. */
    function draw() {
        var centre = size / 2;
        var radius = centre - 6;
        ctx.clearRect(0, 0, size, size);

        for (var i = 0; i < spots.length; i++) {
            // Slice 0 starts at the top (-90 degrees) and goes clockwise.
            var start = rotation - Math.PI / 2 + i * sliceAngle;
            var end = start + sliceAngle;

            ctx.beginPath();
            ctx.moveTo(centre, centre);
            ctx.arc(centre, centre, radius, start, end);
            ctx.closePath();
            // With an odd number of slices the last one would touch the first
            // in the same colour, so it uses a third colour.
            var colourIndex = (spots.length % 2 === 1 && i === spots.length - 1 && i > 0) ? 2 : i % 2;
            ctx.fillStyle = colours[colourIndex];
            ctx.fill();
            if (spots.length > 1) {
                // White line between slices (not needed for a one-spot wheel).
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 2;
                ctx.stroke();
            }

            // Spot name, written along the middle of the slice.
            var middle = start + sliceAngle / 2;
            ctx.save();
            ctx.translate(centre, centre);
            ctx.textBaseline = 'middle';
            ctx.fillStyle = textColours[colourIndex];
            ctx.font = '600 14px Inter, system-ui, sans-serif';
            var label = shorten(spots[i].name, radius - 48);
            if (Math.cos(middle) >= 0) {
                // Right half of the wheel: text reads from the centre outwards.
                ctx.rotate(middle);
                ctx.textAlign = 'right';
                ctx.fillText(label, radius - 14, 0);
            } else {
                // Left half: turn the text 180 degrees so it is not upside down.
                ctx.rotate(middle + Math.PI);
                ctx.textAlign = 'left';
                ctx.fillText(label, -(radius - 14), 0);
            }
            ctx.restore();
        }

        // White hub in the middle.
        ctx.beginPath();
        ctx.arc(centre, centre, 26, 0, Math.PI * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.strokeStyle = '#f07b3f';
        ctx.lineWidth = 3;
        ctx.stroke();
    }

    /* Easing: starts fast, slows down smoothly at the end. */
    function easeOutCubic(t) {
        return 1 - Math.pow(1 - t, 3);
    }

    /**
     * Turn the wheel so spot number `winner` stops under the pointer,
     * then call done(). Used by every spin (own spin, group spin, watching).
     */
    function spinTo(winner, done) {
        spinning = true;
        if (spinButton) {
            spinButton.disabled = true;
        }
        document.getElementById('wheel-result').hidden = true;

        // Random point inside the winning slice (not too close to its edges).
        var offset = (0.15 + Math.random() * 0.7) * sliceAngle;
        // Rotation that puts that point under the pointer at the top.
        var target = -(winner * sliceAngle + offset);
        // Add whole turns so the wheel always spins forward 5-7 times.
        var turns = 5 + Math.floor(Math.random() * 3);
        var current = rotation % (Math.PI * 2);
        var distance = ((target - current) % (Math.PI * 2) + Math.PI * 2) % (Math.PI * 2) + turns * Math.PI * 2;

        var startRotation = rotation;
        // Users who prefer less motion get a short spin.
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var duration = reduceMotion ? 600 : 4500; // milliseconds
        var startTime = null;

        function frame(now) {
            if (startTime === null) {
                startTime = now;
            }
            var progress = Math.min((now - startTime) / duration, 1);
            rotation = startRotation + distance * easeOutCubic(progress);
            draw();
            if (progress < 1) {
                requestAnimationFrame(frame);
            } else {
                spinning = false;
                showResult(spots[winner]);
                done();
            }
        }
        requestAnimationFrame(frame);
    }

    function indexOfSpot(spotId) {
        for (var i = 0; i < spots.length; i++) {
            if (spots[i].id === spotId) {
                return i;
            }
        }
        return -1;
    }

    /** After a group spin: show the result for a moment, then the result page. */
    function goToResult(resultUrl) {
        var note = document.getElementById('wheel-going');
        if (note) {
            note.hidden = false;
        }
        setTimeout(function () { window.location.href = resultUrl; }, 2500);
    }

    // The leader's group spin: the SERVER picks and saves the spot, so every
    // phone can show the same spin (they get the spot from match_status).
    var groupSpinUrl = wheel.getAttribute('data-group-spin-url');

    function spin() {
        if (spinning) {
            return;
        }
        if (!groupSpinUrl) {
            // Just for fun (session already decided): pick here, save nothing.
            spinTo(Math.floor(Math.random() * spots.length), function () {
                spinButton.disabled = false;
                spinButton.textContent = 'Spin again';
            });
            return;
        }
        spinButton.disabled = true;
        var body = new FormData();
        body.append('csrf_token', wheel.getAttribute('data-csrf'));
        body.append('session_id', wheel.getAttribute('data-session-id'));
        body.append('action', 'group_spin');
        fetch(groupSpinUrl, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) {
                    throw new Error(data.error || 'failed');
                }
                var winner = indexOfSpot(data.spot_id);
                if (winner < 0) {
                    window.location.href = data.result_url;
                    return;
                }
                spinButton.hidden = true;
                spinTo(winner, function () { goToResult(data.result_url); });
            })
            .catch(function () {
                spinButton.disabled = false;
                alert('Could not spin. Check your connection and try again.');
            });
    }

    /**
     * Watching (not the leader): wheel-wait.js calls this when the leader's
     * spin is saved, so this phone shows the same spin landing on the same spot.
     */
    window.mmWheelWatch = function (spotId, resultUrl) {
        var winner = indexOfSpot(spotId);
        if (winner < 0 || spinning) {
            window.location.href = resultUrl;
            return;
        }
        var waiting = document.getElementById('wait-for-leader');
        if (waiting) {
            waiting.querySelector('strong').textContent = 'Spinning!';
        }
        spinTo(winner, function () { goToResult(resultUrl); });
    };

    /* Fill in and show the result card. textContent = safe, no HTML injection. */
    function showResult(spot) {
        document.getElementById('result-name').textContent = spot.name;

        var meta = spot.cuisine + ' · ' + spot.price + ' · ' + spot.halal;
        if (spot.votes > 0) {
            meta += ' · ' + spot.votes + (participants ? ' of ' + participants : '') + ' swiped right';
        }
        document.getElementById('result-meta').textContent = meta;
        document.getElementById('result-view').href = viewUrl + spot.id;

        var card = document.getElementById('wheel-result');
        card.hidden = false;
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // No Spin button = not the leader (the page shows "Waiting for ..." instead).
    if (spinButton) {
        spinButton.addEventListener('click', spin);
    }

    // Redraw once the Inter web font has loaded (labels look nicer).
    draw();
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(draw);
    }
})();

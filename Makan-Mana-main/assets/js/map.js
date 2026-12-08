/*
 * assets/js/map.js - Module B (Charles): food spot MAP VIEW
 * ---------------------------------------------------------
 * Used by foodspot/map.php. Needs Leaflet (assets/vendor/leaflet/leaflet.js)
 * to be loaded first.
 *
 * What it does:
 *   1. Reads the spots from <script id="map-data"> (JSON printed by PHP).
 *   2. Draws an OpenStreetMap map centred on TAR UMT Johor Branch.
 *   3. Adds one marker per spot with a popup (name, cuisine, price,
 *      halal badge, rating, link to the spot page).
 *   4. "Campus" button = fly back to campus, "Locate me" = geolocation.
 *   5. If data.focusId is set (map.php?spot_id=...), zoom in on that spot,
 *      open its popup and highlight its marker instead of the overview.
 *   6. If the map tiles cannot load (no internet) a message is shown,
 *      but markers still work and the list under the map is always there.
 */
(function () {
    'use strict';

    var mapBox = document.getElementById('spot-map');
    var dataTag = document.getElementById('map-data');
    var notice = document.getElementById('map-notice');
    if (!mapBox || !dataTag) {
        return; // not on the map page
    }

    /** Show a message in the box under the map. */
    function showNotice(text) {
        notice.textContent = text;
        notice.hidden = false;
    }

    // Leaflet missing (file not found)? Explain instead of crashing.
    if (typeof L === 'undefined') {
        mapBox.classList.add('map-box--empty');
        showNotice('The map could not be loaded. Use the list below instead.');
        return;
    }

    var data = JSON.parse(dataTag.textContent);
    var campus = L.latLng(data.campus.lat, data.campus.lng);

    // ---- 1. The map + OpenStreetMap tiles ----
    var map = L.map(mapBox, { scrollWheelZoom: false }); // no zooming by accident while scrolling the page
    var tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Tiles need internet. Warn once if they fail; markers still work.
    var tileWarningShown = false;
    tiles.on('tileerror', function () {
        if (!tileWarningShown) {
            tileWarningShown = true;
            mapBox.classList.add('map-box--offline');
            showNotice('Map background could not load (no internet?). The pins and the list below still work.');
        }
    });

    // ---- 2. Campus marker (orange dot) ----
    L.circleMarker(campus, {
        radius: 10, color: '#b9461a', weight: 3, fillColor: '#f07b3f', fillOpacity: 0.9
    }).addTo(map).bindTooltip(data.campus.name, { permanent: false, direction: 'top' });

    /** Make an element with a class and text (textContent = safe from XSS). */
    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined) { node.textContent = text; }
        return node;
    }

    /** Build the popup content for one spot. */
    function popupFor(spot) {
        var box = el('div', 'map-popup');
        box.appendChild(el('strong', 'map-popup__name', spot.name));
        box.appendChild(el('p', 'map-popup__meta', spot.cuisine + ' · ' + spot.price));
        box.appendChild(el('span', 'pill map-popup__pill ' + spot.halalClass, spot.halal));

        var rating = spot.rating === null
            ? 'No reviews yet'
            : '★ ' + spot.rating.toFixed(1) + ' (' + spot.reviews + ' review' + (spot.reviews === 1 ? '' : 's') + ')';
        box.appendChild(el('p', 'map-popup__rating', rating));

        // Straight-line distance from campus (map.distance() gives metres).
        var km = map.distance(campus, [spot.lat, spot.lng]) / 1000;
        box.appendChild(el('p', 'map-popup__meta', '≈ ' + km.toFixed(1) + ' km from campus'));

        var link = el('a', 'map-popup__link', 'View spot ›');
        link.href = spot.url;
        box.appendChild(link);

        // Directions: open the same point in Google Maps (new tab).
        var gmaps = el('a', 'map-popup__link map-popup__link--gmaps', 'Open in Google Maps ↗');
        gmaps.href = 'https://www.google.com/maps/search/?api=1&query=' + spot.lat + ',' + spot.lng;
        gmaps.target = '_blank';
        gmaps.rel = 'noopener';
        box.appendChild(gmaps);
        return box;
    }

    // Bigger, orange pin for the spot the user came to see (?spot_id=).
    var focusIcon = new L.Icon.Default({
        className: 'map-marker--focus',
        iconSize: [38, 62], iconAnchor: [19, 62], popupAnchor: [1, -52],
        shadowSize: [62, 62], shadowAnchor: [19, 62]
    });
    var focusMarker = null;
    var focusPos = null;

    // ---- 3. One marker per spot ----
    var bounds = L.latLngBounds([campus]);
    data.spots.forEach(function (spot) {
        var pos = L.latLng(spot.lat, spot.lng);
        var isFocus = data.focusId !== null && spot.id === data.focusId;
        var marker = L.marker(pos, isFocus
            ? { title: spot.name, alt: spot.name, icon: focusIcon, zIndexOffset: 1000 }
            : { title: spot.name, alt: spot.name })
            .addTo(map)
            .bindPopup(popupFor(spot), { autoPanPadding: [56, 24] }); // keep the popup clear of the map buttons
        if (isFocus) {
            focusMarker = marker;
            focusPos = pos;
        }

        // Keep campus in the MIDDLE but zoom out enough to see every spot:
        // add the spot and its "mirror" point on the other side of campus.
        bounds.extend(pos);
        bounds.extend([2 * campus.lat - spot.lat, 2 * campus.lng - spot.lng]);
    });

    /** Centre on campus, zoomed so all spots fit (max zoom 16). */
    function showCampus() {
        var zoom = data.spots.length ? Math.min(map.getBoundsZoom(bounds, false, [20, 20]), 16) : 15;
        map.setView(campus, zoom);
    }
    if (focusMarker) {
        // Focus mode: start on the chosen spot (no campus / geolocation recentre).
        map.setView(focusPos, 17);
        focusMarker.openPopup();
    } else {
        showCampus();
    }

    // ---- 4. Buttons ----
    document.getElementById('map-campus').addEventListener('click', showCampus);

    var locateBtn = document.getElementById('map-locate');
    var meMarker = null;
    if (!('geolocation' in navigator)) {
        locateBtn.hidden = true; // old browser: hide the optional feature
    } else {
        locateBtn.addEventListener('click', function () {
            locateBtn.disabled = true;
            navigator.geolocation.getCurrentPosition(function (pos) {
                locateBtn.disabled = false;
                var me = L.latLng(pos.coords.latitude, pos.coords.longitude);
                if (meMarker) { map.removeLayer(meMarker); }
                meMarker = L.circleMarker(me, {
                    radius: 9, color: '#ffffff', weight: 3, fillColor: '#1a73e8', fillOpacity: 1
                }).addTo(map).bindTooltip('You are here', { direction: 'top' });
                map.setView(me, 15);
            }, function () {
                locateBtn.disabled = false;
                showNotice('Could not find your location (permission denied or not available).');
            }, { enableHighAccuracy: true, timeout: 10000 });
        });
    }
})();

/*
 * assets/js/stats.js  -  charts for admin/stats.php (vanilla JS, inline SVG)
 * --------------------------------------------------------------------------
 * The page prints the numbers twice: as HTML tables (for everyone, also
 * without JavaScript / for screen readers) and as JSON in
 * <script id="stats-data">. This file reads the JSON and draws an SVG chart
 * into every <div class="chart" data-chart="key" data-kind="hbar|column">.
 *
 *   data-kind="hbar"    horizontal bars, name above each bar (long spot names)
 *   data-kind="column"  vertical columns with dates underneath (time series)
 *   data-max="5"        fixed top of the scale (ratings), else the biggest value
 *   data-decimals="1"   decimals shown in labels
 *   data-unit="stars"   word used in the hover tooltip
 *
 * Charts are redrawn when their box changes size, so the SVG always uses the
 * real width of the phone screen (text never gets squashed).
 */
(function () {
    'use strict';

    var SVG_NS = 'http://www.w3.org/2000/svg';
    var dataEl = document.getElementById('stats-data');
    if (!dataEl) {
        return;
    }
    var allData = JSON.parse(dataEl.textContent);

    /** Create an SVG element with attributes. */
    function svgEl(name, attrs) {
        var el = document.createElementNS(SVG_NS, name);
        Object.keys(attrs || {}).forEach(function (key) {
            el.setAttribute(key, attrs[key]);
        });
        return el;
    }

    function svgText(x, y, text, cls, anchor) {
        var t = svgEl('text', { x: x, y: y, 'class': cls, 'text-anchor': anchor || 'start' });
        t.textContent = text;
        return t;
    }

    /** Bar with only the far end rounded (4px), anchored square on the baseline. */
    function hbarPath(x, y, w, h) {
        var r = Math.min(4, w, h / 2);
        return 'M' + x + ',' + y + 'H' + (x + w - r) + 'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) +
            'V' + (y + h - r) + 'Q' + (x + w) + ',' + (y + h) + ' ' + (x + w - r) + ',' + (y + h) + 'H' + x + 'Z';
    }
    function colPath(x, y, w, h) {
        var r = Math.min(4, h, w / 2);
        return 'M' + x + ',' + (y + h) + 'V' + (y + r) + 'Q' + x + ',' + y + ' ' + (x + r) + ',' + y +
            'H' + (x + w - r) + 'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) + 'V' + (y + h) + 'Z';
    }

    /** Shorten a label to fit roughly `px` pixels (about 7px per character at 13px). */
    function fit(label, px) {
        var max = Math.max(4, Math.floor(px / 7));
        return label.length > max ? label.slice(0, max - 1) + '…' : label;
    }

    /** A "nice" rounded top for the scale, e.g. 7 -> 8, 13 -> 15. */
    function niceMax(value) {
        if (value <= 5) {
            return Math.max(1, Math.ceil(value));
        }
        var step = Math.pow(10, Math.floor(Math.log10(value)));
        var candidates = [1, 2, 2.5, 5, 10];
        for (var i = 0; i < candidates.length; i++) {
            if (candidates[i] * step >= value) {
                return candidates[i] * step;
            }
        }
        return 10 * step;
    }

    // ---------- Tooltip (one per chart) ----------
    function makeTooltip(box) {
        var tip = document.createElement('div');
        tip.className = 'chart__tip';
        tip.hidden = true;
        box.appendChild(tip);
        return tip;
    }
    function showTip(box, tip, evt, title, valueText) {
        tip.innerHTML = '';
        var strong = document.createElement('strong');
        strong.textContent = valueText;
        var span = document.createElement('span');
        span.textContent = title;
        tip.appendChild(strong);
        tip.appendChild(span);
        tip.hidden = false;

        var rect = box.getBoundingClientRect();
        var x = evt.clientX - rect.left;
        var y = evt.clientY - rect.top;
        // Keep the tooltip inside the chart box.
        var left = Math.min(Math.max(x - tip.offsetWidth / 2, 0), rect.width - tip.offsetWidth);
        var top = y - tip.offsetHeight - 12;
        if (top < 0) {
            top = y + 16;
        }
        tip.style.left = left + 'px';
        tip.style.top = top + 'px';
    }

    /** Hover + tap: highlight the bar and show its value. */
    function attachHover(box, tip, hit, bar, item, valueText) {
        function on(evt) {
            box.querySelectorAll('.chart__bar.is-hover').forEach(function (b) { b.classList.remove('is-hover'); });
            bar.classList.add('is-hover');
            showTip(box, tip, evt, item.label, valueText);
        }
        hit.addEventListener('pointermove', on);
        hit.addEventListener('pointerdown', on);
        hit.addEventListener('pointerleave', function () {
            bar.classList.remove('is-hover');
            tip.hidden = true;
        });
    }

    // ---------- Horizontal bar chart ----------
    function drawHbar(box, items, opts) {
        var width = box.clientWidth;
        var rowH = 44;
        var valueW = 40;                      // right-hand column for the value label
        var height = items.length * rowH;
        var plotW = Math.max(40, width - valueW);
        var max = opts.max || niceMax(Math.max.apply(null, items.map(function (d) { return d.value; })));

        var svg = svgEl('svg', { width: width, height: height, viewBox: '0 0 ' + width + ' ' + height, focusable: 'false' });
        var tip = makeTooltip(box);

        items.forEach(function (item, i) {
            var y = i * rowH;
            var w = max > 0 ? (item.value / max) * plotW : 0;
            var valueText = item.value.toFixed(opts.decimals);

            svg.appendChild(svgText(0, y + 15, fit(item.label, width), 'chart__label'));
            // Track (full scale) so empty values are still visible as a row.
            svg.appendChild(svgEl('rect', { x: 0, y: y + 22, width: plotW, height: 12, rx: 4, 'class': 'chart__track' }));
            var bar = svgEl('path', { d: hbarPath(0, y + 22, Math.max(w, item.value > 0 ? 2 : 0), 12), 'class': 'chart__bar' });
            svg.appendChild(bar);
            // Value in a right-aligned column after the track (never on top of a bar).
            svg.appendChild(svgText(width, y + 32, valueText, 'chart__value', 'end'));

            // Invisible hit area: the whole row, bigger than the thin bar.
            var hit = svgEl('rect', { x: 0, y: y, width: width, height: rowH, 'class': 'chart__hit' });
            svg.appendChild(hit);
            attachHover(box, tip, hit, bar, item, valueText + ' ' + opts.unit);
        });
        box.insertBefore(svg, tip);
    }

    // ---------- Column chart (time series) ----------
    function drawColumn(box, items, opts) {
        var width = box.clientWidth;
        var height = 180;
        var left = 26, right = 4, top = 12, bottom = 26;
        var plotW = width - left - right;
        var plotH = height - top - bottom;
        var max = niceMax(Math.max.apply(null, items.map(function (d) { return d.value; }).concat([1])));
        var slot = plotW / items.length;
        var gap = Math.max(2, slot * 0.25);    // surface gap between neighbouring columns
        var barW = slot - gap;

        var svg = svgEl('svg', { width: width, height: height, viewBox: '0 0 ' + width + ' ' + height, focusable: 'false' });
        var tip = makeTooltip(box);

        // Recessive grid: 0, half, max (whole numbers only).
        var ticks = max <= 2 ? [0, max] : [0, Math.round(max / 2), max];
        ticks.forEach(function (t) {
            var y = top + plotH - (t / max) * plotH;
            svg.appendChild(svgEl('line', { x1: left, x2: width - right, y1: y, y2: y, 'class': t === 0 ? 'chart__axis' : 'chart__grid' }));
            svg.appendChild(svgText(left - 6, y + 4, String(t), 'chart__tick', 'end'));
        });

        // Date labels: every 2nd day on a phone so they do not overlap.
        var every = slot < 34 ? 2 : 1;
        items.forEach(function (item, i) {
            var x = left + i * slot + gap / 2;
            var h = (item.value / max) * plotH;
            var bar = svgEl('path', { d: colPath(x, top + plotH - h, barW, h), 'class': 'chart__bar' });
            svg.appendChild(bar);
            if (item.value > 0) {
                svg.appendChild(svgText(x + barW / 2, top + plotH - h - 4, String(item.value), 'chart__value', 'middle'));
            }
            // Label the newest day always, then every `every` days back from it.
            if ((items.length - 1 - i) % every === 0) {
                svg.appendChild(svgText(x + barW / 2, height - 8, item.label.split(' ')[0], 'chart__tick', 'middle'));
            }
            var hit = svgEl('rect', { x: left + i * slot, y: top, width: slot, height: plotH + bottom, 'class': 'chart__hit' });
            svg.appendChild(hit);
            attachHover(box, tip, hit, bar, item, item.value + ' ' + opts.unit);
        });
        box.insertBefore(svg, tip);
    }

    // ---------- Draw (and redraw on resize) ----------
    function draw(box) {
        var items = allData[box.dataset.chart] || [];
        box.innerHTML = '';
        if (!items.length || box.clientWidth === 0) {
            return;
        }
        var opts = {
            max: box.dataset.max ? parseFloat(box.dataset.max) : null,
            decimals: box.dataset.decimals ? parseInt(box.dataset.decimals, 10) : 0,
            unit: box.dataset.unit || ''
        };
        if (box.dataset.kind === 'column') {
            drawColumn(box, items, opts);
        } else {
            drawHbar(box, items, opts);
        }
        box.dataset.drawnWidth = String(box.clientWidth);
    }

    var boxes = document.querySelectorAll('.chart[data-chart]');
    boxes.forEach(draw);

    if ('ResizeObserver' in window) {
        var observer = new ResizeObserver(function (entries) {
            entries.forEach(function (entry) {
                var box = entry.target;
                if (String(box.clientWidth) !== box.dataset.drawnWidth) {
                    draw(box);
                }
            });
        });
        boxes.forEach(function (box) { observer.observe(box); });
    }
})();

/*
 * assets/js/qr-invite.js - draws the invite QR code (Module A, Jasper).
 * ---------------------------------------------------------------------
 * Used by group/invite.php. The page prints an empty box like:
 *     <div id="qr-code" data-qr-text="http://192.168.1.23:8000/group/join.php?code=CNM225"></div>
 * and this script turns the text into a QR code picture (SVG) inside it.
 *
 * The QR drawing itself is done by the vendored MIT library
 * assets/vendor/qrcode-generator/qrcode.js, which must be loaded first.
 * Everything runs in the browser, so no internet / QR website is needed.
 */
(function () {
    var box = document.getElementById('qr-code');
    if (!box || typeof qrcode !== 'function') {
        return; // not on the invite page, or the library failed to load
    }

    var text = box.getAttribute('data-qr-text');

    // qrcode(typeNumber, errorCorrectionLevel)
    //   typeNumber 0 = pick the smallest QR size that fits the text
    //   'M'          = medium error correction (still scans if ~15% is damaged)
    var qr = qrcode(0, 'M');
    qr.addData(text);
    qr.make();

    // scalable: true = no fixed width/height, so CSS can make it any size.
    box.innerHTML = qr.createSvgTag({
        cellSize: 4,
        margin: 8,
        scalable: true,
        alt: 'QR code for ' + text
    });

    // "Save QR" button: download the QR as a GIF picture (to send in a chat).
    var save = document.getElementById('qr-save');
    if (save) {
        save.href = qr.createDataURL(8, 16); // 8px per square, 16px white border
        save.hidden = false;
    }
})();

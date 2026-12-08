/*
 * assets/js/app.js - small helpers loaded on every page.
 *
 * Copy button:  <button data-copy="CNM225">...</button>
 *   copies the text and briefly shows "Copied!".
 */
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-copy]');
    if (!button) {
        return;
    }
    copyText(button.getAttribute('data-copy'));
    var original = button.getAttribute('aria-label') || '';
    button.setAttribute('aria-label', 'Copied!');
    button.classList.add('is-copied');
    setTimeout(function () {
        button.setAttribute('aria-label', original);
        button.classList.remove('is-copied');
    }, 1500);
});

/*
 * navigator.clipboard only works on https or localhost. When the app is
 * opened on a phone through http://<laptop IP>, we fall back to the older
 * "select a hidden textarea and copy" trick.
 */
function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text);
        return;
    }
    var area = document.createElement('textarea');
    area.value = text;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    document.body.removeChild(area);
}

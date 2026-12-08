/*
 * assets/js/lobby-demo.js - only for demo/lobby.php.
 * Pressing "I'm ready" flips my pill between Choosing... and Ready and
 * updates "x of y ready". In the real lobby (Module C) this button POSTs
 * to the server, and every phone polls the server to refresh the pills.
 */
(function () {
    var button = document.getElementById('ready-button');
    var myRow = document.getElementById('my-row');
    var counter = document.getElementById('ready-count');
    if (!button || !myRow || !counter) {
        return;
    }

    button.addEventListener('click', function () {
        var pill = myRow.querySelector('.pill');
        var nowReady = pill.classList.contains('pill--choosing');

        pill.className = 'pill ' + (nowReady ? 'pill--ready' : 'pill--choosing');
        pill.textContent = nowReady ? 'Ready' : 'Choosing…';
        button.textContent = nowReady ? 'Not ready' : "I'm ready";

        var total = document.querySelectorAll('.member-row').length;
        var ready = document.querySelectorAll('.member-row .pill--ready').length;
        counter.textContent = ready + ' of ' + total + ' ready';
    });
})();

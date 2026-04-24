// theme.js - minimal and bulletproof

var THEMES = ['dark', 'light', 'purple-twilight', 'crimson-moon'];
var THEME_KEY = 'wisteria-theme';

function getTheme() {
    var t = localStorage.getItem(THEME_KEY);
    return (t && THEMES.indexOf(t) !== -1) ? t : 'dark';
}

function applyTheme(t) {
    if (!t || THEMES.indexOf(t) === -1) t = 'dark';

    document.documentElement.setAttribute('data-theme', t);
    localStorage.setItem(THEME_KEY, t);

    // update chips and dropdown items
    var btns = document.querySelectorAll('[data-theme-value]');
    for (var i = 0; i < btns.length; i++) {
        if (btns[i].getAttribute('data-theme-value') === t) {
            btns[i].classList.add('active');
        } else {
            btns[i].classList.remove('active');
        }
    }

    // sync to php session
    fetch('/wisteria/app/api/set-theme.php', {
        method: 'POST',
        headers: { 'content-type': 'application/json' },
        body: JSON.stringify({ theme: t }),
        keepalive: true
    });
}

// expose globally
window.WisteriaTheme = {
    apply: applyTheme,
    get: getTheme
};

// apply immediately on script load
applyTheme(getTheme());

// wire up buttons after DOM ready
document.addEventListener('DOMContentLoaded', function () {

    // dropdown toggle
    var dropBtn  = document.getElementById('theme-dropdown-btn');
    var dropMenu = document.getElementById('theme-dropdown-menu');

    if (dropBtn && dropMenu) {
        dropBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (dropMenu.hidden) {
                dropMenu.hidden = false;
                dropBtn.setAttribute('aria-expanded', 'true');
            } else {
                dropMenu.hidden = true;
                dropBtn.setAttribute('aria-expanded', 'false');
            }
        });

        // close when clicking outside
        document.addEventListener('click', function () {
            dropMenu.hidden = true;
            dropBtn.setAttribute('aria-expanded', 'false');
        });

        dropMenu.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    // all theme buttons including footer chips
    var themebtns = document.querySelectorAll('[data-theme-value]');
    for (var i = 0; i < themebtns.length; i++) {
        (function(btn) {
            btn.addEventListener('click', function () {
                applyTheme(btn.getAttribute('data-theme-value'));
                if (dropMenu) dropMenu.hidden = true;
            });
        })(themebtns[i]);
    }

    // set initial active states
    applyTheme(getTheme());
});

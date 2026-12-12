/*
 * Cookie consent. UI: resources/views/consent/banner.blade.php; server side: App\Http\Middleware\ConsentGate.
 *
 * Cookie "mx_consent" = {"v":1,"t":<ms>,"c":{"statistics":0|1,"marketing":0|1,"recaptcha":0|1,"maps":0|1,"video":0|1}}
 *
 * Blocked elements:  <script type="text/plain" data-mx-consent="cat" data-mx-src="...">
 *                    <iframe data-mx-consent="cat" data-mx-src="...">
 *                    <video data-mx-consent="cat" data-mx-src="..." [data-mx-lazy]>  (also <source> inside <video>)
 *                    Blocked iframes/videos are hidden behind a notice box with an "aktivieren" button.
 * API:   window.mxConsent.has('statistics'), .open(), .grant('maps')
 * Event: document "mx:consent", detail = { statistics: bool, ... } fired on load (if a choice exists)
 *        and after every change. Layout::app loads GA/GTM from it.
 */
(function () {
    'use strict';

    var root = document.getElementById('mx-cc');
    if (!root || window.mxConsent) return;

    var NAME = root.getAttribute('data-cookie') || 'mx_consent';
    var VERSION = parseInt(root.getAttribute('data-version'), 10) || 1;
    var CATS = (root.getAttribute('data-categories') || '').split(',');
    var DAYS = 365;
    var LABELS = { recaptcha: 'Spamschutz (Google reCAPTCHA)', maps: 'Google Maps', video: 'Vimeo' };

    var banner = document.getElementById('mx-cc-banner');
    var settings = document.getElementById('mx-cc-settings');
    var fab = document.getElementById('mx-cc-fab');
    var lastFocus = null;

    function read() {
        var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + NAME + '=([^;]*)'));
        if (!m) return null;
        try {
            var o = JSON.parse(decodeURIComponent(m[1]));
            return o && o.v === VERSION && o.c ? o : null;
        } catch (e) { return null; }
    }

    function write(c) {
        var d = new Date();
        d.setTime(d.getTime() + DAYS * 864e5);
        var val = encodeURIComponent(JSON.stringify({ v: VERSION, t: Date.now(), c: c }));
        document.cookie = NAME + '=' + val + '; expires=' + d.toUTCString() + '; path=/; SameSite=Lax' +
            (location.protocol === 'https:' ? '; Secure' : '');
    }

    var state = read();
    var active = {}; // categories already activated on this page

    function has(cat) { return !!(state && state.c[cat]); }

    function detail() {
        var o = {};
        CATS.forEach(function (c) { o[c] = has(c); });
        return o;
    }

    function deleteCookies(re) {
        var host = location.hostname, parts = host.split('.'), domains = ['', host];
        for (var i = parts.length - 2; i >= 0; i--) domains.push('.' + parts.slice(i).join('.'));
        document.cookie.split(';').forEach(function (kv) {
            var name = kv.split('=')[0].trim();
            if (!re.test(name)) return;
            domains.forEach(function (dom) {
                document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (dom ? '; domain=' + dom : '');
            });
        });
    }

    /* ---------- activating blocked embeds ---------- */

    function activateScripts(cat) {
        var list = document.querySelectorAll('script[type="text/plain"][data-mx-consent="' + cat + '"]');
        [].forEach.call(list, function (old) {
            var s = document.createElement('script');
            [].forEach.call(old.attributes, function (a) {
                if (a.name !== 'type' && a.name.indexOf('data-mx-') !== 0) s.setAttribute(a.name, a.value);
            });
            s.async = old.hasAttribute('async');
            s.src = old.getAttribute('data-mx-src');
            old.parentNode.replaceChild(s, old);
        });
    }

    // Runs fn once el is (nearly) in view, so below-the-fold videos stay lazy.
    function whenNear(el, fn) {
        if (!('IntersectionObserver' in window)) { fn(); return; }
        var io = new IntersectionObserver(function (entries) {
            for (var i = 0; i < entries.length; i++) {
                if (entries[i].isIntersecting) { io.disconnect(); fn(); return; }
            }
        }, { rootMargin: '250px 0px' });
        io.observe(el);
    }

    // Removes the notice box in front of a blocked element and shows the element again.
    function unhide(el) {
        var ph = el.previousElementSibling;
        if (ph && ph.className === 'mx-ph') ph.parentNode.removeChild(ph);
        if (el.hasAttribute('data-mx-display')) {
            el.style.display = el.getAttribute('data-mx-display');
            el.removeAttribute('data-mx-display');
        }
    }

    function activateEmbeds(cat) {
        var sel = ['iframe', 'video', 'source'].map(function (t) { return t + '[data-mx-consent="' + cat + '"]'; }).join(',');
        [].forEach.call(document.querySelectorAll(sel), function (el) {
            var src = el.getAttribute('data-mx-src');
            var tag = el.tagName.toLowerCase();
            el.removeAttribute('data-mx-consent');
            if (tag === 'iframe') { unhide(el); el.src = src; return; }

            var video = tag === 'source' ? el.parentNode : el;
            if (tag === 'source') el.src = src;
            if (!video || video.tagName !== 'VIDEO') return;
            unhide(video);
            var lazy = el.hasAttribute('data-mx-lazy'); // was data-src: script.js would have lazy-loaded and played it
            var start = function () {
                if (tag === 'video') video.src = src;
                video.load();
                if (lazy || video.autoplay) {
                    var p = video.play();
                    if (p && p.catch) p.catch(function () {});
                }
            };
            if (lazy) whenNear(video, start); else start();
        });
    }

    function removeNotices(cat) {
        [].forEach.call(document.querySelectorAll('.mx-ph[data-mx-cat="' + cat + '"]'), function (n) { n.parentNode.removeChild(n); });
    }

    function activate(cat) {
        if (active[cat]) return;
        active[cat] = true;
        removeNotices(cat);
        activateEmbeds(cat);
        activateScripts(cat);
    }

    /* ---------- placeholders while blocked ---------- */

    function notice(cat, text) {
        var d = document.createElement('div');
        d.className = 'mx-ph';
        d.setAttribute('data-mx-cat', cat);
        var p = document.createElement('div');
        p.textContent = text;
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = LABELS[cat] + ' aktivieren';
        b.addEventListener('click', function () { api.grant(cat); });
        var l = document.createElement('button');
        l.type = 'button';
        l.className = 'mx-cc-link';
        l.textContent = 'Cookie-Einstellungen';
        l.addEventListener('click', openSettings);
        d.appendChild(p); d.appendChild(b); d.appendChild(l);
        return d;
    }

    function placeholders() {
        var gated = document.querySelectorAll('iframe[data-mx-consent], video[data-mx-consent], source[data-mx-consent]');
        [].forEach.call(gated, function (el) {
            var cat = el.getAttribute('data-mx-consent');
            var box = el.tagName === 'SOURCE' ? el.parentNode : el; // the element that takes up the space
            var isVideo = box && box.tagName === 'VIDEO';
            if (has(cat) || !box || box.hasAttribute('data-mx-display')) return; // data-mx-display: already has a notice

            var w = box.getAttribute('width'), h = box.getAttribute('height');
            var ph = notice(cat, (isVideo ? 'Dieses Video von ' : 'Dieser Inhalt von ') + LABELS[cat] + ' wird erst nach Ihrer Einwilligung geladen.');
            if (isVideo && /^\d+$/.test(w) && /^\d+$/.test(h)) ph.style.aspectRatio = w + ' / ' + h;
            else ph.style.minHeight = /^\d+$/.test(h) ? h + 'px' : (/^\d+px$/.test(h) ? h : '250px');
            box.setAttribute('data-mx-display', box.style.display || '');
            box.style.display = 'none';
            box.parentNode.insertBefore(ph, box);
        });

        if (!has('recaptcha')) {
            var sel = '.g-recaptcha, #recaptcha-popup, #recaptcha-form, div.bravo-recaptcha';
            [].forEach.call(document.querySelectorAll(sel), function (el) {
                var prev = el.previousElementSibling;
                if (prev && prev.className === 'mx-ph') return;
                el.parentNode.insertBefore(notice('recaptcha',
                    'Zum Absenden dieses Formulars benötigen wir den Spamschutz Google reCAPTCHA. Er wird erst nach Ihrer Einwilligung geladen.'), el);
            });
        }
    }

    /* ---------- applying a choice ---------- */

    function apply(prev, initial) {
        var reload = false;
        CATS.forEach(function (c) {
            var was = !!(prev && prev.c[c]), now = has(c);
            if (was && !now) reload = true; // a running script can't be unloaded
            // Google Maps scripts are loaded synchronously by forms that use google.maps right away;
            // loading them late would leave those forms half-initialised, so reload instead.
            if (now && !active[c] && c === 'maps' && document.querySelector('script[type="text/plain"][data-mx-consent="maps"]')) reload = true;
        });
        if (prev && prev.c.statistics && !has('statistics')) deleteCookies(/^(_ga|_gid|_gat)/);
        if (prev && prev.c.marketing && !has('marketing')) deleteCookies(/^(_gcl|_gac|_fbp|IDE|_uet)/);
        if (reload) { location.reload(); return; }

        CATS.forEach(function (c) { if (has(c)) activate(c); });
        placeholders();
        var d = detail();
        d.initial = !!initial; // true = choice restored from the cookie on page load
        document.dispatchEvent(new CustomEvent('mx:consent', { detail: d }));
    }

    function save(c) {
        var prev = state;
        write(c);
        state = read() || { v: VERSION, c: c }; // cookies may be blocked: still honour the choice on this page
        hideBanner();
        closeSettings();
        apply(prev);
    }

    function all(v) {
        var c = {};
        CATS.forEach(function (k) { c[k] = v ? 1 : 0; });
        return c;
    }

    /* ---------- UI ---------- */

    function showBanner() { banner.hidden = false; fab.hidden = true; }
    function hideBanner() { banner.hidden = true; fab.hidden = false; }

    function openSettings() {
        lastFocus = document.activeElement;
        [].forEach.call(settings.querySelectorAll('[data-mx-cat]'), function (i) { i.checked = has(i.getAttribute('data-mx-cat')); });
        settings.hidden = false;
        var first = settings.querySelector('[data-mx-cat]');
        if (first) first.focus();
    }

    function closeSettings() {
        if (settings.hidden) return;
        settings.hidden = true;
        var t = (lastFocus && document.contains(lastFocus) && lastFocus.offsetParent !== null) ? lastFocus : fab;
        if (t && !t.hidden && t.focus) t.focus();
    }

    root.addEventListener('click', function (e) {
        var b = e.target.closest('[data-mx-cc]');
        if (!b) {
            if (e.target === settings) closeSettings();
            return;
        }
        var a = b.getAttribute('data-mx-cc');
        if (a === 'accept') save(all(1));
        else if (a === 'reject') save(all(0));
        else if (a === 'settings') openSettings();
        else if (a === 'save') {
            var c = all(0);
            [].forEach.call(settings.querySelectorAll('[data-mx-cat]'), function (i) { c[i.getAttribute('data-mx-cat')] = i.checked ? 1 : 0; });
            save(c);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (settings.hidden) return;
        if (e.key === 'Escape') { closeSettings(); return; }
        if (e.key === 'Tab') { // keep focus inside the dialog
            var f = settings.querySelectorAll('button, a[href], input:not([disabled])');
            if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    // Any link on the page to "#cookie-einstellungen" (e.g. in the Datenschutz text or footer) opens the settings.
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href$="#cookie-einstellungen"]');
        if (a) { e.preventDefault(); openSettings(); }
    });

    var api = window.mxConsent = {
        has: has,
        open: openSettings,
        grant: function (cat) {
            var c = state ? JSON.parse(JSON.stringify(state.c)) : all(0);
            c[cat] = 1;
            save(c);
        },
        // Call after adding a data-mx-consent iframe/element to the page from JS.
        refresh: function () {
            CATS.forEach(function (c) { if (has(c)) activateEmbeds(c); });
            placeholders();
        }
    };

    /* ---------- init ---------- */

    var isBot = /bot|crawl|spider|slurp|google|baidu|bing|msn|duckduck|teoma|yandex/i.test(navigator.userAgent);
    if (state) {
        hideBanner();
        apply(null, true);
    } else {
        if (!isBot) showBanner();
        placeholders();
    }
})();

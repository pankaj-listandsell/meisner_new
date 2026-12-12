{{-- Cookie consent UI, injected before </body> by App\Http\Middleware\ConsentGate. Logic: public/js/consent.js --}}
@php
    $privacyUrl = url('/datenschutz/');
    $categories = [
        'statistics' => ['Statistik', 'Google Analytics hilft uns zu verstehen, wie Besucher die Website nutzen, damit wir sie verbessern können.'],
        'marketing'  => ['Werbemessung', 'Google Tag Manager / Google Ads messen, ob unsere Werbung wirkt (z. B. Anfragen über eine Anzeige).'],
        'recaptcha'  => ['Spamschutz', 'Google reCAPTCHA schützt unsere Formulare vor Spam. Ohne Einwilligung können Formulare mit reCAPTCHA nicht abgesendet werden.'],
        'maps'       => ['Karten (Google Maps)', 'Zeigt Karten an und ergänzt Adressen in Formularen automatisch. Dabei werden Daten an Google übertragen.'],
        'video'      => ['Videos (Vimeo)', 'Eingebettete Videos von Vimeo. Dabei werden Daten an Vimeo übertragen.'],
    ];
@endphp
<style>
.mx-cc,.mx-cc *{box-sizing:border-box}
.mx-cc{font-family:'Open Sans',Arial,sans-serif;color:#2a343f;font-size:15px;line-height:1.5}
.mx-cc[hidden],.mx-cc [hidden]{display:none!important}
.mx-cc a{color:#2a343f;text-decoration:underline}
.mx-cc-banner{position:fixed;left:16px;right:16px;bottom:16px;z-index:100000;max-width:720px;margin:0 auto;background:#fff;border:1px solid #2a343f;border-radius:8px;box-shadow:0 8px 30px rgba(0,0,0,.25);padding:20px 22px}
.mx-cc-banner p{margin:0 0 14px}
.mx-cc-actions{display:flex;flex-wrap:wrap;gap:10px}
.mx-cc-btn{flex:1 1 150px;cursor:pointer;font:600 15px/1.2 Montserrat,Arial,sans-serif;padding:12px 16px;border-radius:5px;border:1px solid #2a343f;background:#fff;color:#2a343f}
.mx-cc-btn--primary{background:#cfde29;border-color:#2a343f}
.mx-cc-btn:hover{background:#2a343f;color:#fff}
.mx-cc-btn:focus-visible,.mx-cc-fab:focus-visible,.mx-cc-switch input:focus-visible+span{outline:3px solid #2a343f;outline-offset:2px}
.mx-cc-link{background:none;border:0;padding:0;font:inherit;color:#2a343f;text-decoration:underline;cursor:pointer}
.mx-cc-overlay{position:fixed;inset:0;z-index:100001;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;padding:16px}
.mx-cc-dialog{background:#fff;border-radius:8px;max-width:560px;width:100%;max-height:calc(100vh - 32px);overflow:auto;padding:24px}
.mx-cc-dialog h2{font:700 20px/1.3 Montserrat,Arial,sans-serif;margin:0 0 8px;color:#2a343f}
.mx-cc-cat{border-top:1px solid #e3e3e3;padding:12px 0}
.mx-cc-cat-head{display:flex;justify-content:space-between;align-items:center;gap:12px;font-weight:600}
.mx-cc-cat p{margin:4px 0 0;font-size:13px;color:#555}
.mx-cc-switch{position:relative;display:inline-block;width:46px;height:26px;flex:none}
.mx-cc-switch input{position:absolute;opacity:0;width:100%;height:100%;margin:0;cursor:pointer;z-index:1}
.mx-cc-switch span{position:absolute;inset:0;background:#c4c4c4;border-radius:26px;transition:.2s}
.mx-cc-switch span:before{content:"";position:absolute;width:20px;height:20px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s}
.mx-cc-switch input:checked+span{background:#2a343f}
.mx-cc-switch input:checked+span:before{transform:translateX(20px);background:#cfde29}
.mx-cc-switch input:disabled{cursor:not-allowed}
.mx-cc-switch input:disabled+span{opacity:.6}
.mx-cc-dialog .mx-cc-actions{margin-top:16px}
.mx-cc-fab{position:fixed;left:16px;bottom:16px;z-index:9998;width:44px;height:44px;border-radius:50%;border:1px solid #2a343f;background:#cfde29;color:#2a343f;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 3px 10px rgba(0,0,0,.25);padding:0}
.mx-cc-fab svg{width:24px;height:24px}
.mx-ph{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;text-align:center;background:#f2f2f2;border:1px dashed #2a343f;border-radius:6px;padding:20px;color:#2a343f;font-size:14px;line-height:1.5;width:100%}
.mx-ph button{cursor:pointer;font:600 14px/1.2 Montserrat,Arial,sans-serif;padding:10px 14px;border-radius:5px;border:1px solid #2a343f;background:#cfde29;color:#2a343f}
.mx-ph button.mx-cc-link{background:none;border:0;padding:0;font:inherit;font-size:13px;text-decoration:underline}
@media (max-width:1050px){.mx-cc-fab{bottom:86px;left:10px;width:40px;height:40px}}{{-- above .mobile_footer --}}
@media (max-width:575px){.mx-cc-banner{left:8px;right:8px;bottom:8px;padding:16px}.mx-cc-btn{flex-basis:100%}}
</style>

<div class="mx-cc" id="mx-cc"
     data-cookie="{{ $consentCookie }}" data-version="{{ $consentVersion }}"
     data-categories="{{ implode(',', array_keys($categories)) }}">

    <div class="mx-cc-banner" id="mx-cc-banner" role="region" aria-label="Cookie-Hinweis" hidden>
        <p>
            Wir nutzen Cookies und externe Dienste für Statistik, Werbemessung, Spamschutz, Karten (Google Maps) und Videos (Vimeo) – nur mit Ihrer Einwilligung.
            Sie können ablehnen und Ihre Auswahl jederzeit unter <button type="button" class="mx-cc-link" data-mx-cc="settings">Einstellungen</button> ändern.
            <a href="{{ $privacyUrl }}">Datenschutzerklärung</a>
        </p>
        <div class="mx-cc-actions">
            <button type="button" class="mx-cc-btn" data-mx-cc="reject">Ablehnen</button>
            <button type="button" class="mx-cc-btn" data-mx-cc="settings">Einstellungen</button>
            <button type="button" class="mx-cc-btn mx-cc-btn--primary" data-mx-cc="accept">Alle akzeptieren</button>
        </div>
    </div>

    <div class="mx-cc-overlay" id="mx-cc-settings" hidden>
        <div class="mx-cc-dialog" role="dialog" aria-modal="true" aria-labelledby="mx-cc-title">
            <h2 id="mx-cc-title">Cookie-Einstellungen</h2>
            <p>Wählen Sie, welche Dienste wir verwenden dürfen. Ihre Auswahl können Sie jederzeit über das Cookie-Symbol unten links ändern. <a href="{{ $privacyUrl }}">Datenschutzerklärung</a></p>

            <div class="mx-cc-cat">
                <div class="mx-cc-cat-head">
                    <span>Notwendig</span>
                    <label class="mx-cc-switch"><input type="checkbox" checked disabled aria-label="Notwendig (immer aktiv)"><span></span></label>
                </div>
                <p>Für den Betrieb der Website erforderlich (z. B. Sitzung, Sicherheit, Speicherung Ihrer Cookie-Auswahl). Immer aktiv.</p>
            </div>
            @foreach($categories as $key => [$label, $text])
                <div class="mx-cc-cat">
                    <div class="mx-cc-cat-head">
                        <label for="mx-cc-{{ $key }}">{{ $label }}</label>
                        <label class="mx-cc-switch"><input type="checkbox" id="mx-cc-{{ $key }}" data-mx-cat="{{ $key }}"><span></span></label>
                    </div>
                    <p>{{ $text }}</p>
                </div>
            @endforeach

            <div class="mx-cc-actions">
                <button type="button" class="mx-cc-btn" data-mx-cc="reject">Alle ablehnen</button>
                <button type="button" class="mx-cc-btn" data-mx-cc="save">Auswahl speichern</button>
                <button type="button" class="mx-cc-btn mx-cc-btn--primary" data-mx-cc="accept">Alle akzeptieren</button>
            </div>
        </div>
    </div>

    <button type="button" class="mx-cc-fab" id="mx-cc-fab" data-mx-cc="settings" aria-label="Cookie-Einstellungen" title="Cookie-Einstellungen" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/>
            <circle cx="8.5" cy="8.5" r="1" fill="currentColor"/><circle cx="16" cy="15.5" r="1" fill="currentColor"/>
            <circle cx="12" cy="12" r="1" fill="currentColor"/><circle cx="11" cy="17" r="1" fill="currentColor"/><circle cx="7" cy="14" r="1" fill="currentColor"/>
        </svg>
    </button>
</div>
<script src="{{ asset('js/consent.js') }}?_ver={{ @filemtime(public_path('js/consent.js')) ?: config('app.asset_version') }}"></script>

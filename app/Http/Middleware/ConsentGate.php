<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Cookie consent (DSGVO/TTDSG):
 *  - blocks third-party scripts, iframes and video files (reCAPTCHA, Google Maps, Vimeo/YouTube)
 *    in the HTML until the visitor has consented to that category (they are turned into inert
 *    data-mx-src elements that public/js/consent.js activates after consent);
 *  - injects the consent banner, settings dialog and floating settings button.
 *
 * Analytics (GA4) and GTM are not in the HTML as tags; Layout::app loads them only
 * from the consent event, see the "mx:consent" listener there.
 *
 * Must run before CompressResponse has gzipped the body (it is registered after it in
 * the Kernel's global stack, i.e. nested inside it).
 */
class ConsentGate
{
    public const COOKIE = 'mx_consent';
    public const VERSION = 1;
    public const CATEGORIES = ['statistics', 'marketing', 'recaptcha', 'maps', 'video'];

    /** host/path pattern => consent category */
    protected const SCRIPT_RULES = [
        '#^(?:https?:)?//maps\.googleapis\.com/maps/api/js#i' => 'maps',
        '#^(?:https?:)?//(?:www\.)?(?:google\.com|recaptcha\.net)/recaptcha/#i' => 'recaptcha',
        '#^(?:https?:)?//player\.vimeo\.com/api/#i' => 'video',
    ];

    protected const IFRAME_RULES = [
        '#^(?:https?:)?//(?:www\.|maps\.)?google\.[a-z.]+/maps#i' => 'maps',
        '#^(?:https?:)?//player\.vimeo\.com/#i' => 'video',
        '#^(?:https?:)?//(?:www\.)?youtube(?:-nocookie)?\.com/embed/#i' => 'video',
    ];

    /** <video src|data-src> and <source src>: video files served straight from Vimeo (…/file.mp4). */
    protected const MEDIA_RULES = [
        '#^(?:https?:)?//(?:[a-z0-9-]+\.)*(?:vimeo\.com|vimeocdn\.com)/#i' => 'video',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!$response instanceof Response || $this->skip($request, $response)) {
            return $response;
        }

        $content = $response->getContent();
        $bodyEnd = is_string($content) ? strripos($content, '</body>') : false;
        if ($bodyEnd === false) {
            return $response;
        }

        $granted = self::grantedCategories($request);
        $content = $this->gate($content, $granted);

        $bodyEnd = strripos($content, '</body>');
        $banner = view('consent.banner', [
            'consentCookie' => self::COOKIE,
            'consentVersion' => self::VERSION,
        ])->render();
        $content = substr($content, 0, $bodyEnd) . $banner . substr($content, $bodyEnd);

        return $response->setContent($content);
    }

    /** Categories the visitor's consent cookie grants (empty if none / outdated version). */
    public static function grantedCategories(Request $request): array
    {
        $raw = $request->cookies->get(self::COOKIE);
        if (!$raw) {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['v'] ?? null) !== self::VERSION || !is_array($data['c'] ?? null)) {
            return [];
        }
        return array_values(array_filter(self::CATEGORIES, fn ($c) => !empty($data['c'][$c])));
    }

    protected function skip(Request $request, Response $response): bool
    {
        if ($request->ajax() || $request->is('admin', 'admin/*', 'api/*')) {
            return true;
        }
        if ($response->headers->has('Content-Encoding') || $response->isRedirection() || $response->isServerError()) {
            return true;
        }
        $type = (string) $response->headers->get('Content-Type', 'text/html');
        return stripos($type, 'text/html') === false;
    }

    protected function gate(string $html, array $granted): string
    {
        $html = preg_replace_callback('#<script\b([^>]*)>#i', function ($m) use ($granted) {
            return $this->rewriteTag('script', $m[0], $m[1], self::SCRIPT_RULES, $granted);
        }, $html);

        $html = preg_replace_callback('#<iframe\b([^>]*)>#i', function ($m) use ($granted) {
            return $this->rewriteTag('iframe', $m[0], $m[1], self::IFRAME_RULES, $granted);
        }, $html);

        return preg_replace_callback('#<(video|source)\b([^>]*)>#i', function ($m) use ($granted) {
            return $this->rewriteTag(strtolower($m[1]), $m[0], $m[2], self::MEDIA_RULES, $granted);
        }, $html);
    }

    protected function rewriteTag(string $tag, string $full, string $attrs, array $rules, array $granted): string
    {
        // <video>/<source> may carry the URL in data-src instead of src (lazy-loaded by script.js).
        $urlAttr = in_array($tag, ['video', 'source'], true) ? '(data-src|src)' : '(src)';
        if (stripos($attrs, 'data-mx-consent') !== false
            || !preg_match('#\s' . $urlAttr . '\s*=\s*(["\'])(.*?)\2#is', $attrs, $src)) {
            return $full;
        }
        $url = html_entity_decode($src[3], ENT_QUOTES | ENT_HTML5);

        foreach ($rules as $pattern => $category) {
            if (!preg_match($pattern, $url)) {
                continue;
            }
            if (in_array($category, $granted, true)) {
                return $full;
            }
            $gated = ' data-mx-src=' . $src[2] . $src[3] . $src[2];
            if (strtolower($src[1]) === 'data-src') {
                $gated .= ' data-mx-lazy="1"'; // consent.js keeps it lazy: loads when scrolled near
            }
            $attrs = str_replace($src[0], $gated, $attrs);
            if ($tag === 'script') {
                // An unknown type keeps the browser from running it; consent.js recreates it.
                $attrs = preg_replace('#\stype\s*=\s*(["\']).*?\1#is', '', $attrs);
                return '<script type="text/plain" data-mx-consent="' . $category . '"' . $attrs . '>';
            }
            return '<' . $tag . ' data-mx-consent="' . $category . '"' . $attrs . '>';
        }

        return $full;
    }
}

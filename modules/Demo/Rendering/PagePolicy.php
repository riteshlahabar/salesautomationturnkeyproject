<?php

namespace Modules\Demo\Rendering;

/**
 * The Content-Security-Policy of a demo. It allows only the page's own style and script, by their hash,
 * so any other script does not run and nothing can be loaded or sent, wherever the page is shown.
 */
class PagePolicy
{
    public static function inPage(string $style, string $script): string
    {
        return implode('; ', [
            "default-src 'none'",
            'style-src '.self::hash($style),
            'script-src '.self::hash($script),
            "base-uri 'none'",
            "form-action 'none'",
        ]);
    }

    /** "sandbox" without "allow-same-origin" gives the page an origin of its own: no cookies, no session, no storage. */
    public static function header(string $style, string $script): string
    {
        return self::inPage($style, $script)."; frame-ancestors 'self'; sandbox allow-scripts";
    }

    private static function hash(string $code): string
    {
        return "'sha256-".base64_encode(hash('sha256', $code, true))."'";
    }
}

<?php

namespace Modules\Demo\Checks;

use DOMElement;
use Modules\Demo\Data\Finding;
use Modules\Demo\Rendering\PagePolicy;

/** The style and script load, send and store nothing, and the page itself forbids everything else. */
class CodeCheck implements DemoCheck
{
    private const NAME = 'code';

    private const SCRIPT = [
        'calls the network' => '/\b(fetch|XMLHttpRequest|WebSocket|WebTransport|EventSource|sendBeacon|RTCPeerConnection|importScripts|serviceWorker|Worker)\b/',
        'loads or runs other code' => '/\b(import|eval|Function|createElementNS)\b|(?i)setAttribute\(\s*[\'"](on|src|href)|createElement\(\s*[\'"](script|iframe|img|link|object|embed)/',
        'writes HTML' => '/\b(innerHTML|outerHTML|insertAdjacentHTML|createContextualFragment|DOMParser|srcdoc)\b|document\s*\.\s*write/',
        'uses storage or cookies' => '/\b(cookie|localStorage|sessionStorage|indexedDB|caches|cookieStore)\b/',
        'leaves the page' => '/\b(location|postMessage|opener|history)\b|\b(window|self|globalThis)\s*[.\[]|\b(parent|top|open)\s*[.(\[]/',
        'holds an address' => '#https?:|wss?:|//[a-z0-9-]+\.[a-z]#i',
    ];

    private const STYLE = '/url\s*\(|@import|@font-face|image-set|expression\s*\(|https?:|\\\\/i';

    private const METAS = [
        'viewport' => 'width=device-width, initial-scale=1',
        'robots' => 'noindex, nofollow',
        'referrer' => 'no-referrer',
    ];

    public function run(DemoFile $file): array
    {
        $findings = [];

        foreach (self::SCRIPT as $problem => $pattern) {
            if (preg_match($pattern, $file->script) !== 0) {
                $findings[] = Finding::critical(self::NAME, "The script {$problem}.");
            }
        }

        if (preg_match(self::STYLE, $file->style) !== 0) {
            $findings[] = Finding::critical(self::NAME, 'The style loads something from outside.');
        }

        return [...$findings, ...$this->metas($file)];
    }

    /** @return list<Finding> */
    private function metas(DemoFile $file): array
    {
        $found = [];

        foreach ($file->find('/html/head/meta') as $meta) {
            /** @var DOMElement $meta */
            $name = $meta->getAttribute('name') ?: $meta->getAttribute('http-equiv');
            $found[$name] = $meta->getAttribute('content');
        }

        $findings = [];

        if (($found['Content-Security-Policy'] ?? null) !== PagePolicy::inPage($file->style, $file->script)) {
            $findings[] = Finding::critical(self::NAME, 'The security policy of the page is missing or does not match its style and script.');
        }

        foreach (self::METAS as $name => $content) {
            if (($found[$name] ?? null) !== $content) {
                $findings[] = Finding::critical($name === 'viewport' ? 'mobile' : self::NAME, "The page setting \"{$name}\" is missing or wrong.");
            }
        }

        if (count($file->find('//meta')) !== count(self::METAS) + 2) {
            $findings[] = Finding::critical(self::NAME, 'The page has settings that are not allowed.');
        }

        return $findings;
    }
}

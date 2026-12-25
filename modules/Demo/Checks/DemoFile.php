<?php

namespace Modules\Demo\Checks;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Modules\Demo\Exceptions\UnreadableDemo;

/**
 * A demo's HTML, taken apart for the checks. It must be written so strictly that it is also XML:
 * then PHP and every browser see the same page, and nothing can hide in a parsing difference.
 */
final readonly class DemoFile
{
    private const DOCTYPE = '<!DOCTYPE html>';

    private function __construct(
        public string $html,
        public string $style,
        public string $script,
        private DOMXPath $xpath,
    ) {}

    public static function read(string $html): self
    {
        if (! mb_check_encoding($html, 'UTF-8') || ! str_starts_with($html, self::DOCTYPE)) {
            throw new UnreadableDemo('It does not start as an HTML page in UTF-8.');
        }

        [$rest, $style] = self::takeOut($html, 'style');
        [$rest, $script] = self::takeOut($rest, 'script');
        $rest = substr($rest, strlen(self::DOCTYPE));

        if (str_contains($rest, '<!') || str_contains($rest, '<?')) {
            throw new UnreadableDemo('It holds a comment or another part that is not allowed.');
        }

        return new self($html, $style, $script, self::parse($rest));
    }

    /** @return list<DOMNode> */
    public function find(string $path, ?DOMNode $within = null): array
    {
        return iterator_to_array($this->xpath->query($path, $within), false);
    }

    public function has(string $path, ?DOMNode $within = null): bool
    {
        return $this->xpath->query($path, $within)->length > 0;
    }

    /**
     * Everything a visitor can read or hear, with a dot for the name of the business: it may really be "Low Cost Furniture".
     *
     * @return list<array{string, DOMNode}>
     */
    public function texts(): array
    {
        $names = array_unique(array_map(fn (DOMNode $name): string => trim($name->textContent), $this->find('//*[@data-business]')));
        $nodes = $this->find('//body//text()[normalize-space()][not(ancestor::script)][not(ancestor::*[@data-business])] | //body//@aria-label | //body//@value');

        return array_map(fn (DOMNode $node): array => [trim(str_ireplace($names, '•', (string) $node->nodeValue)), $node], $nodes);
    }

    /** The part of the demo a tag or text is in, or null when it is in none. */
    public function partOf(DOMNode $node): ?string
    {
        $holder = $this->xpath->query('ancestor-or-self::*[@data-part][1]', $node)->item(0);

        return $holder instanceof DOMElement ? $holder->getAttribute('data-part') : null;
    }

    /** @return array{string, string} The HTML with an empty tag, and what was in it */
    private static function takeOut(string $html, string $tag): array
    {
        $start = strpos($html, "<{$tag}>");
        $end = strpos($html, "</{$tag}>");

        if ($start === false || $end === false || $end < $start) {
            throw new UnreadableDemo("It has no <{$tag}> of its own.");
        }

        $start += strlen("<{$tag}>");

        return [substr_replace($html, '', $start, $end - $start), substr($html, $start, $end - $start)];
    }

    private static function parse(string $xml): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $isRead = $document->loadXML($xml, LIBXML_NONET);
        $error = libxml_get_last_error();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $isRead) {
            throw new UnreadableDemo('It cannot be read'.($error === false ? '.' : ': '.trim($error->message)));
        }

        return new DOMXPath($document);
    }
}

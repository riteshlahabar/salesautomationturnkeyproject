<?php

namespace Modules\Research\Web;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/** Turns HTML into plain text and links. Text that a visitor cannot see is left out. */
class HtmlPage
{
    private const SKIPPED = ['script', 'style', 'noscript', 'template', 'svg', 'iframe', 'object', 'head', 'select'];

    private const INLINE = ['a', 'abbr', 'b', 'em', 'font', 'i', 'label', 'mark', 'small', 'span', 'strong', 'sub', 'sup', 'u'];

    private readonly DOMXPath $xpath;

    public function __construct(string $html, string $contentType)
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$this->utf8($html, $contentType), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $this->xpath = new DOMXPath($document);
    }

    public function title(): ?string
    {
        $title = $this->oneLine($this->xpath->evaluate('string(//title)'));

        return $title === '' ? null : $title;
    }

    public function text(): string
    {
        $description = $this->oneLine($this->xpath->evaluate('string(//meta[@name="description"]/@content)'));
        $body = $this->xpath->query('//body')->item(0);
        $lines = explode("\n", $description."\n".($body === null ? '' : $this->nodeText($body)));

        return implode("\n", array_filter(array_map($this->oneLine(...), $lines), fn (string $line): bool => $line !== ''));
    }

    /** @return list<string> */
    public function links(): array
    {
        $links = [];

        foreach ($this->xpath->query('//a[@href]') as $link) {
            $links[] = trim($link->getAttribute('href'));
        }

        return $links;
    }

    public function isMadeForPhones(): bool
    {
        return $this->xpath->query('//meta[@name="viewport" or @name="Viewport"]')->length > 0;
    }

    /** @return array{colour: string, css: string, sheets: list<string>} The page's own look; the sheets as they are written */
    public function style(): array
    {
        $css = '';
        $sheets = [];

        foreach ($this->xpath->query('//style') as $style) {
            $css .= $style->textContent."\n";
        }

        foreach ($this->xpath->query('//*[@style]') as $element) {
            $css .= $element->nodeName.'{'.str_replace(['{', '}'], '', $element->getAttribute('style'))."}\n";
        }

        foreach ($this->xpath->query('//link[contains(concat(" ", translate(normalize-space(@rel), "STYLEH", "styleh"), " "), " stylesheet ")][@href]') as $link) {
            $sheets[] = trim($link->getAttribute('href'));
        }

        return ['colour' => $this->xpath->evaluate('string(//meta[@name="theme-color"]/@content)'), 'css' => $css, 'sheets' => $sheets];
    }

    /** A form with two or more fields; a search box has only one. */
    public function hasForm(): bool
    {
        return $this->xpath->query('//form[count(.//input[not(@type="hidden" or @type="submit" or @type="button")] | .//textarea | .//select) > 1]')->length > 0;
    }

    private function nodeText(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return preg_replace('/\s+/u', ' ', $node->textContent) ?? '';
        }

        if (! $node instanceof DOMElement || in_array($node->tagName, self::SKIPPED, true) || $this->isHidden($node)) {
            return '';
        }

        $text = '';

        foreach ($node->childNodes as $child) {
            $text .= $this->nodeText($child);
        }

        return in_array($node->tagName, self::INLINE, true) ? $text : "\n{$text}\n";
    }

    private function isHidden(DOMElement $element): bool
    {
        $style = preg_replace('/\s+/', '', strtolower($element->getAttribute('style')));

        return $element->hasAttribute('hidden')
            || preg_match('/display:none|visibility:hidden|font-size:0(?![.\d])|opacity:0(?![.\d])/', $style) === 1;
    }

    private function utf8(string $html, string $contentType): string
    {
        preg_match('/charset=["\']?\s*([\w-]+)/i', $contentType.' '.substr($html, 0, 4096), $match);
        $encoding = strtoupper($match[1] ?? 'UTF-8');
        $known = array_map('strtoupper', mb_list_encodings());
        $text = $encoding !== 'UTF-8' && in_array($encoding, $known, true)
            ? mb_convert_encoding($html, 'UTF-8', $encoding)
            : mb_scrub($html, 'UTF-8');

        return str_replace("\0", '', $text);
    }

    private function oneLine(string $text): string
    {
        return trim(preg_replace('/[\s\p{Cc}\p{Cf}]+/u', ' ', mb_scrub($text, 'UTF-8')) ?? '');
    }
}

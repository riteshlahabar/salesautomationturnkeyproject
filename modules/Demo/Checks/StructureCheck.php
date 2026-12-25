<?php

namespace Modules\Demo\Checks;

use DOMAttr;
use DOMElement;
use Modules\Demo\Data\Finding;

/** Only known tags and attributes. None of them can load, link to or send anything. */
class StructureCheck implements DemoCheck
{
    private const NAME = 'structure';

    private const TAGS = [
        'html', 'head', 'meta', 'title', 'style', 'body', 'header', 'nav', 'main', 'section', 'footer', 'div', 'span', 'p',
        'h1', 'h2', 'h3', 'strong', 'ul', 'ol', 'li', 'button', 'form', 'label', 'input', 'select', 'option', 'textarea',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'svg', 'rect', 'script',
    ];

    private const ATTRIBUTES = [
        'id', 'class', 'lang', 'charset', 'http-equiv', 'name', 'content', 'type', 'for', 'value', 'hidden', 'required', 'disabled',
        'tabindex', 'role', 'scope', 'rows', 'maxlength', 'autocomplete', 'novalidate', 'viewBox', 'preserveAspectRatio', 'width', 'height',
    ];

    public function run(DemoFile $file): array
    {
        $findings = [];

        foreach ($file->find('//*') as $element) {
            $findings = [...$findings, ...$this->element($element, $file)];
        }

        foreach (array_count_values(array_map(fn (DOMAttr $id): string => $id->value, $file->find('//@id'))) as $id => $times) {
            if ($times > 1) {
                $findings[] = Finding::critical(self::NAME, "The id \"{$id}\" is used {$times} times.");
            }
        }

        if (count($file->find('//style')) !== 1 || count($file->find('//script')) !== 1) {
            $findings[] = Finding::critical(self::NAME, 'There must be exactly one style and one script.');
        }

        return $findings;
    }

    /** @return list<Finding> */
    private function element(DOMElement $element, DemoFile $file): array
    {
        if (! in_array($element->nodeName, self::TAGS, true) || $element->namespaceURI !== null) {
            return [Finding::critical(self::NAME, "The tag <{$element->nodeName}> is not allowed.", $file->partOf($element))];
        }

        $findings = [];

        foreach ($element->attributes as $attribute) {
            if (! in_array($attribute->nodeName, self::ATTRIBUTES, true) && preg_match('/^(data|aria)-[a-z-]+$/D', $attribute->nodeName) !== 1) {
                $findings[] = Finding::critical(self::NAME, "The attribute \"{$attribute->nodeName}\" is not allowed.", $file->partOf($element));
            }
        }

        return $findings;
    }
}

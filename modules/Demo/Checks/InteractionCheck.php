<?php

namespace Modules\Demo\Checks;

use DOMElement;
use Modules\Demo\Data\Finding;

/** Every menu entry and button does something, every screen can be reached and every form can be filled in. */
class InteractionCheck implements DemoCheck
{
    /** What the page's script can do, and what the button needs around it. */
    private const ACTIONS = [
        'menu' => '//nav[@id="menu"]',
        'next-status' => 'ancestor::tr//*[@data-status]',
        'send' => 'ancestor::form[.//*[@data-field]]//*[@data-done]',
        'choose' => 'ancestor::*[@data-kind="cards"]//*[@data-count]',
        'step' => 'ancestor::*[@data-kind="workflow"]//*[@data-step]//*[@data-result]',
    ];

    public function run(DemoFile $file): array
    {
        return [...$this->navigation($file), ...$this->buttons($file), ...$this->forms($file)];
    }

    /** @return list<Finding> */
    private function navigation(DemoFile $file): array
    {
        $findings = [];
        $screens = $this->ids($file, '//section[@data-screen]', 'id');
        $inMenu = $this->ids($file, '//nav//button[@data-go]', 'data-go');

        foreach (array_diff($screens, $inMenu) as $screen) {
            $findings[] = Finding::critical('navigation', "The screen \"{$screen}\" is not in the menu.");
        }

        foreach ($file->find('//*[@data-go]') as $button) {
            /** @var DOMElement $button */
            if ($button->nodeName !== 'button' || ! in_array($button->getAttribute('data-go'), $screens, true)) {
                $findings[] = Finding::critical('navigation', "\"{$this->name($button)}\" leads nowhere.", $file->partOf($button));
            }
        }

        if (count($file->find('//section[@data-screen][not(@hidden)]')) !== 1) {
            $findings[] = Finding::critical('navigation', 'Exactly one screen must be open at the start.');
        }

        return $findings;
    }

    /** @return list<Finding> */
    private function buttons(DemoFile $file): array
    {
        $findings = [];

        foreach ($file->find('//button[not(@data-go)]') as $button) {
            /** @var DOMElement $button */
            $needs = self::ACTIONS[$button->getAttribute('data-do')] ?? null;

            if ($needs === null || ! $file->has($needs, $button)) {
                $findings[] = Finding::critical('buttons', "The button \"{$this->name($button)}\" does nothing.", $file->partOf($button));
            }
        }

        foreach ($file->find('//button[not(@type="button")]') as $button) {
            $findings[] = Finding::critical('buttons', 'A button would send the page away.', $file->partOf($button));
        }

        return $findings;
    }

    /** @return list<Finding> */
    private function forms(DemoFile $file): array
    {
        $findings = [];
        $labelled = $this->ids($file, '//label[normalize-space()]', 'for');
        $tables = $this->ids($file, '//*[@data-kind="table"]', 'id');

        foreach ($file->find('//input | //select | //textarea') as $input) {
            /** @var DOMElement $input */
            if (! in_array($input->getAttribute('id'), $labelled, true)) {
                $findings[] = Finding::critical('forms', 'A field has no label.', $file->partOf($input));
            }
        }

        foreach ($file->find('//form') as $form) {
            /** @var DOMElement $form */
            $part = $file->partOf($form);

            if (! $file->has('.//button[@data-do="send"]', $form)) {
                $findings[] = Finding::critical('forms', 'A form has no button to send it.', $part);
            }

            if ($form->hasAttribute('data-adds-to') && ! in_array($form->getAttribute('data-adds-to'), $tables, true)) {
                $findings[] = Finding::critical('forms', 'A form adds its entry to a table that is not there.', $part);
            }

            if ($file->has('.//*[@data-field][not(.//*[@data-error])]', $form)) {
                $findings[] = Finding::critical('forms', 'A field cannot show what is wrong with it.', $part);
            }
        }

        return $findings;
    }

    /** @return list<string> */
    private function ids(DemoFile $file, string $path, string $attribute): array
    {
        return array_map(fn (DOMElement $element): string => $element->getAttribute($attribute), $file->find($path));
    }

    private function name(DOMElement $element): string
    {
        return trim($element->textContent);
    }
}

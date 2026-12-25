<?php

namespace Modules\Demo\Checks;

use DOMElement;
use Modules\Demo\Content\SpecParts;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Data\Finding;

/** The demo shows nothing that no module of the solution, main or optional, would deliver. */
class ScopeCheck implements DemoCheck
{
    private const NAME = 'scope';

    /** Features that are work or an outside service of their own. Each is allowed when the words of a module name it too. */
    private const FEATURES = [
        'a mobile app' => '/\b(mobile|android|ios|iphone) apps?\b|\b(app|play) store\b/iu',
        'AI' => '/(?-i:\bAI\b)|\bartificial intelligence\b|\bmachine learning\b|\bchat ?bots?\b/iu',
        'WhatsApp' => '/\bwhats ?app\b/iu',
        'SMS' => '/\bsms\b/iu',
        'online payment' => '/\bpay(ments?|ing)? (by|with|via|through) upi\b|\bpayment gateway\b|\bonline payments?\b|\bpay online\b|\b(razorpay|paytm|phonepe|google pay|net ?banking)\b/iu',
        'location tracking' => '/\bgps\b|\blive (location|tracking|map)\b|\bgeo-?fenc\w*/iu',
        'fingerprint or face recognition' => '/\bbiometrics?\b|\bfingerprints?\b|\bface recognition\b/iu',
        'barcodes' => '/\bbar ?codes?\b|\bqr codes?\b|\brfid\b/iu',
        'accounting software' => '/\b(tally|quickbooks|zoho)\b/iu',
        'tax documents' => '/\be-?invoic\w*|\be-?way bills?\b|\bgst (returns?|filing)\b/iu',
        'video calls' => '/\bvideo (calls?|consultations?|meetings?)\b/iu',
        'payroll' => '/\bpayroll\b|\bsalary slips?\b/iu',
        'a loyalty programme' => '/\bloyalty (points?|programme|program|cards?)\b|\breward points?\b|\bcashback\b/iu',
        'marketing messages' => '/\bnewsletters?\b|\bbulk (emails?|messages?)\b|\b(email|marketing) campaigns?\b/iu',
        'several languages' => '/\bmulti-?lingual\b|\b(multiple|several|many) languages\b/iu',
    ];

    public function __construct(private readonly DemoSpec $spec) {}

    public function run(DemoFile $file): array
    {
        return [...$this->extraParts($file), ...$this->extraFeatures($file)];
    }

    /** @return list<Finding> */
    private function extraParts(DemoFile $file): array
    {
        $findings = [];
        $places = [
            ['screen', '//section[@data-screen!="start"]', 'data-screen', SpecParts::screens($this->spec)],
            ['workflow', '//*[@data-kind="workflow"]', 'id', SpecParts::workflows($this->spec)],
            ['simulated feature', '//*[@data-feature]', 'data-feature', SpecParts::features($this->spec)],
        ];

        foreach ($places as [$kind, $path, $attribute, $known]) {
            foreach ($file->find($path) as $element) {
                /** @var DOMElement $element */
                if (! isset($known[$element->getAttribute($attribute)])) {
                    $findings[] = Finding::critical(self::NAME, "The {$kind} \"{$element->getAttribute($attribute)}\" is not in the design.");
                }
            }
        }

        return $findings;
    }

    /** @return list<Finding> */
    private function extraFeatures(DemoFile $file): array
    {
        if ($this->spec->scope === []) {
            return [];
        }

        $findings = [];
        $delivered = implode("\n", $this->spec->scope);
        $designed = $this->design();
        $texts = $file->texts();

        foreach (self::FEATURES as $feature => $pattern) {
            if (preg_match($pattern, $delivered) === 1) {
                continue;
            }

            foreach ($texts as [$text, $node]) {
                // A word alone is a value, such as "WhatsApp" as the source of an enquiry.
                if (preg_match($pattern, $text, $match) !== 1 || $match[0] === $text) {
                    continue;
                }

                // The design asks for it, so the AI cannot leave it out: a person has to look at the solution.
                $findings[] = preg_match($pattern, $designed) === 1
                    ? Finding::warning(self::NAME, "The demo shows {$feature}, but no module of the solution names it.")
                    : Finding::critical(self::NAME, "The text shows {$feature}, which is not part of the solution: \"{$match[0]}\".", $file->partOf($node));
            }
        }

        return array_values(array_unique($findings, SORT_REGULAR));
    }

    private function design(): string
    {
        $words = [$this->spec->title, $this->spec->summary, $this->spec->screens, $this->spec->workflows, $this->spec->simulated];
        $all = [];
        array_walk_recursive($words, function (string $text) use (&$all): void {
            $all[] = $text;
        });

        return implode("\n", $all);
    }
}

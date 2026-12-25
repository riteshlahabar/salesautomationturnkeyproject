<?php

namespace Tests\Feature\Demo;

use Modules\Demo\Content\ContentTidy;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Data\Finding;
use Modules\Demo\Design\Design;
use Modules\Demo\Design\SolutionKind;
use Modules\Demo\Design\Style;
use Modules\Demo\Design\Trade;
use Modules\Demo\Rendering\DemoRenderer;
use Modules\Demo\Services\DemoChecker;
use Modules\Shared\Support\Colour;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** QA-010 and QA-011: the quality of the words, money, scope and promises. */
class DemoWordsTest extends TestCase
{
    private const CRITICAL = true;

    private const WARNING = false;

    private const SCOPE = ['Order management. Staff enter and follow every order. WhatsApp', 'Payments. Customers pay by UPI.', 'Festival offers. Sends SMS offers.'];

    #[DataProvider('texts')]
    public function test_what_a_text_may_not_say(string $text, string $check, bool $severity): void
    {
        $this->assertSame([[$check, $severity, 'S1']], $this->findingsFor($text), $text);
    }

    /** @return list<array{string, string, bool}> */
    public static function texts(): array
    {
        return [
            // Unfinished, cut off, twice
            ['Hello [customer name]', 'content', self::CRITICAL], ['Your text here', 'content', self::CRITICAL], ['undefined', 'content', self::CRITICAL],
            ['Due on DD/MM/YYYY', 'content', self::CRITICAL], ['Order XXX', 'content', self::CRITICAL], ['Hello <name>', 'content', self::CRITICAL],
            ['Every order that comes in from the shop...', 'content', self::CRITICAL], ['See more…', 'content', self::WARNING],
            ['Orders of milk and', 'content', self::WARNING], ['Orders, milk,', 'content', self::WARNING], ['See the the orders', 'content', self::WARNING],
            ['Product 1', 'content', self::WARNING],
            // Dates
            ['Due on 26-12-2026', 'content', self::WARNING], ['Due on 5/1/2026', 'content', self::WARNING], ['Due on 26 Dec 2026', 'content', self::WARNING],
            ['Due on December 26, 2026', 'content', self::WARNING], ['Due on 12/26/2026', 'content', self::CRITICAL], ['Due on 31/02/2026', 'content', self::CRITICAL],
            // The name of the business
            ['Welcome to Asha Diary', 'branding', self::CRITICAL], ['Ask Asha Dary today', 'branding', self::CRITICAL], ['The AshaDiry team', 'branding', self::CRITICAL],
            ['Welcome to Ravi Sweets', 'branding', self::WARNING],
            // Money
            ['Get 20% off', 'wording', self::CRITICAL], ['Total in Rs.', 'wording', self::CRITICAL], ['Total (INR)', 'wording', self::CRITICAL],
            // Scope
            ['Book it in the Android app', 'scope', self::CRITICAL], ['Ask our chatbot', 'scope', self::CRITICAL], ['Follow the van by GPS', 'scope', self::CRITICAL],
            ['Send it to Tally', 'scope', self::CRITICAL], ['Scan the QR code', 'scope', self::CRITICAL], ['Collect loyalty points', 'scope', self::CRITICAL],
            // Promises
            ['We guarantee it.', 'promises', self::CRITICAL], ['Increase your sales by 30%', 'promises', self::CRITICAL], ['Get 40% more orders', 'promises', self::CRITICAL],
            ['Double your sales', 'promises', self::CRITICAL], ['With 24x7 support', 'promises', self::CRITICAL], ['Free of charge', 'promises', self::CRITICAL],
            ['The app is ready in 7 days', 'promises', self::CRITICAL], ['The system is live', 'promises', self::CRITICAL], ['Already connected to your shop', 'promises', self::CRITICAL],
            ['Comes with a guarantee', 'promises', self::WARNING], ['The best dairy in India', 'promises', self::WARNING],
        ];
    }

    #[DataProvider('harmless')]
    public function test_normal_words_pass(string $text): void
    {
        $this->assertSame([], $this->findingsFor($text), $text);
    }

    /** @return list<array{string}> */
    public static function harmless(): array
    {
        return array_map(fn (string $text): array => [$text], [
            'Due on 26/12/2026 at 06:30 PM', 'Assigned to', 'Class A', 'Vitamin A', '100% cotton', 'Open 24x7', 'WhatsApp message to the customer',
            'Paid by UPI', 'An SMS offer', "Asha Dairy's orders", 'Orders of Asha Dairy in Pune', 'Asha P.', 'Welcome to the orders', 'Delivered within 2 days',
            'You may order 12 litres', 'Half the milk goes to hotels', 'Reduce stock', 'Paid', 'Email', 'Tally', '5 hrs', 'Discount approval', 'Free slots today',
        ]);
    }

    public function test_money_without_a_sign_is_found_in_tables_and_figures(): void
    {
        $answer = DemoContent::answer();
        $answer['screens'][1]['blocks'][0]['columns'][2] = 'Bill amount';
        $this->assertSame([], $this->findings($answer));

        $answer['screens'][0]['blocks'][0]['items'][0] = ['label' => 'Revenue today', 'value' => '12,500'];
        $answer['screens'][1]['blocks'][0]['rows'][0]['cells'][2] = '1,250.00';

        $this->assertSame([['wording', true, 'S2'], ['wording', true, 'S1']], $this->findings($answer));
    }

    public function test_the_page_must_be_for_this_business(): void
    {
        $html = $this->page(DemoContent::answer());

        $findings = (new DemoChecker)->check($html, DemoContent::spec(), 'Ravi Sweets')->critical();

        $this->assertSame([['branding', null]], array_map(fn (Finding $finding): array => [$finding->check, $finding->part], $findings));
    }

    public function test_a_short_name_or_a_company_form_is_not_a_mistake(): void
    {
        $answer = DemoContent::answer();
        $answer['welcome'] = 'Asha Dairy takes orders from Ashok and Usha.';

        foreach (['Asha', 'Asha Dairy Pvt. Ltd.', 'ASHA DAIRY'] as $name) {
            $this->assertSame([], (new DemoChecker)->check($this->page($answer, $name), DemoContent::spec(), $name)->findings, $name);
        }
    }

    public function test_an_extra_screen_or_workflow_is_out_of_scope(): void
    {
        $spec = DemoContent::spec();
        $smaller = new DemoSpec(7, 1, 'x', 'x', array_slice($spec->screens, 0, 2), [], [$spec->simulated[0]]);

        $findings = (new DemoChecker)->check($this->page(DemoContent::answer()), $smaller)->critical();

        $this->assertSame(['scope', 'scope', 'scope'], array_map(fn (Finding $finding): string => $finding->check, $findings));
    }

    public function test_a_feature_that_only_the_design_names_is_for_a_person_to_look_at(): void
    {
        // The design has "Payment by UPI" and "WhatsApp messages", but these modules do not.
        $findings = $this->findings(DemoContent::answer(), scope: ['Order management. Staff enter every order.']);

        $this->assertSame([['scope', false, null], ['scope', false, null]], $findings);
        $this->assertSame([], $this->findings(DemoContent::answer(), scope: []));
    }

    /** @return list<array{string, bool, string|null}> */
    private function findingsFor(string $text): array
    {
        $answer = DemoContent::answer();
        $answer['screens'][0]['blocks'][2]['text'] = $text;

        return $this->findings($answer);
    }

    /**
     * @param  array<string, mixed>  $answer
     * @param  list<string>  $scope
     * @return list<array{string, bool, string|null}> Check, critical or not, part
     */
    private function findings(array $answer, array $scope = self::SCOPE): array
    {
        $spec = new DemoSpec(...[...get_object_vars(DemoContent::spec()), 'scope' => $scope]);
        $findings = (new DemoChecker)->check($this->page($answer), $spec, 'Asha Dairy')->findings;

        return array_map(fn (Finding $finding): array => [$finding->check, $finding->severity->value === 'critical', $finding->part], $findings);
    }

    /** @param  array<string, mixed>  $answer */
    private function page(array $answer, string $name = 'Asha Dairy'): string
    {
        $content = $this->app->make(ContentTidy::class)->tidy($answer, DemoContent::spec());
        $design = new Design(Style::Studio, Colour::parse('#ffd500'), Colour::parse('#003049'), true, Trade::Food, SolutionKind::Shopfront);

        return $this->app->make(DemoRenderer::class)->render($name, $content, $design);
    }
}

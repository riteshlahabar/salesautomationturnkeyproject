<?php

namespace Tests\Feature\FullFlow;

use Modules\Proposal\Services\ConfidentialText;
use Modules\Solution\Services\ClientName;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Names cannot be changed in a proposal, so a name that Solution lets through must pass the check of Proposal. */
class ClientNamesTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function names(): array
    {
        return [
            'database' => ['Customer database for the dairy', 'Customer records for the dairy'],
            'api' => ['Tally API connection', 'Tally connection'],
            'api in brackets' => ['WhatsApp messages (API)', 'WhatsApp messages'],
            'api first' => ['API for payments', 'For payments'],
            'back end' => ['Backend and front-end', 'System and screens'],
            'margin' => ['Margin report', 'Profit report'],
            'project cost' => ['Project cost tracking', 'Project expenses tracking'],
            'cost of' => ['Cost of development', 'Expenses of development'],
            'cost price' => ['Cost price list', 'Purchase rate list'],
            'technical design' => ['System design with PHP', 'Planning with'],
            'nothing left' => ['API', ''],
            'money' => ['Offers for Rs 500', ''],
            'our own margin' => ['Our margin of 40%', ''],
            'normal' => ['iOS app for orders', 'iOS app for orders'],
            'other language' => ['ग्राहक सूची', 'ग्राहक सूची'],
        ];
    }

    #[DataProvider('names')]
    public function test_a_name_that_is_let_through_can_be_sent(string $name, string $expected): void
    {
        $clean = app(ClientName::class)->clean($name, 150);

        $this->assertSame($expected, $clean);
        $this->assertNull(app(ConfidentialText::class)->firstIn($clean));
    }
}

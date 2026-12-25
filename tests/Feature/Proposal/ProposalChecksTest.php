<?php

namespace Tests\Feature\Proposal;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Proposal\Actions\EditProposal;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Services\ProposalChecker;
use PHPUnit\Framework\Attributes\DataProvider;

class ProposalChecksTest extends ProposalTestCase
{
    public function test_a_good_proposal_passes_every_check(): void
    {
        $results = app(ProposalChecker::class)->run($this->written());

        $this->assertCount(4, $results);
        $this->assertSame([], array_merge(...array_column($results, 'problems')));
    }

    /** @param  array<string, mixed>  $changes */
    #[DataProvider('wrongTexts')]
    public function test_a_wrong_text_is_found(array $changes, string $problem): void
    {
        $this->written();
        $version = $this->edited($changes);

        $this->assertSame(VersionStatus::Waiting, $version->status);
        $this->assertProblem($problem, $version);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function wrongTexts(): array
    {
        return [
            'a price' => [['solution' => 'You pay only ₹50,000 for it.'], 'speaks about money'],
            'a discount' => [['next_steps' => ['Ask for a discount.']], 'speaks about money'],
            'an extra as included' => [['benefits' => ['Festival offers bring people back.']], 'promises "Festival offers"'],
            'our cost' => [['solution' => 'Our cost is low.'], 'must not read this: "Our cost is low."'],
            'our margin' => [['benefits' => ['The margin is 40 percent.']], 'must not read this'],
            'our hours' => [['timeline' => ['It takes 150 developer hours.']], 'must not read this'],
            'the minimum price' => [['solution' => 'This is near the minimum price.'], 'must not read this'],
            'a database' => [['solution' => 'All orders are in one PostgreSQL database.'], 'must not read this'],
            'an api' => [['benefits' => ['It has a REST API.']], 'must not read this'],
            'technical design' => [['timeline' => ['Agree the system architecture.']], 'must not read this'],
            'a figure in a benefit' => [['benefits' => ['You save 30% of your time.']], 'has the number 30'],
            'no benefits' => [['benefits' => ['']], '"Benefits" is empty'],
            'no solution' => [['solution' => ' '], '"Recommended solution" is empty'],
        ];
    }

    public function test_a_claim_about_the_business_needs_its_research(): void
    {
        $guess = $this->claim('Perhaps they want an app.', 'assumption');
        $this->written();
        $fact = "C{$this->claim->id}";
        $cases = [
            [['C999999'], 'You won a prize.', 'is not backed by the research'],
            [["C{$guess->id}"], 'You want an app.', 'is not backed by the research'],
            [[$fact], 'You bring milk to 5,000 homes.', 'has the number 5000'],
            [['U'], 'You have 12 shops.', 'has the number 12'],
        ];

        foreach ($cases as [$basis, $text, $problem]) {
            $this->assertProblem($problem, $this->edited(['statements' => [$this->statement('understanding', $text, $basis)]]));
        }
    }

    public function test_an_inference_is_never_shown_as_a_fact(): void
    {
        $this->written();
        $version = $this->edited(['statements' => [
            $this->statement('understanding', 'You sell to families.', ["C{$this->claim->id}", "C{$this->inference->id}"]),
            $this->statement('offer', 'You bring milk home.', ["C{$this->claim->id}"]),
            $this->statement('opportunity', 'An order book on the phone would help you.', ["C{$this->claim->id}"]),
        ]]);

        $this->assertStringStartsWith('As we understand it: You sell to families.', $version->fields['personalized_message']);
        $this->assertSame('You bring milk home.', $version->fields['answers']['offer']);
        $this->assertSame('As we understand it: An order book on the phone would help you.', $version->fields['opportunity']);
        $this->assertSame([], app(ProposalChecker::class)->problems($version));

        DB::table('research_claims')->update(['kind' => 'inference']);
        $this->assertProblem('is shown as a fact, but the research only infers it', $version);
    }

    public function test_texts_the_portal_would_refuse_are_found_before_sending(): void
    {
        $this->written();
        $long = array_fill(0, 4, $this->statement('opportunity', str_repeat('Orders by phone. ', 20), ["C{$this->claim->id}"]));
        $this->assertProblem('the portal takes at most 1000', $this->edited(['statements' => $long]));

        $this->business->update(['contact_person' => str_repeat('a', 121)]);
        $version = $this->newest();
        $this->assertProblem('The details of the business have changed.', $version);
    }

    public function test_a_long_list_of_modules_still_fits(): void
    {
        $modules = array_map(fn (int $number): array => $this->module([
            'name' => "Part {$number} of the system", 'description' => str_repeat('Staff do this. ', 30),
        ]), range(1, 12));
        $lines = array_fill(0, 5, '');
        $line = fn (int $key): string => 'Line '.chr(65 + $key).' '.str_repeat('word ', 34);
        $this->ai->willAnswer('proposal', $this->texts(['benefits' => array_map($line, array_keys($lines)), 'timeline' => array_map($line, array_keys($lines))]));
        $this->makeDemo($this->solutionWithExtra(['modules' => $modules]));

        $version = $this->newest();
        $this->assertLessThanOrEqual(5000, mb_strlen($version->fields['personalized_message']));
        $this->assertStringContainsString('- Part 12 of the system', $version->fields['personalized_message']);
        $this->assertSame([], app(ProposalChecker::class)->problems($version));
    }

    public function test_a_changed_demo_file_is_found(): void
    {
        $version = $this->written();
        Storage::disk('local')->append($version->demoVersion->file_path, 'x');

        $this->assertProblem('The file of the demo is missing or was changed.', $version);
    }

    /** @param  array<string, mixed>  $changes */
    private function edited(array $changes): ProposalVersion
    {
        return app(EditProposal::class)->handle($this->newest()->id, $this->texts($changes));
    }

    private function assertProblem(string $text, ProposalVersion $version): void
    {
        $this->assertStringContainsString($text, implode("\n", app(ProposalChecker::class)->problems($version->fresh())));
    }
}

<?php

namespace Tests\Feature\Proposal;

use Closure;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Audit\Models\AuditLog;
use Modules\Demo\Actions\StartDemo;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Research\Models\ResearchClaim;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Actions\OverridePrice;
use Modules\Solution\Models\Solution;
use Tests\Feature\Demo\DemoContent;
use Tests\Feature\Solution\SolutionTestCase;

/** Goes the real way: solution with a price, tested demo, then the proposal. Only the AI and the portal are not real. */
abstract class ProposalTestCase extends SolutionTestCase
{
    protected const string PORTAL = 'https://portal.test/api/v1/proposals';

    protected const string LINK = 'https://portal.test/35/asha-dairy';

    protected ResearchClaim $inference;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Http::preventStrayRequests();
        config(['intentscore.url' => 'https://portal.test', 'intentscore.token' => 'secret-test-token']);
        $this->minimumPrice('CRM / ERP', 50_000);
        $this->inference = $this->claim('Customers seem to be families.', 'inference');
    }

    protected function claim(string $statement, string $kind = 'verified_fact', string $topic = 'customer_segments'): ResearchClaim
    {
        return $this->dossier->claims()->create([
            'section' => 'overview', 'topic' => $topic, 'statement' => $statement, 'kind' => $kind, 'confidence' => 'medium',
        ]);
    }

    /** @param  array<string, mixed>  $changes */
    protected function solutionWithExtra(array $changes = []): Solution
    {
        return $this->solve([
            'optional_modules' => [$this->optionalModule()],
            'demo' => [
                'title' => 'Asha Dairy orders',
                'summary' => 'See all orders.',
                'screens' => DemoContent::spec()->screens,
                'workflows' => DemoContent::spec()->workflows,
                'simulated' => DemoContent::spec()->simulated,
            ],
            ...$changes,
        ]);
    }

    protected function makeDemo(Solution $solution, bool $newRound = false): void
    {
        $this->ai->willAnswer('demo', DemoContent::answer());
        app(StartDemo::class)->handle($solution->id, $newRound);
    }

    /** @param  array<string, mixed>  $changes  In the texts of the AI */
    protected function written(array $changes = []): ProposalVersion
    {
        $this->ai->willAnswer('proposal', $this->texts($changes));
        $this->makeDemo($this->solutionWithExtra());

        return $this->newest();
    }

    protected function newest(): ProposalVersion
    {
        return Proposal::query()->sole()->latestVersion;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function texts(array $changes = []): array
    {
        return [
            'statements' => [
                $this->statement('understanding', 'You bring milk to 1,200 homes.', ["C{$this->claim->id}"]),
                $this->statement('understanding', 'Families are your main customers.', ["C{$this->inference->id}"]),
                $this->statement('digital_check', 'We found no way to order online.', ["C{$this->claim->id}"]),
                $this->statement('opportunity', 'Orders without a paper book save your staff time.', ["C{$this->claim->id}"]),
                $this->statement('serve', 'Families in Pune.', ["C{$this->inference->id}", 'U']),
            ],
            'solution' => 'One place for all orders fits the way your team already works.',
            'benefits' => ['Fewer orders can get lost.', 'Your staff can find each order at once.'],
            'timeline' => ['Agree the final scope.', 'Build and try it together.', 'Go live.'],
            'next_steps' => ['Try the demo.', 'Choose a day for a meeting.'],
            ...$changes,
        ];
    }

    /**
     * @param  list<string>  $basis
     * @return array{section: string, text: string, basis: list<string>}
     */
    protected function statement(string $section, string $text, array $basis): array
    {
        return ['section' => $section, 'text' => $text, 'basis' => $basis];
    }

    protected function signInWith(Menu ...$menus): User
    {
        $this->actingAs($user = User::factory()->withMenus(...$menus)->create());

        return $user;
    }

    protected function overridePrice(int $rupees): void
    {
        $administrator = User::factory()->superAdministrator()->create();
        app(OverridePrice::class)->handle($administrator, $this->solution()->id, $rupees * 100, 'Agreed');
    }

    protected function portalAnswers(int $status = 201): void
    {
        Http::fake([self::PORTAL => Http::response(['data' => [
            'id' => 37, 'external_id' => 'proposal-'.Proposal::query()->sole()->id, 'reference' => 'TK-0035', 'url' => self::LINK,
        ]], $status)]);
    }

    protected function assertRefused(string $message, Closure $step): void
    {
        try {
            $step();
            $this->fail('It was not refused.');
        } catch (ActionRefused $refused) {
            $this->assertStringContainsString($message, $refused->getMessage());
        }
    }

    /** @return list<array{string, array<string, mixed>|null}> Action and new values of the proposal's audit entries, oldest first */
    protected function audit(): array
    {
        return AuditLog::query()->where('record_type', 'Proposal')->orderBy('id')->get()
            ->map(fn (AuditLog $entry): array => [$entry->action->value, $entry->new_values])
            ->all();
    }
}

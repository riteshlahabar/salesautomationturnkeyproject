<?php

namespace Modules\Demo\Filament\Resources\Demos\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Modules\Demo\Actions\RequestDemo;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Filament\Resources\Demos\DemoResource;
use Modules\Demo\Models\Demo;
use Modules\Demo\Repositories\DemoRepository;
use Modules\Shared\Exceptions\ActionRefused;

/** One demo: its status, its versions with their tests, and a preview. Read only, apart from making it again. */
class ViewDemo extends Page
{
    protected static string $resource = DemoResource::class;

    protected static ?string $breadcrumb = 'View';

    protected string $view = 'demo::admin.view-demo';

    #[Locked]
    public int $demoId;

    /** The version a person picked for the preview; without one it is the newest. */
    #[Locked]
    public ?int $picked = null;

    public function mount(int|string $demo): void
    {
        // Before the lookup, so nobody without the menu learns which demos exist.
        static::authorizeResourceAccess();

        $id = filter_var($demo, FILTER_VALIDATE_INT);
        abort_if($id === false || ! Demo::query()->whereKey($id)->exists(), 404);

        $this->demoId = $id;
    }

    public function getTitle(): string
    {
        return $this->demo()->business->business_name;
    }

    public function getSubheading(): ?string
    {
        return $this->demo()->solution?->title;
    }

    public function preview(int $version): void
    {
        $this->picked = $version;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $demo = app(DemoRepository::class)->report($this->demoId);
        $withPage = $demo->versions->whereNotNull('file_path');

        return [
            'demo' => $demo,
            'shown' => $withPage->firstWhere('version', $this->picked) ?? $withPage->first(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->startAction('continue', fn (DemoStatus $status): bool => $status === DemoStatus::Failed, newRound: false)
                ->label('Continue')
                ->modalDescription('This uses the paid Claude API, so it costs money. Answers that are already saved are not paid for again.'),
            $this->startAction('new_demo', fn (DemoStatus $status): bool => $status->isFinished(), newRound: true)
                ->label('Make a new demo')
                ->modalDescription('This makes a new version from the solution as it is now and uses the paid Claude API, so it costs money. The old versions stay.'),
        ];
    }

    /**
     * @param  callable(DemoStatus): bool  $isPossible
     */
    private function startAction(string $name, callable $isPossible, bool $newRound): Action
    {
        return Action::make($name)
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize(fn (): bool => Gate::allows('create', Demo::class))
            ->visible(fn (): bool => $isPossible($this->demo()->status))
            ->requiresConfirmation()
            ->action(function (RequestDemo $request) use ($newRound): void {
                try {
                    $request->handle($this->demoId, $newRound);
                    $this->picked = null;
                    Notification::make()->title('The demo is in the queue.')->success()->send();
                } catch (ActionRefused $refused) {
                    Notification::make()->title($refused->getMessage())->danger()->persistent()->send();
                }
            });
    }

    private function demo(): Demo
    {
        return Demo::query()->findOrFail($this->demoId);
    }
}

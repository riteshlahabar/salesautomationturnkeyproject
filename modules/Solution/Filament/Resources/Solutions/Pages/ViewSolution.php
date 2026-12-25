<?php

namespace Modules\Solution\Filament\Resources\Solutions\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Locked;
use Modules\Solution\Filament\Resources\Solutions\SolutionActions;
use Modules\Solution\Filament\Resources\Solutions\SolutionResource;
use Modules\Solution\Models\Solution;
use Modules\Solution\Services\SolutionReporter;

/** One version of a solution. Only the id is kept in the page, so no cost reaches the browser of a user without the right. */
class ViewSolution extends Page
{
    protected static string $resource = SolutionResource::class;

    protected static ?string $breadcrumb = 'View';

    protected string $view = 'solution::view-solution';

    #[Locked]
    public int $solutionId;

    public function mount(int|string $solution): void
    {
        // Before the lookup, so nobody without the menu learns which solutions exist.
        static::authorizeResourceAccess();

        $id = filter_var($solution, FILTER_VALIDATE_INT);
        abort_if($id === false || ! Solution::query()->whereKey($id)->exists(), 404);

        $this->solutionId = $id;
    }

    public function getTitle(): string
    {
        return Solution::query()->findOrFail($this->solutionId)->displayTitle();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['report' => app(SolutionReporter::class)->forUser(Filament::auth()->user(), $this->solutionId)];
    }

    protected function getHeaderActions(): array
    {
        return SolutionActions::make($this->solutionId);
    }
}

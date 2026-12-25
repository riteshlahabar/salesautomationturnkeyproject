<?php

namespace Modules\Dashboard\Services;

use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Filament\Pages\ProposalEngagement;

/** Addresses of screens, or null when the user may not open the screen or it is not built. */
class Links
{
    public function __construct(private readonly DashboardAccess $access) {}

    /** @param  string|null  $status  Only for lists that have a status filter */
    public function list(Area $area, ?string $status = null): ?string
    {
        return $this->screen($area, "{$area->value}.index", $status === null ? [] : $this->statusFilter($status));
    }

    public function uploads(): ?string
    {
        return $this->screen(Area::Businesses, 'uploads.index');
    }

    public function uploadRows(int $uploadId, string $status): ?string
    {
        return $this->screen(Area::Businesses, 'uploads.rows', ['record' => $uploadId, ...$this->statusFilter($status)]);
    }

    public function research(int $businessId): ?string
    {
        return $this->screen(Area::Research, 'research.view', ['business' => $businessId]);
    }

    /** The proposal itself, with its buttons. */
    public function proposal(int $proposalId): ?string
    {
        return $this->screen(Area::Proposals, 'proposals.view', ['record' => $proposalId]);
    }

    public function engagement(int $proposalId): ?string
    {
        return $this->access->allows(Area::Proposals) ? ProposalEngagement::getUrl(['proposal' => $proposalId]) : null;
    }

    /** @param  array<string, mixed>  $parameters */
    private function screen(Area $area, string $page, array $parameters = []): ?string
    {
        $route = "filament.admin.resources.{$page}";

        return $this->access->allows($area) && Route::has($route) ? route($route, $parameters) : null;
    }

    /** @return array<string, mixed> */
    private function statusFilter(string $status): array
    {
        return ['filters' => ['status' => ['value' => $status]]];
    }
}

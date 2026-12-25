<?php

namespace Modules\Research\Filament;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Modules\Leads\Contracts\BusinessRowAction;
use Modules\Leads\Models\Business;
use Modules\Research\Filament\Resources\Dossiers\DossierResource;
use Modules\Research\Models\ResearchDossier;

/** Opens the research of a business from the businesses list. */
class ResearchRowAction implements BusinessRowAction
{
    public function make(): Action
    {
        return Action::make('research')
            ->iconButton()
            ->tooltip('Research')
            ->icon(Heroicon::OutlinedLightBulb)
            ->authorize(fn (): bool => Gate::allows('viewAny', ResearchDossier::class))
            ->url(fn (Business $record): string => DossierResource::getUrl('view', ['business' => $record->id]));
    }
}

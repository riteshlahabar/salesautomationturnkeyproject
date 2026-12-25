<?php

namespace Modules\Research\Filament\Resources\Dossiers;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Filament\Resources\Dossiers\Pages\ListDossiers;
use Modules\Research\Filament\Resources\Dossiers\Pages\ViewResearch;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Repositories\DossierRepository;

/** One line for each business: its newest research. */
class DossierResource extends MenuResource
{
    protected static ?string $model = ResearchDossier::class;

    protected static ?string $slug = 'research';

    public static function menu(): Menu
    {
        return Menu::Research;
    }

    public static function getEloquentQuery(): Builder
    {
        return app(DossierRepository::class)->newest();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (ResearchDossier $record): string => self::getUrl('view', ['business' => $record->business_id]))
            ->filters([SelectFilter::make('status')->options(DossierStatus::class)])
            ->columns([
                TextColumn::make('business.business_name')->label('Business name')->searchable()->sortable()->wrap(),
                TextColumn::make('business.mobile')->label('Mobile')->searchable()->sortable(),
                TextColumn::make('business.city_village')->label('City/Village')->searchable()->sortable()->wrap(),
                TextColumn::make('version')->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('score.total')
                    ->label('Score')
                    ->placeholder('-')
                    ->sortable(query: fn (Builder $query, string $direction, DossierRepository $dossiers) => $dossiers->sortByScore($query, $direction)),
                TextColumn::make('score.category')->label('Category')->placeholder('-'),
                TextColumn::make('created_at')->label('Started on')->dateTime()->sortable(),
                TextColumn::make('completed_at')->label('Finished on')->dateTime()->placeholder('-')->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
            'view' => ViewResearch::route('/{business}'),
        ];
    }
}

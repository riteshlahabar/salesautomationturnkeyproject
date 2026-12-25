<?php

namespace Modules\Proposal\Filament\Resources\Proposals;

use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Filament\Resources\Proposals\Pages\EditProposalTexts;
use Modules\Proposal\Filament\Resources\Proposals\Pages\ListProposals;
use Modules\Proposal\Filament\Resources\Proposals\Pages\ViewProposal;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Services\ProposalStates;
use Modules\Shared\Support\Money;

/** One line for each business: the newest version of its proposal. */
class ProposalResource extends MenuResource
{
    protected static ?string $model = Proposal::class;

    protected static ?string $slug = 'proposals';

    public static function menu(): Menu
    {
        return Menu::Proposals;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['business', 'latestVersion', 'sent.versions'])->withMax('versions as newest_version_at', 'created_at');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(ProposalForm::fields());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('newest_version_at', 'desc')
            ->recordUrl(fn (Proposal $record): string => self::getUrl('view', ['record' => $record->id]))
            ->filters([
                SelectFilter::make('status')->options(VersionStatus::class)->query(fn (Builder $query, array $data): Builder => $query->when(
                    $data['value'],
                    fn (Builder $query, string $status) => $query->whereRelation('latestVersion', 'status', $status),
                )),
            ])
            ->columns([
                TextColumn::make('business.business_name')->label('Business name')->searchable()->sortable()->wrap(),
                TextColumn::make('business.city_village')->label('City/Village')->searchable()->sortable()->wrap(),
                TextColumn::make('latestVersion.version')->label('Version')->sortable(),
                TextColumn::make('state')->label('Status')->badge()
                    ->state(fn (Proposal $record, ProposalStates $states) => $states->newest($record)),
                TextColumn::make('latestVersion.essentials_price_paise')->label('Price')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->sortable(),
                TextColumn::make('sent_at')->label('Sent on')->dateTime()->placeholder('-')
                    ->state(fn (Proposal $record) => $record->sent?->versions->sortBy('version')->last()?->sent_at),
                TextColumn::make('newest_version_at')->label('Made on')->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProposals::route('/'),
            'edit' => EditProposalTexts::route('/{record}/edit'),
            'version' => ViewProposal::route('/{record}/versions/{version}'),
            'view' => ViewProposal::route('/{record}'),
        ];
    }
}

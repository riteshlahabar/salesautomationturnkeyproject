<?php

namespace Modules\Demo\Filament\Resources\Demos;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Filament\Resources\Demos\Pages\ListDemos;
use Modules\Demo\Filament\Resources\Demos\Pages\ViewDemo;
use Modules\Demo\Models\Demo;
use Modules\Demo\Repositories\DemoRepository;

/** One line for each demo, with the test result of its newest version. Made by the system, so read only. */
class DemoResource extends MenuResource
{
    protected static ?string $model = Demo::class;

    protected static ?string $slug = 'demos';

    public static function menu(): Menu
    {
        return Menu::Demos;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->recordUrl(fn (Demo $record): string => self::getUrl('view', ['demo' => $record->id]))
            ->searchPlaceholder('Business or solution')
            ->emptyStateDescription('A demo is made by itself when a solution and its price are ready.')
            ->filters([SelectFilter::make('status')->options(DemoStatus::class)])
            ->columns([
                TextColumn::make('business.business_name')->label('Business name')->searchable()->sortable()->wrap(),
                TextColumn::make('solution.title')->label('Solution')->placeholder('-')->searchable()->sortable()->wrap(),
                TextColumn::make('latestVersion.version')
                    ->label('Version')
                    ->placeholder('-')
                    ->sortable(query: fn (Builder $query, string $direction, DemoRepository $demos) => $demos->sortByVersion($query, $direction)),
                TextColumn::make('status')->badge()->sortable(),
                self::count('critical_count', 'Critical defects', 'danger'),
                self::count('warning_count', 'Warnings', 'warning'),
                TextColumn::make('updated_at')->label('Last change')->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDemos::route('/'),
            'view' => ViewDemo::route('/{demo}'),
        ];
    }

    /** @param  'critical_count'|'warning_count'  $column */
    private static function count(string $column, string $label, string $color): TextColumn
    {
        return TextColumn::make("latestVersion.latestTest.{$column}")
            ->label($label)
            ->placeholder('-')
            ->color(fn (?int $state): ?string => $state > 0 ? $color : null)
            ->sortable(query: fn (Builder $query, string $direction, DemoRepository $demos) => $demos->sortByTest($query, $column, $direction));
    }
}

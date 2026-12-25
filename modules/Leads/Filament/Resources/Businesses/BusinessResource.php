<?php

namespace Modules\Leads\Filament\Resources\Businesses;

use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuResource;
use Modules\Leads\Actions\DeleteBusiness;
use Modules\Leads\Actions\SetBusinessActive;
use Modules\Leads\Contracts\BusinessRowAction;
use Modules\Leads\Filament\Resources\Businesses\Pages\CreateBusinessPage;
use Modules\Leads\Filament\Resources\Businesses\Pages\EditBusiness;
use Modules\Leads\Filament\Resources\Businesses\Pages\ListBusinesses;
use Modules\Leads\Models\Business;
use Modules\Leads\Support\BusinessFields;
use Modules\Shared\Filament\ActiveToggle;
use Modules\Shared\Filament\RowActions;

class BusinessResource extends MenuResource
{
    /** Shown straight away; the other fields can be switched on. */
    private const array MAIN_COLUMNS = ['business_name', 'contact_person', 'mobile', 'business_type', 'city_village', 'state'];

    protected static ?string $model = Business::class;

    protected static ?string $slug = 'businesses';

    protected static ?string $recordTitleAttribute = 'business_name';

    public static function menu(): Menu
    {
        return Menu::Businesses;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(BusinessForm::fields());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchable()
            ->searchUsing(BusinessFilters::search(...))
            ->searchPlaceholder('Name, person, mobile, email, website')
            ->filters(BusinessFilters::make())
            ->columns([
                ...array_map(self::column(...), BusinessFields::keys()),
                TextColumn::make('created_at')->label('Added on')->dateTime()->sortable()->toggleable(),
                ActiveToggle::make(fn (Business $record, bool $active) => app(SetBusinessActive::class)->handle($record, $active)),
            ])
            ->recordActions([
                ...self::otherModules(),
                ...RowActions::make(fn (Business $record) => app(DeleteBusiness::class)->handle($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBusinesses::route('/'),
            'create' => CreateBusinessPage::route('/create'),
            'edit' => EditBusiness::route('/{record}/edit'),
        ];
    }

    private static function column(string $field): TextColumn
    {
        return TextColumn::make($field)
            ->label(BusinessFields::LABELS[$field])
            ->sortable()
            ->wrap()
            ->toggleable(isToggledHiddenByDefault: ! in_array($field, self::MAIN_COLUMNS, true));
    }

    /**
     * @return list<Action>
     */
    private static function otherModules(): array
    {
        $actions = [];

        foreach (app()->tagged(BusinessRowAction::class) as $action) {
            $actions[] = $action->make();
        }

        return $actions;
    }
}

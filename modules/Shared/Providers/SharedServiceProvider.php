<?php

namespace Modules\Shared\Providers;

use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;
use Modules\Shared\Support\DisplayTime;

class SharedServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'shared');

        FilamentTimezone::set(DisplayTime::TIMEZONE);

        Table::configureUsing(fn (Table $table): Table => $table
            ->defaultDateTimeDisplayFormat(DisplayTime::DATE_TIME)
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(25));
    }
}

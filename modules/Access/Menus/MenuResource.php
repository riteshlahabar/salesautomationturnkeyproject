<?php

namespace Modules\Access\Menus;

use BackedEnum;
use Filament\Resources\Resource;
use Illuminate\Contracts\Support\Htmlable;

/**
 * A resource whose name, icon and place come from the menu list.
 */
abstract class MenuResource extends Resource
{
    protected static bool $isGloballySearchable = false;

    abstract public static function menu(): Menu;

    public static function getNavigationLabel(): string
    {
        return static::menu()->label();
    }

    public static function getPluralModelLabel(): string
    {
        return mb_strtolower(static::menu()->label());
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return static::menu()->icon();
    }

    public static function getNavigationGroup(): ?string
    {
        return static::menu()->group();
    }

    public static function getNavigationSort(): ?int
    {
        return static::menu()->sort();
    }
}

<?php

namespace Modules\Leads\Contracts;

use Filament\Actions\Action;

/**
 * Lets another module put its own button on each row of the businesses list. Register in its ServiceProvider:
 * $this->app->tag([ResearchRowAction::class], BusinessRowAction::class);
 */
interface BusinessRowAction
{
    /** The record of the action is the Business. The action must check the user's rights itself. */
    public function make(): Action;
}

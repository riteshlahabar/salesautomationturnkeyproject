<?php

namespace Modules\Dashboard\Http;

use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;

/** "/admin" opens the first page the user may see: the dashboard when their role has it. */
class OpenFirstPage
{
    public function __invoke(): RedirectResponse
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $url = $panel->getRedirectUrl();

        // Without any page Filament gives this same address, and the browser would go round for ever.
        abort_if($url === null || $url === $panel->getUrl(), 403, 'Your role has no page to open yet. Ask an administrator.');

        return redirect($url);
    }
}

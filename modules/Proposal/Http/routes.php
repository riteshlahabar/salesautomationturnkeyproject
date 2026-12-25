<?php

use Illuminate\Support\Facades\Route;
use Modules\Access\Http\Middleware\AuthenticateActiveUser;
use Modules\Proposal\Http\PreviewProposalDemoController;

Route::get('proposal-demos/{version}', PreviewProposalDemoController::class)
    ->where('version', '[0-9]{1,18}')
    ->middleware(['web', AuthenticateActiveUser::class, 'can:view,version'])
    ->name('proposals.demo');

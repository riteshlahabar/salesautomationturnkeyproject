<?php

use Illuminate\Support\Facades\Route;
use Modules\Access\Http\Middleware\AuthenticateActiveUser;
use Modules\Demo\Http\PreviewDemoController;

Route::get('demos/{version}', PreviewDemoController::class)
    ->middleware(['web', AuthenticateActiveUser::class, 'can:view,version'])
    ->name('demos.preview');

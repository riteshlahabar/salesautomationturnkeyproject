<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Access\Http\Middleware\AuthenticateActiveUser;
use Modules\Shared\Sheets\SheetFormat;
use Modules\Shared\Sheets\SheetLimits;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->limitUploads();
    }

    /** The only uploads in this app are import files from people who are signed in. */
    private function limitUploads(): void
    {
        config([
            'livewire.temporary_file_upload.rules' => [
                'required',
                'file',
                'max:'.SheetLimits::MAX_KILOBYTES,
                'extensions:'.implode(',', SheetFormat::extensions()),
            ],
            'livewire.temporary_file_upload.middleware' => [AuthenticateActiveUser::class, 'throttle:20,1'],
        ]);
    }
}

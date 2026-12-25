<?php

namespace Modules\Leads\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * Where uploaded files wait for the queue. Never reachable from the web.
 */
final class UploadStore
{
    public const string FOLDER = 'lead-uploads';

    public static function disk(): FilesystemAdapter
    {
        return Storage::disk('local');
    }
}

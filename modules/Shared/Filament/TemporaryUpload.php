<?php

namespace Modules\Shared\Filament;

use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class TemporaryUpload
{
    /** Removes the private upload and the small details file Livewire keeps beside it. */
    public static function remove(TemporaryUploadedFile $file): void
    {
        FileUploadConfiguration::storage()->delete(FileUploadConfiguration::path($file->getFilename().'.json', false));
        $file->delete();
    }
}

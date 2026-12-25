<?php

namespace Modules\Demo\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Modules\Demo\Exceptions\DamagedDemoFile;
use Modules\Demo\Models\DemoVersion;
use RuntimeException;

/** The HTML files, in storage that no web address leads to. */
class DemoFiles
{
    public function save(DemoVersion $version, string $html): void
    {
        $path = "demos/{$version->demo_id}/{$version->public_id}.html";

        if (! $this->disk()->put($path, $html)) {
            throw new RuntimeException("The demo file {$path} could not be saved.");
        }

        $version->update(['file_path' => $path, 'file_hash' => hash('sha256', $html)]);
    }

    public function read(DemoVersion $version): string
    {
        $html = $version->file_path === null ? null : $this->disk()->get($version->file_path);

        if ($html === null || ! hash_equals((string) $version->file_hash, hash('sha256', $html))) {
            throw new DamagedDemoFile("The file of demo version {$version->id} is missing or was changed.");
        }

        return $html;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}

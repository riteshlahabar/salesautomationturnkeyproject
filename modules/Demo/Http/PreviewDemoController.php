<?php

namespace Modules\Demo\Http;

use Modules\Demo\Checks\DemoFile;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Rendering\PagePolicy;
use Modules\Demo\Services\DemoFiles;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Shows one version to a signed-in user, shut off from the app: see PagePolicy::header(). */
class PreviewDemoController
{
    public function __invoke(DemoVersion $version, DemoFiles $files): StreamedResponse
    {
        abort_if($version->file_path === null, 404);

        $html = $files->read($version);
        $file = DemoFile::read($html);

        // Streamed, so no middleware can add anything to the page that was tested.
        return response()->stream(function () use ($html): void {
            echo $html;
        }, headers: [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Security-Policy' => PagePolicy::header($file->style, $file->script),
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}

<?php

namespace Modules\Proposal\Http;

use Modules\Demo\Http\PreviewDemoController;
use Modules\Demo\Services\DemoFiles;
use Modules\Proposal\Models\ProposalVersion;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The demo of a version, for people who may see proposals but not the Demos menu. Shut off in the same way. */
class PreviewProposalDemoController
{
    public function __invoke(ProposalVersion $version, PreviewDemoController $preview, DemoFiles $files): StreamedResponse
    {
        return $preview($version->demoVersion, $files);
    }
}

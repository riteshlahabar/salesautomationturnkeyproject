<?php

namespace Modules\Demo\Services;

use Modules\Demo\Data\PublishableDemo;
use Modules\Demo\Exceptions\DamagedDemoFile;
use Modules\Demo\Repositories\DemoRepository;

/** For the Proposal module: the demo that may be sent to the client. */
class PublishableDemos
{
    public function __construct(
        private readonly DemoRepository $demos,
        private readonly DemoFiles $files,
    ) {}

    /**
     * @return PublishableDemo|null Null while no version has passed its test
     *
     * @throws DamagedDemoFile
     */
    public function latestFor(int $solutionId): ?PublishableDemo
    {
        $version = $this->demos->latestPublishable($solutionId);

        return $version === null
            ? null
            : new PublishableDemo($version->id, $version->version, $this->files->read($version));
    }
}

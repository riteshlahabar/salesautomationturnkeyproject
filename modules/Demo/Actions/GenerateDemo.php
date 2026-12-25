<?php

namespace Modules\Demo\Actions;

use Modules\Ai\Contracts\AiClient;
use Modules\Demo\Content\ContentTidy;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Prompts\DemoPrompt;
use Modules\Demo\Repositories\DemoRepository;

class GenerateDemo
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly ContentTidy $tidy,
        private readonly DemoRepository $demos,
    ) {}

    public function handle(Demo $demo): DemoVersion
    {
        $spec = $demo->demoSpec();
        $answer = $this->ai->structured(DemoPrompt::generate($demo->business, $spec))->data;

        return $this->demos->addVersion($demo, $this->tidy->tidy($answer, $spec), 0);
    }
}

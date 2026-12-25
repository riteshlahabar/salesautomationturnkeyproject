<?php

namespace Modules\Demo\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Ai\Contracts\AiClient;
use Modules\Audit\Services\AuditRecorder;
use Modules\Demo\Content\ContentTidy;
use Modules\Demo\Design\DesignChooser;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Prompts\DemoPrompt;
use Modules\Demo\Repositories\DemoRepository;

class GenerateDemo
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly ContentTidy $tidy,
        private readonly DesignChooser $designs,
        private readonly DemoRepository $demos,
        private readonly AuditRecorder $audit,
    ) {}

    public function handle(Demo $demo): DemoVersion
    {
        $spec = $demo->demoSpec();
        $answer = $this->ai->structured(DemoPrompt::generate($demo->business, $spec));

        return DB::transaction(function () use ($demo, $spec, $answer): DemoVersion {
            $version = $this->demos->addVersion($demo, $this->tidy->tidy($answer->data, $spec), $this->designs->choose($demo->business, $spec), 0);
            $this->audit->madeByAi($version, 'Demo', $answer->usageId);

            return $version;
        });
    }
}

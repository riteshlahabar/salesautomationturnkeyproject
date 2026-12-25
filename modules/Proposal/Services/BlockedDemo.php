<?php

namespace Modules\Proposal\Services;

use Modules\Demo\Enums\DemoStatus;
use Modules\Proposal\Models\ProposalVersion;

/** A demo made again can fail its test. The older one that passed is then still used, and a person must know that. */
class BlockedDemo
{
    public function warning(ProposalVersion $version): ?string
    {
        $used = $version->demoVersion;
        $newest = $used->demo->versions()->max('version');

        return $used->demo->status === DemoStatus::Blocked && $newest > $used->version
            ? "A newer demo, version {$newest}, was blocked by its test. This proposal uses the older demo version {$used->version}."
            : null;
    }
}

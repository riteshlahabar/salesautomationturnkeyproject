<?php

namespace Modules\Ai\Contracts;

use Modules\Ai\Data\AiRequest;
use Modules\Ai\Data\AiResult;

interface AiClient
{
    /** Asks for an answer that matches the request's JSON schema. */
    public function structured(AiRequest $request): AiResult;
}

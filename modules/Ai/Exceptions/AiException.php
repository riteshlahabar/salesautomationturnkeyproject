<?php

namespace Modules\Ai\Exceptions;

use RuntimeException;

/** Any problem while asking the AI. Only AiUnavailable is worth trying again later. */
abstract class AiException extends RuntimeException {}

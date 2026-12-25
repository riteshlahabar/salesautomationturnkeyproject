<?php

namespace Modules\Ai\Exceptions;

/** Claude is busy or cannot be reached. The same question can be asked again later. */
class AiUnavailable extends AiException {}

<?php

namespace Modules\Ai\Exceptions;

/** Claude did not accept the request, for example a wrong key or no credit. */
class AiRejected extends AiException {}

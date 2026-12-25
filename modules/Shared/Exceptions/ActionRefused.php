<?php

namespace Modules\Shared\Exceptions;

use DomainException;

/**
 * A business rule stopped the change. The message is written for the user.
 */
class ActionRefused extends DomainException {}

<?php

namespace Modules\IntentScore\Exceptions;

use RuntimeException;

/**
 * Any problem with the IntentScore portal. The message can be shown to the user and never
 * holds the token. Only PortalUnavailable and PortalInvalidAnswer are worth trying again later.
 */
abstract class PortalException extends RuntimeException {}

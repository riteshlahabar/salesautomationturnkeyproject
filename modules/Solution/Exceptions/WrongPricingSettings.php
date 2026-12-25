<?php

namespace Modules\Solution\Exceptions;

use RuntimeException;

/** The message holds no secrets and is shown to our own users. */
class WrongPricingSettings extends RuntimeException {}

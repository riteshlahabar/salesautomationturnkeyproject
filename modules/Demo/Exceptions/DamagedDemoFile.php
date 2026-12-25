<?php

namespace Modules\Demo\Exceptions;

use RuntimeException;

/** The saved file is gone or no longer the one that was tested. */
class DamagedDemoFile extends RuntimeException {}

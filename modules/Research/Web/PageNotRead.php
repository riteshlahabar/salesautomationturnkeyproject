<?php

namespace Modules\Research\Web;

use RuntimeException;

/** A page could not or may not be read. The message is written into the dossier. */
class PageNotRead extends RuntimeException {}

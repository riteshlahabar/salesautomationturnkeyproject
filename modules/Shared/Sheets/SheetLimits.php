<?php

namespace Modules\Shared\Sheets;

final class SheetLimits
{
    public const int MAX_ROWS = 1000;

    public const int MAX_COLUMNS = 30;

    public const int MAX_KILOBYTES = 2048;

    /** Stops a small .xlsx (a zip) from growing into a huge one when opened. */
    public const int MAX_UNZIPPED_BYTES = 20 * 1024 * 1024;

    public const int MAX_ERRORS_SHOWN = 20;
}

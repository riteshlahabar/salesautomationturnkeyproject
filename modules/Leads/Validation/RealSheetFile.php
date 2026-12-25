<?php

namespace Modules\Leads\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Modules\Shared\Sheets\ImportFailed;
use Modules\Shared\Sheets\SheetFileCheck;

/**
 * Looks inside the file, so a renamed file is refused under the field and never reaches the queue.
 */
class RealSheetFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('Choose a CSV, XLSX or XLS file.');

            return;
        }

        try {
            app(SheetFileCheck::class)->format($value->getRealPath(), $value->getClientOriginalName());
        } catch (ImportFailed $wrong) {
            $fail($wrong->getMessage());
        }
    }
}

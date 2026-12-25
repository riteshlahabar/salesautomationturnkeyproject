<?php

namespace Modules\Leads\Services;

use Illuminate\Validation\ValidationException;
use Modules\Leads\Models\Business;

/**
 * Saves one business if no other has its mobile, website or email. Call inside BusinessWriteLock.
 */
class BusinessWriter
{
    public function __construct(private readonly BusinessMatcher $matcher) {}

    /**
     * @param  array<string, string|null>  $clean  values of all 13 fields
     *
     * @throws ValidationException
     */
    public function save(Business $business, array $clean): Business
    {
        $match = $this->matcher->duplicateOf($clean, $business->id);

        if ($match !== null) {
            throw ValidationException::withMessages($match->reasons);
        }

        $business->fill($clean)->save();

        return $business;
    }
}

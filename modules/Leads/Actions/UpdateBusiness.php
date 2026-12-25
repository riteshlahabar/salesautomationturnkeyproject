<?php

namespace Modules\Leads\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Leads\Models\Business;
use Modules\Leads\Services\BusinessWriteLock;
use Modules\Leads\Services\BusinessWriter;
use Modules\Leads\Validation\BusinessValidator;

class UpdateBusiness
{
    public function __construct(
        private readonly BusinessValidator $validator,
        private readonly BusinessWriteLock $lock,
        private readonly BusinessWriter $writer,
    ) {}

    /**
     * @param  array<string, mixed>  $input  all 13 fields; one left out is emptied
     *
     * @throws ValidationException a wrong field, or another business has the same mobile, website or email
     */
    public function handle(Business $business, array $input): Business
    {
        $clean = $this->validator->validate($input);

        return $this->lock->run(fn (): Business => $this->writer->save($business, $clean));
    }
}

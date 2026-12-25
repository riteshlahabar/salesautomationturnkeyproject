<?php

namespace Modules\Leads\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Leads\Models\Business;
use Modules\Leads\Services\BusinessAnnouncer;
use Modules\Leads\Services\BusinessWriteLock;
use Modules\Leads\Services\BusinessWriter;
use Modules\Leads\Validation\BusinessValidator;

class CreateBusiness
{
    public function __construct(
        private readonly BusinessValidator $validator,
        private readonly BusinessWriteLock $lock,
        private readonly BusinessWriter $writer,
        private readonly BusinessAnnouncer $announcer,
    ) {}

    /**
     * @param  array<string, mixed>  $input  the 13 fields
     *
     * @throws ValidationException a wrong field, or another business has the same mobile, website or email
     */
    public function handle(array $input): Business
    {
        $clean = $this->validator->validate($input);
        $business = $this->lock->run(fn (): Business => $this->writer->save(new Business, $clean));

        $this->announcer->added($business->id);

        return $business;
    }
}

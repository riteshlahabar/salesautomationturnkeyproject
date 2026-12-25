<?php

namespace Modules\Leads\Validation;

use Illuminate\Contracts\Validation\Factory;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Leads\Support\BusinessInput;

class BusinessValidator
{
    public function __construct(private readonly Factory $validators) {}

    /**
     * First message of each wrong field; empty when the row is fine.
     *
     * @param  array<string, string|null>  $clean
     * @return array<string, string>
     */
    public function problems(array $clean): array
    {
        return array_map(
            fn (array $messages): string => $messages[0],
            $this->validator($clean)->errors()->messages(),
        );
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string|null> the clean values of all 13 fields
     *
     * @throws ValidationException
     */
    public function validate(array $input): array
    {
        $clean = BusinessInput::clean($input);
        $this->validator($clean)->validate();

        return $clean;
    }

    /**
     * @param  array<string, string|null>  $clean
     */
    private function validator(array $clean): Validator
    {
        return $this->validators->make($clean, BusinessRules::rules(), BusinessRules::messages());
    }
}

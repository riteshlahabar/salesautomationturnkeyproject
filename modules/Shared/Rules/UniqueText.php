<?php

namespace Modules\Shared\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Shared\Repositories\TextLookup;

/**
 * Unique ignoring upper and lower case, so "CRM" and "crm" cannot both exist.
 */
class UniqueText implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     */
    public function __construct(
        private readonly string $model,
        private readonly string $column,
        private readonly ?Model $except = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && app(TextLookup::class)->isTaken($this->model, $this->column, Str::trim($value), $this->except)) {
            $fail('This :attribute is already used.');
        }
    }
}

<?php

namespace Modules\Audit\Contracts;

interface Auditable
{
    /** What kind of record this is, such as "User". */
    public function auditType(): string;

    /** How a person recognises this record, such as its name. */
    public function auditName(): string;

    /**
     * Makes changed values readable, such as a role name in place of its id.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function auditValues(array $values): array;
}

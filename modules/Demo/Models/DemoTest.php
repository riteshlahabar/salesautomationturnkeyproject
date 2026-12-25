<?php

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Model;

/** One test run of a version. Rows are only added, never changed. */
class DemoTest extends Model
{
    protected $fillable = [
        'checker_version',
        'critical_count',
        'warning_count',
        'findings',
        'is_publishable',
    ];

    protected function casts(): array
    {
        return [
            'findings' => 'array',
            'is_publishable' => 'boolean',
        ];
    }
}

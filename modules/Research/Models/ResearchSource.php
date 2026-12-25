<?php

namespace Modules\Research\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Concerns\KeepsHistory;

/** A web page we fetched ourselves, kept as evidence. Its text is untrusted. */
class ResearchSource extends Model
{
    use KeepsHistory;

    protected $fillable = ['dossier_id', 'url', 'title', 'content', 'fetched_at'];

    protected function casts(): array
    {
        return ['fetched_at' => 'datetime'];
    }
}

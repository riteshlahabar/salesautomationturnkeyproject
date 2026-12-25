<?php

namespace Modules\IntentScore\Models;

use Illuminate\Database\Eloquent\Model;

class SentVersion extends Model
{
    public $timestamps = false;

    protected $table = 'intentscore_sent_versions';

    protected $fillable = ['sent_proposal_id', 'version', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }
}

<?php

namespace Modules\IntentScore\Models;

use Illuminate\Database\Eloquent\Model;

class EventFeed extends Model
{
    protected $table = 'intentscore_feeds';

    protected $fillable = ['name', 'cursor'];
}

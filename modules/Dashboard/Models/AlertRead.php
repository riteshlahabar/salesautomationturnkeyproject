<?php

namespace Modules\Dashboard\Models;

use Illuminate\Database\Eloquent\Model;

/** This user has read this alert. */
class AlertRead extends Model
{
    public $timestamps = false;

    protected $table = 'dashboard_alert_reads';

    protected $fillable = ['alert_id', 'user_id', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}

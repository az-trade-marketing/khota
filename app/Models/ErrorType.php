<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ErrorType extends Model
{
    use LogsActivity;

    protected $fillable = ['name_ar', 'cost', 'color', 'sort', 'active'];

    protected $casts = ['cost' => 'float', 'active' => 'boolean'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->useLogName('settings');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToGroup;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use BelongsToGroup;

    protected $table = 'attendance';

    protected $guarded = [];

    // `date` kept as a plain Y-m-d string (exact match in updateOrCreate on MySQL + SQLite)

    public const STATUSES = ['present' => 'حاضر', 'late' => 'متأخر', 'absent' => 'غايب', 'excused' => 'بعذر'];
}

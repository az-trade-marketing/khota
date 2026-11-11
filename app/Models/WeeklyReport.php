<?php

namespace App\Models;

use App\Models\Concerns\BelongsToGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class WeeklyReport extends Model
{
    use BelongsToGroup;

    protected $guarded = [];

    protected $casts = ['data' => 'array', 'week_start' => 'date', 'week_end' => 'date', 'notified_at' => 'datetime'];

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    /** Public, signed, read-only link (expires 14 days). */
    public function publicUrl(): string
    {
        return URL::temporarySignedRoute('reports.public', now()->addDays(14), ['report' => $this->id]);
    }
}

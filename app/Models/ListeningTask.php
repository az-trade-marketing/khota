<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListeningTask extends Model
{
    protected $guarded = [];

    protected $casts = ['due_date' => 'date', 'completed_at' => 'datetime'];

    public function reciter()
    {
        return $this->belongsTo(Reciter::class);
    }
}

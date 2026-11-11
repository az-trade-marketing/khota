<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** UPDATE-02 W1: one prior-balance («رصيد سابق») range per child + surah (history / edit). */
class PriorBalanceEntry extends Model
{
    protected $guarded = [];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function setBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by_user_id');
    }
}

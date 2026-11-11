<?php

namespace App\Models\Concerns;

use App\Models\Group;
use App\Support\GroupContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** UPDATE-02 W2: rows of the CHILD's shared record (recitations, recordings, deeds): stamped with the group they were recorded in, never filtered by it. */
trait StampsGroup
{
    public static function bootStampsGroup(): void
    {
        static::creating(function ($m) {
            if (empty($m->group_id) && GroupContext::id()) {
                $m->group_id = GroupContext::id();
            }
        });
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}

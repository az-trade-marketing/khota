<?php

namespace App\Models\Concerns;

use App\Models\Group;
use App\Models\Scopes\GroupScope;
use App\Support\GroupContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** UPDATE-02 W2: per-group rows — scoped to the active group and stamped with it on create. */
trait BelongsToGroup
{
    public static function bootBelongsToGroup(): void
    {
        static::addGlobalScope(new GroupScope);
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

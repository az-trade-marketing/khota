<?php

namespace App\Listeners;

use App\Events\RecitationChanged;
use App\Jobs\RecalcEvaluation;
use App\Models\Recitation;
use App\Services\Kid\Garden;

/** Unlocked evaluation of the recitation's month is recalculated (CLAUDE.md §5.6 effects). */
class OnRecitationChanged
{
    public function handle(RecitationChanged $e): void
    {
        $r = Recitation::find($e->recitationId);
        if ($r) {
            RecalcEvaluation::dispatch($r->child_id, $r->recorded_at->format('Y-m'))->afterCommit();
            if ($r->child) {
                app(Garden::class)->awardBadges($r->child);
                try { // UPDATE-07 W5 medals + certificates (never break a recitation for them)
                    app(\App\Services\Kid\MedalService::class)->check($r->child);
                } catch (\Throwable $x) {
                    report($x);
                }
            }
        }
    }
}

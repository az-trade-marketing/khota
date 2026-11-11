<?php

namespace App\Jobs;

use App\Models\Child;
use App\Models\Evaluation;
use App\Services\Eval\EvaluationService;
use App\Support\GroupContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalcEvaluation implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 60;

    public function __construct(public int $childId, public string $period) {}

    public function uniqueId(): string
    {
        return $this->childId.':'.$this->period;
    }

    public function handle(EvaluationService $svc): void
    {
        // UPDATE-02 W2: the child's record changed → every group's evaluation of that child (each with its rubric)
        foreach (GroupContext::groupsOfChild($this->childId) as $gid) {
            GroupContext::run($gid, function () {
                $svc = app(EvaluationService::class);
                $e = Evaluation::where('child_id', $this->childId)->where('period', $this->period)->first();
                $c = Child::find($this->childId);
                if ($e && ! $e->locked_at && $c) {
                    $svc->calculate($c, $this->period);
                    $svc->percentiles($this->period);
                }
            });
        }
    }
}

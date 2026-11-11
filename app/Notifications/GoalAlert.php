<?php

namespace App\Notifications;

use App\Models\Goal;
use App\Services\Plan\GoalService;
use Illuminate\Notifications\Notification;

class GoalAlert extends Notification
{
    public function __construct(public Goal $goal, public string $status) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $c = $this->goal->child;

        return [
            'kind' => 'goal', 'child_id' => $c->id,
            'text' => 'هدف «'.$this->goal->title.'» لـ'.$c->name.': '.GoalService::statusLabel($this->status),
            'url' => route('app.plan', $c),
        ];
    }
}

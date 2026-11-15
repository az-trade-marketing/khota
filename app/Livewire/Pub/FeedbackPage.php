<?php

namespace App\Livewire\Pub;

use App\Services\Feedback\FeedbackService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** UPDATE-08 W5 «اقتراح / شكوى / مشكلة» — for everyone (guests too). The form itself is plain HTML (works without JS). */
#[Layout('layouts.public', ['title' => 'اقتراح / شكوى / مشكلة'])]
class FeedbackPage extends Component
{
    public function render()
    {
        $u = auth()->user();

        return view('livewire.pub.feedback', [
            'types' => FeedbackService::TYPES, 'status' => FeedbackService::STATUS,
            'mine' => $u ? DB::table('feedback')->where('user_id', $u->id)->latest('id')->limit(10)->get() : collect(),
            'from' => mb_substr((string) request()->query('from', ''), 0, 300),
        ]);
    }
}

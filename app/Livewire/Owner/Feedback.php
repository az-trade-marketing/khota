<?php

namespace App\Livewire\Owner;

use App\Services\Feedback\FeedbackService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** UPDATE-08 W5 owner inbox «الاقتراحات والشكاوى»: status جديد / بيتشاف / اتحل, photo, auto-attached version / page / device, reply. */
#[Layout('layouts.admin', ['title' => 'الاقتراحات والشكاوى'])]
class Feedback extends Component
{
    use WithPagination;

    #[Url(except: 'open')]
    public string $show = 'open'; // open | solved | all

    public ?int $replyTo = null;

    public string $reply = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
    }

    public function setStatus(int $id, string $status, FeedbackService $svc): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        $svc->setStatus($id, auth()->user(), $status);
    }

    public function sendReply(FeedbackService $svc): void
    {
        abort_unless(auth()->user()->isOwner() && $this->replyTo, 403);
        $this->validate(['reply' => 'required|string|min:2|max:3000'], [], ['reply' => 'الرد']);
        $svc->reply($this->replyTo, auth()->user(), $this->reply);
        $this->replyTo = null;
        $this->reply = '';
        $this->dispatch('toast', msg: 'اتبعت الرد ✓');
    }

    public function render()
    {
        $q = DB::table('feedback')->leftJoin('users', 'users.id', '=', 'feedback.user_id')->leftJoin('groups', 'groups.id', '=', 'feedback.group_id')
            ->select('feedback.*', 'users.name as user_name', 'users.mobile as user_mobile', 'users.email as user_email', 'groups.name as group_name')
            ->when($this->show === 'open', fn ($x) => $x->where('feedback.status', '!=', 'solved'))
            ->when($this->show === 'solved', fn ($x) => $x->where('feedback.status', 'solved'))
            ->orderByRaw("feedback.status = 'new' desc")->orderByDesc('feedback.id');

        return view('livewire.owner.feedback', ['rows' => $q->paginate(20), 'types' => FeedbackService::TYPES, 'status' => FeedbackService::STATUS,
            'counts' => DB::table('feedback')->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')]);
    }
}

<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Services\Reminders\ReminderService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** UPDATE-03 W5 «التذكير»: what / when / quiet hours / max per day / which children; enabling push happens only after the explanation. */
class Reminders extends Component
{
    public array $p = [];

    public function mount(ReminderService $svc): void
    {
        $this->p = $svc->prefs(auth()->user());
        $this->p['times'] = array_values(array_pad(array_slice((array) $this->p['times'], 0, 3), 1, '17:00'));
        foreach (DB::table('guardians')->where('user_id', auth()->id())->pluck('child_id') as $id) {
            $this->p['children'][$id] = ($this->p['children'][$id] ?? true) !== false; // every child ON unless switched off
        }
    }

    public function addTime(): void
    {
        if (count($this->p['times']) < 3) {
            $this->p['times'][] = '20:00';
        }
    }

    public function removeTime(int $i): void
    {
        if (count($this->p['times']) > 1) {
            unset($this->p['times'][$i]);
            $this->p['times'] = array_values($this->p['times']);
        }
    }

    public function save(): void
    {
        $this->validate(['p.times' => 'array|min:1|max:3', 'p.times.*' => ['required', 'regex:/^\d{2}:\d{2}$/'], 'p.quiet.0' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'p.quiet.1' => ['required', 'regex:/^\d{2}:\d{2}$/'], 'p.max' => 'required|integer|min:1|max:6'], [], ['p.max' => 'العدد في اليوم']);
        $keep = ['on' => (bool) ($this->p['on'] ?? false), 'types' => array_map('boolval', (array) $this->p['types']), 'times' => array_values(array_unique($this->p['times'])),
            'quiet' => array_values($this->p['quiet']), 'max' => (int) $this->p['max'], 'children' => array_map('boolval', (array) ($this->p['children'] ?? []))];
        auth()->user()->setPref('reminders', $keep);
        $this->dispatch('toast', msg: 'اتحفظت مواعيد التذكير ✓');
    }

    public function test(ReminderService $svc): void
    {
        $u = auth()->user();
        $b = $svc->bundle($u, now(), $this->p) ?? ['title' => 'خُطا — تذكير تجربة', 'body' => 'التذكير شغال ✓ — خلّصت كل حاجة النهارده.', 'url' => route('home'), 'types' => ['test']];
        $svc->send($u, $b);
        $this->dispatch('toast', msg: 'اتبعت تذكير تجربة');
    }

    public function render()
    {
        $u = auth()->user();
        $kids = $u->pref('individual') ? collect() // UPDATE-04 W4: a member with «ملفي أنا» sees his own record in the list too
            : Child::withoutGlobalScopes()->whereIn('id', DB::table('guardians')->where('user_id', $u->id)->select('child_id'))->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);

        return view('livewire.app.reminders', ['types' => ReminderService::TYPES, 'kids' => $kids, 'subs' => $u->pushSubscriptions()->count(),
            'vapid' => (string) config('webpush.vapid.public_key')])->layout('layouts.app', ['title' => 'التذكير']);
    }
}

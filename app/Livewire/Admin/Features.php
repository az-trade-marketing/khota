<?php

namespace App\Livewire\Admin;

use App\Models\Group;
use App\Services\Settings;
use App\Support\GroupContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * UPDATE-07 W0 «الخصائص» — feature switches of ONE group: automatic tasmee (on/off, daily minutes, keep recordings N
 * days), review window, guardian-is-teacher default, reminder defaults. Group manager: his active group. Platform owner:
 * any group (?group=) + platform-only switches (self sign-up) + the group's storage quota. Every change audited.
 */
#[Layout('layouts.admin', ['title' => 'الخصائص'])]
class Features extends Component
{
    #[Url(except: 0)]
    public int $group = 0;

    public array $f = [];

    public array $p = [];

    public const KEYS = ['voice_enabled', 'asr_daily_minutes', 'voice_retention_days', 'auto_review_days', 'guardian_teacher_default', 'kid_marks_need_confirm',
        'reminder_time_default', 'reminder_max_default', 'reminder_quiet_from', 'reminder_quiet_to'];

    public function mount(): void
    {
        $u = auth()->user();
        if ($this->group && ! $u->isOwner()) {
            $this->group = 0; // a manager never picks another group
        }
        $this->group = $this->group ?: (int) GroupContext::id();
        abort_unless($this->group && ($u->isOwner() || $u->can('settings.manage')), 403);
        abort_if(Group::findOrFail($this->group)->type === 'individual', 404);
        GroupContext::run($this->group, function () {
            $s = new Settings;
            foreach (self::KEYS as $k) {
                $this->f[$k] = $s->get($k);
            }
        });
        $this->f['voice_enabled'] = (bool) $this->f['voice_enabled'];
        $this->f['guardian_teacher_default'] = (bool) $this->f['guardian_teacher_default'];
        $this->f['kid_marks_need_confirm'] = (bool) $this->f['kid_marks_need_confirm'];
        $this->f['storage_quota_mb'] = Group::find($this->group)->storage_quota_mb;
        $this->p['self_signup'] = (bool) GroupContext::run(null, fn () => (new Settings)->get('self_signup', true));
    }

    public function save(): void
    {
        $u = auth()->user();
        abort_unless($u->isOwner() || ((int) GroupContext::id() === $this->group && $u->can('settings.manage')), 403);
        $this->validate([
            'f.voice_enabled' => 'boolean', 'f.asr_daily_minutes' => 'required|integer|min:0|max:1440', 'f.voice_retention_days' => 'required|integer|min:1|max:365',
            'f.auto_review_days' => 'required|integer|min:1|max:60', 'f.guardian_teacher_default' => 'boolean', 'f.kid_marks_need_confirm' => 'boolean',
            'f.reminder_time_default' => ['nullable', 'regex:/^\d{2}:\d{2}$/'], 'f.reminder_max_default' => 'nullable|integer|min:1|max:6',
            'f.reminder_quiet_from' => ['nullable', 'regex:/^\d{2}:\d{2}$/'], 'f.reminder_quiet_to' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'f.storage_quota_mb' => 'nullable|integer|min:50|max:100000',
        ], [], ['f.asr_daily_minutes' => 'الدقايق في اليوم', 'f.voice_retention_days' => 'أيام حفظ التسجيلات', 'f.auto_review_days' => 'أيام المراجعة']);
        $vals = [];
        foreach (self::KEYS as $k) {
            $v = $this->f[$k] ?? null;
            $vals[$k] = in_array($k, ['voice_enabled', 'guardian_teacher_default', 'kid_marks_need_confirm'], true) ? (bool) $v : (in_array($k, ['asr_daily_minutes', 'voice_retention_days', 'auto_review_days', 'reminder_max_default'], true) && $v !== null && $v !== '' ? (int) $v : ($v === '' ? null : $v));
        }
        $old = GroupContext::run($this->group, function () use ($vals) {
            $s = new Settings;
            $old = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => $s->get($k)])->all();
            $s->setMany($vals);

            return $old;
        });
        $g = Group::find($this->group);
        if ($u->isOwner() && (int) $g->storage_quota_mb !== (int) $this->f['storage_quota_mb']) {
            $old['storage_quota_mb'] = $g->storage_quota_mb;
            $g->update(['storage_quota_mb' => $this->f['storage_quota_mb'] ?: null]);
        }
        activity('groups')->causedBy($u)->performedOn($g)->withProperties(['old' => $old, 'new' => $vals])->log('features changed');
        $this->dispatch('toast', msg: 'اتحفظت الخصائص ✓');
    }

    public function savePlatform(): void
    {
        abort_unless(auth()->user()->isOwner(), 403);
        GroupContext::run(null, fn () => (new Settings)->set('self_signup', (bool) ($this->p['self_signup'] ?? true)));
        activity('owner')->causedBy(auth()->user())->withProperties(['self_signup' => (bool) $this->p['self_signup']])->log('platform settings changed');
        $this->dispatch('toast', msg: 'اتحفظ ✓');
    }

    public function render()
    {
        return view('livewire.admin.features', ['g' => Group::find($this->group),
            'groups' => auth()->user()->isOwner() ? Group::where('type', '!=', 'individual')->orderBy('name')->get(['id', 'name']) : collect()]);
    }
}

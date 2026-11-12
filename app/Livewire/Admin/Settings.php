<?php

namespace App\Livewire\Admin;

use App\Models\ErrorType;
use App\Models\GradeScale;
use App\Services\Settings as S;
use App\Support\Form;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin', ['title' => 'إعدادات الدار'])]
class Settings extends Component
{
    use WithFileUploads;

    #[Url]
    public string $section = 'dar';

    public array $f = [];

    public $logo;

    public array $errorTypes = [];

    public array $grades = [];

    public const SECTIONS = ['dar' => 'بيانات الدار', 'seg' => 'التقسيم', 'plan' => 'الخطة اليومية', 'tasmee' => 'التسميع والدرجات', 'reminders' => 'التذكير (افتراضي للأعضاء)', 'other' => 'أخرى'];

    public const KEYS = [
        'dar' => ['dar_name', 'dar_phone'],
        'seg' => ['default_segment_size', 'short_surah_extra', 'long_ayah_words', 'ayah_part_words', 'min_part_words'],
        'plan' => ['far_review_daily', 'near_review_days', 'daily_new_ayat_cap', 'daily_review_segments_cap', 'week_start', 'plan_direction_default'],
        'tasmee' => ['max_manual_adjust', 'voice_retention_days', 'asr_daily_minutes', 'auto_review_days'],
        'reminders' => ['reminder_time_default', 'reminder_quiet_from', 'reminder_quiet_to', 'reminder_max_default'],
        'other' => ['report_day', 'report_time', 'audio_retention_days', 'audio_offline_cap_mb', 'admin_totp'],
    ];

    public function mount(S $s): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
        foreach (array_merge(...array_values(self::KEYS)) as $k) {
            $this->f[$k] = $s->get($k);
        }
        $this->f['adjust_mode'] = $s->get('max_manual_adjust') === null ? 'unlimited' : ((float) $s->get('max_manual_adjust') == 0.0 ? 'disabled' : 'limit');
        $this->loadLists();
    }

    private function loadLists(): void
    {
        $this->errorTypes = ErrorType::orderBy('sort')->get(['id', 'name_ar', 'cost', 'color', 'sort', 'active'])->toArray();
        $this->grades = GradeScale::orderByDesc('min_score')->get(['id', 'name_ar', 'min_score', 'color'])->toArray();
    }

    public function save(S $s): void
    {
        $d = Form::normalize($this->f, ['fees_enabled', 'admin_totp'], ['dar_phone', 'report_time', 'dar_name']);
        $rules = [
            'dar' => ['f.dar_name' => 'required|string|max:120', 'f.dar_phone' => 'nullable|string|max:30'],
            'seg' => ['f.default_segment_size' => 'required|integer|min:3|max:40', 'f.short_surah_extra' => 'required|integer|min:0|max:20',
                'f.long_ayah_words' => 'required|integer|min:10|max:200', 'f.ayah_part_words' => 'required|integer|min:5|max:100', 'f.min_part_words' => 'required|integer|min:1|max:20'],
            'plan' => ['f.far_review_daily' => 'required|integer|min:0|max:30', 'f.near_review_days' => 'required|integer|min:1|max:30',
                'f.daily_new_ayat_cap' => 'required|integer|min:1|max:300', 'f.daily_review_segments_cap' => 'required|integer|min:1|max:100',
                'f.week_start' => 'required|integer|in:0,1,6', 'f.plan_direction_default' => 'required|in:backward,forward'],
            'reminders' => ['f.reminder_time_default' => ['nullable', 'regex:/^\d{2}:\d{2}$/'], 'f.reminder_quiet_from' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
                'f.reminder_quiet_to' => ['nullable', 'regex:/^\d{2}:\d{2}$/'], 'f.reminder_max_default' => 'nullable|integer|min:1|max:6'],
            'tasmee' => ['f.adjust_mode' => 'required|in:limit,disabled,unlimited', 'f.max_manual_adjust' => 'nullable|numeric|min:0.25|max:10',
                'f.voice_retention_days' => 'required|integer|min:1|max:365', 'f.asr_daily_minutes' => 'required|integer|min:0|max:1440', 'f.auto_review_days' => 'required|integer|min:1|max:60'],
            'other' => ['f.report_day' => 'required|integer|min:0|max:6', 'f.report_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
                'f.audio_retention_days' => 'required|integer|min:7|max:3650', 'f.audio_offline_cap_mb' => 'required|integer|min:20|max:2000'],
        ][$this->section] ?? [];
        $this->f = $d;
        $this->validate($rules, [], ['f.dar_name' => 'اسم الدار']);

        $vals = [];
        foreach (self::KEYS[$this->section] as $k) {
            // UPDATE-02 W2/W3: a group manager only writes HIS group's keys; platform keys (audio retention, offline cap,
            // admin TOTP) belong to the platform owner — otherwise one group would change them for every group
            if (! in_array($k, S::GROUP_KEYS, true) && ! auth()->user()->isOwner()) {
                continue;
            }
            $vals[$k] = $d[$k] ?? null;
        }
        if ($this->section === 'tasmee') {
            $vals['max_manual_adjust'] = match ($d['adjust_mode']) {
                'unlimited' => null, 'disabled' => 0.0, default => (float) ($d['max_manual_adjust'] ?: 2.0),
            };
        }
        if ($this->section === 'dar' && $this->logo) {
            $this->validate(['logo' => 'image|mimes:png,jpg,jpeg,webp|max:1024']);
            $path = $this->logo->store('branding', 'local');
            if ($old = $s->get('dar_logo')) {
                Storage::disk('local')->delete($old);
            }
            $vals['dar_logo'] = $path;
            $this->logo = null;
        }
        $s->setMany($vals);
        $this->dispatch('toast', msg: 'اتحفظت الإعدادات ✓');
    }

    public function removeLogo(S $s): void
    {
        if ($old = $s->get('dar_logo')) {
            Storage::disk('local')->delete($old);
        }
        $s->set('dar_logo', null);
    }

    // ---- error types
    public function saveErrorTypes(): void
    {
        $rows = array_map(fn ($r) => Form::normalize($r, ['active']), $this->errorTypes);
        $this->errorTypes = $rows;
        $this->validate([
            'errorTypes.*.name_ar' => 'required|string|max:40',
            'errorTypes.*.cost' => 'required|numeric|min:0|max:10',
            'errorTypes.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        foreach ($rows as $i => $r) {
            $data = ['name_ar' => $r['name_ar'], 'cost' => $r['cost'], 'color' => strtoupper($r['color']), 'sort' => $i + 1, 'active' => $r['active'] ?? true];
            empty($r['id']) ? ErrorType::create($data) : ErrorType::whereKey($r['id'])->first()?->update($data);
        }
        $this->loadLists();
        $this->dispatch('toast', msg: 'اتحفظت أنواع الأخطاء ✓');
    }

    public function addErrorType(): void
    {
        $this->errorTypes[] = ['id' => null, 'name_ar' => '', 'cost' => 0.5, 'color' => '#55645D', 'active' => true];
    }

    // ---- grade scale
    public function saveGrades(): void
    {
        $rows = array_map(fn ($r) => Form::normalize($r), $this->grades);
        $this->grades = $rows;
        $this->validate([
            'grades.*.name_ar' => 'required|string|max:30',
            'grades.*.min_score' => 'required|numeric|min:0|max:10',
            'grades.*.color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        $keep = [];
        foreach ($rows as $i => $r) {
            $data = ['name_ar' => $r['name_ar'], 'min_score' => $r['min_score'], 'color' => strtoupper($r['color']), 'sort' => $i + 1];
            $m = empty($r['id']) ? GradeScale::create($data) : tap(GradeScale::find($r['id']))->update($data);
            $keep[] = $m->id;
        }
        GradeScale::whereNotIn('id', $keep)->get()->each->delete();
        $this->loadLists();
        $this->dispatch('toast', msg: 'اتحفظ سلم الدرجات ✓');
    }

    public function addGrade(): void
    {
        $this->grades[] = ['id' => null, 'name_ar' => '', 'min_score' => 0, 'color' => '#8A5A0B'];
    }

    public function removeGrade(int $i): void
    {
        unset($this->grades[$i]);
        $this->grades = array_values($this->grades);
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}

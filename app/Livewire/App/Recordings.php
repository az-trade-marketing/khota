<?php

namespace App\Livewire\App;

use App\Models\Child;
use App\Models\HomeRecording;
use App\Notifications\SimpleNotice;
use App\Policies\ChildPolicy;
use App\Services\Quran\QuranRepo;
use App\Services\Usage;
use App\Support\Ar;
use App\Support\Form;
use App\Support\GroupContext;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Parent: record / upload a home recitation (max 10 min / 15 MB, m4a/webm/mp3/ogg, private storage). */
class Recordings extends Component
{
    use WithFileUploads;

    public Child $child;

    public $file;

    public array $f = ['surah' => 114, 'from' => 1, 'to' => 6, 'duration' => null];

    public function mount(Child $child): void
    {
        $u = auth()->user();
        abort_unless(ChildPolicy::guardianLink($u, $child) || $u->can('teach', $child), 403);
        $this->child = $child;
        $last = HomeRecording::where('child_id', $child->id)->latest('id')->first();
        if ($last) {
            $this->f = ['surah' => $last->surah_no, 'from' => $last->ayah_to + 1 <= app(QuranRepo::class)->ayatCount($last->surah_no) ? $last->ayah_to + 1 : 1, 'to' => app(QuranRepo::class)->ayatCount($last->surah_no), 'duration' => null];
        }
    }

    public function save(): void
    {
        $d = Form::normalize($this->f);
        $count = app(QuranRepo::class)->ayatCount((int) $d['surah']);
        $this->f = $d;
        $this->validate([
            'file' => 'required|file|max:15360|mimetypes:audio/mp4,audio/x-m4a,audio/m4a,audio/aac,audio/webm,video/webm,audio/mpeg,audio/mp3,audio/ogg,application/octet-stream',
            'f.surah' => 'required|integer|min:1|max:114', 'f.from' => "required|integer|min:1|max:$count", 'f.to' => "required|integer|gte:f.from|max:$count",
            'f.duration' => 'nullable|integer|max:600',
        ], ['file.max' => 'أقصى حجم ١٥ ميجا (حوالي ١٠ دقايق).', 'f.duration.max' => 'أقصى مدة ١٠ دقايق.'], ['file' => 'التسجيل']);
        // UPDATE-02 W3 guard rails (free platform): per-user upload rate + the group's storage quota
        $key = 'rec-upload:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 12)) {
            $this->addError('file', 'رفعت تسجيلات كتير في الساعة دي. جرّب بعد شوية.');

            return;
        }
        if ($g = GroupContext::group()) {
            $used = Usage::groupStorageBytes($g->id);
            if ($used + $this->file->getSize() > $g->storage_quota_mb * 1048576) {
                $this->addError('file', 'مساحة التسجيلات بتاعة المجموعة خلصت ('.Ar::num(round($g->storage_quota_mb / 1024, 1)).' جيجا). كلم مسؤول المجموعة.');
                activity('quota')->performedOn($g)->withProperties(['used' => $used])->log('recording refused: group storage quota full');

                return;
            }
        }
        RateLimiter::hit($key, 3600);
        $ext = strtolower($this->file->getClientOriginalExtension() ?: 'webm');
        $ext = in_array($ext, ['m4a', 'webm', 'mp3', 'ogg', 'aac', 'mp4'], true) ? $ext : 'webm';
        $path = $this->file->storeAs('recordings/'.$this->child->id, Str::uuid().'.'.$ext, 'local');
        $rec = HomeRecording::create([
            'child_id' => $this->child->id, 'uploaded_by' => auth()->id(), 'surah_no' => $d['surah'], 'ayah_from' => $d['from'], 'ayah_to' => $d['to'],
            'file_path' => $path, 'mime' => $this->file->getMimeType(), 'size_bytes' => $this->file->getSize(), 'duration' => $d['duration'],
        ]);
        activity('recordings')->causedBy(auth()->user())->performedOn($rec)->log('home recording uploaded');
        if ($t = $this->child->halaqa?->teacher) {
            $t->notify(new SimpleNotice('تسجيل جديد من البيت لـ'.$this->child->name, route('app.recordings')));
        }
        $this->file = null;
        $this->dispatch('toast', msg: 'اترفع التسجيل ✓ — المحفظ هيراجعه');
    }

    public function render(QuranRepo $q)
    {
        return view('livewire.app.recordings', [
            'rows' => HomeRecording::where('child_id', $this->child->id)->latest('id')->limit(20)->get(),
            'surahs' => collect($q->surahs())->map(fn ($s) => $s['name_ar'])->all(),
        ])->layout('layouts.app', ['child' => $this->child, 'tab' => null, 'title' => 'تسجيل من البيت']);
    }
}

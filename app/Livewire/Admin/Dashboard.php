<?php

namespace App\Livewire\Admin;

use App\Models\Attendance;
use App\Models\Child;
use App\Models\Evaluation;
use App\Models\Goal;
use App\Models\Halaqa;
use App\Models\HomeRecording;
use App\Models\Recitation;
use App\Models\User;
use App\Services\Settings;
use App\Support\Ar;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'لوحة التحكم'])]
class Dashboard extends Component
{
    public function render()
    {
        $today = now()->toDateString();
        $dow = now()->dayOfWeek;
        $halaqat = Halaqa::where('active', true)->with('teacher')->withCount(['children' => fn ($q) => $q->where('status', 'active')])->orderBy('name')->get();
        $att = Attendance::where('date', $today)->selectRaw('halaqa_id, status, COUNT(*) n')->groupBy('halaqa_id', 'status')->get()->groupBy('halaqa_id');
        $sessions = $halaqat->filter(fn ($h) => in_array($dow, $h->scheduleDays(), true))->values();

        $lastPeriod = Evaluation::where('period', '<', now()->format('Y-m'))->max('period') ?? Evaluation::max('period');
        $byHalaqa = $lastPeriod ? Evaluation::where('period', $lastPeriod)->join('children', 'children.id', '=', 'evaluations.child_id')
            ->selectRaw('children.halaqa_id, AVG(final_score) a, COUNT(*) n')->groupBy('children.halaqa_id')->get()->keyBy('halaqa_id') : collect();

        $risk = Goal::whereIn('forecast_status', ['at_risk', 'behind'])->where('status', 'active')->with('child.halaqa')->get()->map(fn ($g) => [
            'child' => $g->child, 'why' => $g->forecast_status === 'behind' ? 'متأخر عن هدف «'.$g->title.'»' : 'محتاج يسرّع لهدف «'.$g->title.'»',
        ]);
        if ($lastPeriod) {
            $low = Evaluation::where('period', $lastPeriod)->where('final_score', '<', 65)->with('child.halaqa')->orderBy('final_score')->limit(8)->get();
            foreach ($low as $e) {
                if (! $risk->firstWhere('child.id', $e->child_id)) {
                    $risk->push(['child' => $e->child, 'why' => 'تقييم '.Ar::digits($e->final_score).' — '.$e->level]);
                }
            }
        }
        $absent3 = Attendance::where('date', '>=', now()->subDays(10)->toDateString())->where('status', 'absent')
            ->selectRaw('child_id, COUNT(*) n')->groupBy('child_id')->having('n', '>=', 3)->pluck('n', 'child_id');
        foreach (Child::whereIn('id', $absent3->keys())->with('halaqa')->get() as $c) {
            if (! $risk->firstWhere('child.id', $c->id)) {
                $risk->push(['child' => $c, 'why' => 'غاب '.Ar::digits($absent3[$c->id]).' مرات آخر ١٠ أيام']);
            }
        }

        $bytes = (int) HomeRecording::sum('size_bytes');
        $alerts = [];
        if ($b = @file_get_contents(storage_path('app/backup-alert.json'))) {
            $alerts[] = 'النسخة الاحتياطية فشلت: '.(json_decode($b, true)['error'] ?? '');
        }
        if ($q = Cache::get('quran:integrity_failed')) {
            $alerts[] = 'فحص سلامة نص المصحف فشل — راجع السجل.';
        }

        return view('livewire.admin.dashboard', [
            // UPDATE-07 W0: cards of the ACTIVE group (scopes follow the group chip)
            'counts' => [
                'الأطفال' => Child::where('status', 'active')->count(), 'المجموعات الفرعية' => $halaqat->count(),
                'تسميع النهارده' => Recitation::whereDate('recorded_at', $today)->count(),
                'تسميع محتاج مراجعة' => \App\Models\VoiceTasmee::whereIn('status', ['done', 'needs_review'])->whereIn('child_id', Child::query()->select('children.id'))->count(),
                'تسجيلات البيت مستنية' => HomeRecording::where('status', 'pending')->count(),
                'مزامنة اترفضت (٧ أيام)' => \Illuminate\Support\Facades\DB::table('sync_events')->where('status', 'rejected')->where('created_at', '>=', now()->subDays(7))
                    ->whereIn('child_id', Child::query()->select('children.id'))->count(),
            ],
            'owner' => auth()->user()->isOwner() ? ['users' => User::withoutGlobalScopes()->count(), 'groups' => \App\Models\Group::where('type', '!=', 'individual')->count(),
                'individual' => \App\Models\Group::where('type', 'individual')->count(), 'never' => User::withoutGlobalScopes()->whereNull('last_login_at')->count()] : null,
            'sessions' => $sessions, 'att' => $att, 'halaqat' => $halaqat, 'byHalaqa' => $byHalaqa, 'lastPeriod' => $lastPeriod,
            'family' => $byHalaqa->get(null) ?? $byHalaqa->get(''),
            'risk' => $risk->take(12), 'storageMb' => round($bytes / 1048576, 1), 'alerts' => $alerts,
            'setupNeeded' => ! app(Settings::class)->get('setup_done') && $halaqat->isEmpty(),
            'lastLogin' => User::whereNotNull('last_login_at')->count(),
        ]);
    }
}

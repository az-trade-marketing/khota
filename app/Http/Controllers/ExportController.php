<?php

namespace App\Http\Controllers;

use App\Exports\ListExport;
use App\Models\Attendance;
use App\Models\Child;
use App\Models\Evaluation;
use App\Models\Halaqa;
use App\Models\Recitation;
use App\Models\User;
use App\Services\Quran\QuranRepo;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/** Excel export for every admin list (E6). Plain values (western digits) so the sheet stays sortable. */
class ExportController extends Controller
{
    public const LISTS = [
        'children' => 'children.view_all', 'halaqat' => 'halaqat.view_all', 'teachers' => 'users.manage', 'parents' => 'guardians.manage',
        'evaluations' => 'evaluations.view_all', 'recitations' => 'reports.view', 'attendance' => 'attendance.view_all', 'adjusted' => 'reports.view',
    ];

    public function __invoke(Request $r, string $list, QuranRepo $q)
    {
        abort_unless(isset(self::LISTS[$list]) && $r->user()->can(self::LISTS[$list]), 403);
        $period = preg_match('/^\d{4}-\d{2}$/', (string) $r->query('period')) ? $r->query('period') : now()->format('Y-m');
        [$from, $to] = [\Illuminate\Support\Carbon::parse($period.'-01')->startOfDay(), \Illuminate\Support\Carbon::parse($period.'-01')->endOfMonth()];
        [$title, $head, $rows] = match ($list) {
            'children' => ['الأطفال', ['الكود', 'الاسم', 'تاريخ الميلاد', 'السن', 'النوع', 'الحلقة', 'المحفظ', 'أولياء الأمور', 'الحالة', 'تاريخ الانضمام'],
                Child::with('halaqa.teacher', 'guardians')->orderBy('name')->get()->map(fn ($c) => [$c->code, $c->name, $c->birth_date?->toDateString(), $c->ageAt(), $c->gender === 'girl' ? 'بنت' : 'ولد',
                    $c->halaqa?->name ?? 'مع الأسرة', $c->halaqa?->teacher?->name, $c->guardians->map(fn ($g) => $g->name.' '.$g->mobile)->implode(' | '), Child::STATUSES[$c->status] ?? $c->status, $c->joined_at?->toDateString()])->all()],
            'halaqat' => ['الحلقات', ['الحلقة', 'المحفظ', 'الأيام', 'الساعة', 'النوع', 'الأطفال', 'شغالة'],
                Halaqa::with('teacher')->withCount('children')->orderBy('name')->get()->map(fn ($h) => [$h->name, $h->teacher?->name,
                    collect($h->scheduleDays())->map(fn ($d) => \App\Support\Ar::DAYS[$d])->implode('، '), $h->schedule['time'] ?? '', \App\Models\Halaqa::GENDERS[$h->gender] ?? '', $h->children_count, $h->active ? 'نعم' : 'لا'])->all()],
            'teachers', 'parents' => [$list === 'teachers' ? 'المحفظين' : 'أولياء الأمور', ['الاسم', 'الموبايل', 'الإيميل', $list === 'teachers' ? 'الحلقات' : 'الأطفال', 'آخر دخول'],
                User::role($list === 'teachers' ? 'teacher' : 'parent')->with(['halaqat', 'guardianOf'])->orderBy('name')->get()->map(fn ($u) => [$u->name, $u->mobile, $u->email,
                    ($list === 'teachers' ? $u->halaqat : $u->guardianOf)->pluck('name')->implode('، '), $u->last_login_at?->toDateTimeString()])->all()],
            'evaluations' => ['التقييمات '.$period, ['الطفل', 'الحلقة', 'جودة التلاوة', 'الإنجاز', 'التثبيت', 'الالتزام', 'النهائي', 'المستوى', 'مئوي السن', 'مئوي الحلقة', 'مئوي الدار', 'مقفول', 'كلمة المحفظ'],
                Evaluation::where('period', $period)->with('child.halaqa')->orderByDesc('final_score')->get()->map(fn ($e) => [$e->child?->name, $e->child?->halaqa?->name ?? 'مع الأسرة',
                    $e->components['quality'] ?? null, $e->components['achievement'] ?? null, $e->components['retention'] ?? null, $e->components['commitment'] ?? null,
                    $e->final_score, $e->level, $e->percentile_age, $e->percentile_halaqa, $e->percentile_dar, $e->locked_at ? 'نعم' : 'لا', $e->teacher_comment])->all()],
            'recitations', 'adjusted' => [$list === 'adjusted' ? 'الدرجات المعدلة' : 'التسميع '.$period, ['التاريخ', 'الطفل', 'السورة', 'من', 'إلى', 'النوع', 'آلي', 'نهائي', 'معدّل', 'السبب', 'سجّله', 'المصدر'],
                Recitation::with('child', 'recorder')->whereBetween('recorded_at', [$from, $to])->when($list === 'adjusted', fn ($w) => $w->whereRaw('ABS(final_score - auto_score) > 0.001'))
                    ->orderBy('recorded_at')->get()->map(fn ($x) => [$x->recorded_at->toDateTimeString(), $x->child?->name, $q->name($x->surah_no), $x->ayah_from, $x->ayah_to,
                        Recitation::KINDS[$x->kind] ?? $x->kind, $x->auto_score, $x->final_score, $x->isAdjusted() ? 'نعم' : '', $x->adjust_reason, $x->recorder?->name, $x->source])->all()],
            'attendance' => ['الحضور '.$period, ['التاريخ', 'الحلقة', 'الطفل', 'الحالة'],
                Attendance::whereBetween('date', [$from->toDateString(), $to->toDateString()])->join('children', 'children.id', '=', 'attendance.child_id')->join('halaqat', 'halaqat.id', '=', 'attendance.halaqa_id')
                    ->orderBy('date')->get(['attendance.date', 'halaqat.name as h', 'children.name as c', 'attendance.status'])->map(fn ($a) => [$a->date, $a->h, $a->c, Attendance::STATUSES[$a->status] ?? $a->status])->all()],
        };
        activity('exports')->causedBy($r->user())->withProperties(['list' => $list, 'period' => $period])->log('excel export');

        return Excel::download(new ListExport($title, $head, $rows), "khota-$list-$period.xlsx");
    }
}

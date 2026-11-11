<?php

namespace App\Imports;

use App\Exports\ChildrenTemplate;
use App\Models\Child;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\PeopleService;
use App\Support\Ar;
use App\Support\Phone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/** Children import from the template. Report per row; never overwrites existing children (matched by name + birth date). */
class ChildrenImport implements ToCollection
{
    public array $report = ['created' => 0, 'skipped' => 0, 'errors' => [], 'invites' => []];

    public function __construct(private User $by) {}

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            $this->report['errors'][] = 'الملف فاضي';

            return;
        }
        $head = $rows->first()->map(fn ($h) => trim((string) $h))->all();
        if (array_slice($head, 0, 3) !== array_slice(ChildrenTemplate::HEADINGS, 0, 3)) {
            $this->report['errors'][] = 'العناوين مش مطابقة للنموذج — نزّل النموذج واستخدمه زي ما هو.';

            return;
        }
        $halaqat = Halaqa::pluck('id', 'name')->all();
        foreach ($rows->slice(1)->values() as $i => $r) {
            $line = $i + 2;
            $name = trim((string) ($r[0] ?? ''));
            if ($name === '' || str_starts_with($name, '(مثال)')) {
                continue;
            }
            try {
                DB::transaction(function () use ($r, $name, $halaqat) {
                    $birth = $this->date($r[1] ?? null);
                    if (Child::where('name', $name)->when($birth, fn ($q) => $q->whereDate('birth_date', $birth))->exists()) {
                        $this->report['skipped']++;

                        return;
                    }
                    $hName = trim((string) ($r[3] ?? ''));
                    if ($hName !== '' && ! isset($halaqat[$hName])) {
                        throw new \RuntimeException("الحلقة «{$hName}» مش موجودة");
                    }
                    $child = Child::create([
                        'name' => $name, 'birth_date' => $birth, 'gender' => str_contains((string) ($r[2] ?? ''), 'بنت') ? 'girl' : 'boy',
                        'halaqa_id' => $hName !== '' ? $halaqat[$hName] : null, 'joined_at' => $this->date($r[4] ?? null) ?? now()->toDateString(),
                        'notes' => ($r[9] ?? null) ?: null,
                    ]);
                    $pName = trim((string) ($r[5] ?? ''));
                    $pMobile = trim((string) ($r[6] ?? ''));
                    if ($pName !== '' && $pMobile !== '') {
                        if (! Phone::normalize($pMobile)) {
                            throw new \RuntimeException('موبايل ولي الأمر مش صحيح');
                        }
                        $res = app(PeopleService::class)->createWithInvite($pName, $pMobile, 'parent', $this->by);
                        $rel = (string) ($r[7] ?? '');
                        $child->guardians()->syncWithoutDetaching([$res['user']->id => [
                            'relation' => str_contains($rel, 'أم') ? 'mother' : (str_contains($rel, 'أب') ? 'father' : 'guardian'),
                            'is_primary' => true, 'family_teacher' => str_contains((string) ($r[8] ?? ''), 'نعم'),
                        ]]);
                        if ($res['created']) {
                            $this->report['invites'][] = ['name' => $res['user']->name, 'wa' => $res['invite']['wa']];
                        }
                    }
                    $this->report['created']++;
                });
            } catch (\Throwable $e) {
                $this->report['errors'][] = "سطر {$line}: ".$e->getMessage();
            }
        }
    }

    private function date($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return Carbon::instance(Date::excelToDateTimeObject((float) $v))->toDateString();
        }
        try {
            return Carbon::parse(Ar::toWestern((string) $v))->toDateString();
        } catch (\Throwable) {
            throw new \RuntimeException('تاريخ غير مفهوم: '.$v);
        }
    }
}

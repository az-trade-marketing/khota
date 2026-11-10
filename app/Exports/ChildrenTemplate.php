<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Import contract: sheet "الأطفال", these headers EXACTLY; rows starting with "(مثال)" are ignored. */
class ChildrenTemplate implements FromArray, WithHeadings, WithTitle
{
    public const HEADINGS = ['اسم الطفل', 'تاريخ الميلاد (YYYY-MM-DD)', 'النوع (ولد/بنت)', 'الحلقة', 'تاريخ الانضمام', 'اسم ولي الأمر', 'موبايل ولي الأمر', 'صلة القرابة (أب/أم/ولي أمر)', 'ولي الأمر هو المحفظ؟ (نعم/لا)', 'ملاحظات'];

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function array(): array
    {
        return [['(مثال) يوسف أحمد', '2017-03-15', 'ولد', 'حلقة الفجر', '2025-09-01', 'أحمد محمد', '01012345678', 'أب', 'لا', '']];
    }

    public function title(): string
    {
        return 'الأطفال';
    }
}

<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * THE one helper for Arabic-Indic digits, numbers, dates, percentages (UI contract).
 */
class Ar
{
    private const DIGITS = ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩'];

    /** Convert all western digits inside a string; '.' in numbers → '٫'. */
    public static function digits(string|int|float|null $s): string
    {
        if ($s === null) {
            return '';
        }
        $s = (string) $s;
        $s = preg_replace('/(?<=\d)\.(?=\d)/', '٫', $s);

        return strtr($s, self::DIGITS);
    }

    /** Number with up to $dec decimals, trailing zeros trimmed. */
    public static function num(int|float|string|null $n, int $dec = 2): string
    {
        if ($n === null || $n === '') {
            return '';
        }
        $s = number_format((float) $n, $dec, '.', '');
        if (str_contains($s, '.')) {
            $s = rtrim(rtrim($s, '0'), '.');
        }
        if ($s === '-0') {
            $s = '0';
        }

        return self::digits($s);
    }

    public static function pct(int|float|null $n, int $dec = 0): string
    {
        return $n === null ? '' : self::num($n, $dec).'٪';
    }

    /** Western digits from Arabic-Indic / Persian (input normalisation). */
    public static function toWestern(?string $s): ?string
    {
        if ($s === null) {
            return null;
        }

        return strtr($s, array_flip(self::DIGITS) + ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٫' => '.']);
    }

    public const MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    public const DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    public const HIJRI_MONTHS = ['محرم', 'صفر', 'ربيع الأول', 'ربيع الآخر', 'جمادى الأولى', 'جمادى الآخرة', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة'];

    /** Gregorian (default) or Hijri display, per user pref. Storage is always Gregorian. */
    public static function date(?CarbonInterface $d, bool $withDay = false, ?bool $hijri = null): string
    {
        if (! $d) {
            return '';
        }
        $hijri ??= (bool) (auth()->user()?->prefs['hijri'] ?? false);
        $day = $withDay ? self::DAYS[$d->dayOfWeek].' ' : '';
        if ($hijri && class_exists(\IntlDateFormatter::class)) {
            $f = new \IntlDateFormatter('ar_EG@calendar=islamic-umalqura', \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, 'Africa/Cairo', \IntlDateFormatter::TRADITIONAL, 'd MMMM y');
            $out = $f->format($d->getTimestamp());
            if ($out !== false) {
                return $day.self::digits(self::toWestern($out)).' هـ';
            }
        }

        return $day.self::digits($d->day).' '.self::MONTHS[$d->month - 1].' '.self::digits($d->year);
    }

    public static function time(?CarbonInterface $d): string
    {
        if (! $d) {
            return '';
        }
        $h = $d->hour % 12 ?: 12;

        return self::digits($h.':'.$d->format('i')).' '.($d->hour < 12 ? 'ص' : 'م');
    }

    /** Arabic search normalisation (أ/إ/آ→ا, ة→ه, ى→ي, strip tashkeel, digits → western). */
    public static function normalize(?string $s): string
    {
        $s = (string) self::toWestern($s);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}]/u', '', $s);
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي']);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)));
    }

    /** "سنة/سنين" agreement for ages (Egyptian). */
    public static function years(int $n): string
    {
        return self::digits($n).' '.($n >= 3 && $n <= 10 ? 'سنين' : 'سنة');
    }
}

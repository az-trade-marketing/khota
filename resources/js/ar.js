// Arabic search normalisation — mirrors App\Support\Ar::normalize.
const DIG = { '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };
export function normalizeAr(s) {
    return String(s || '')
        .replace(/[٠-٩]/g, (d) => DIG[d])
        .replace(/[ً-ٰٟۖ-ۭـ]/g, '')
        .replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/ؤ/g, 'و').replace(/ئ/g, 'ي')
        .replace(/\s+/g, ' ').trim().toLowerCase();
}
const AR = '٠١٢٣٤٥٦٧٨٩';
export function arDigits(n) { return String(n).replace(/\./g, '٫').replace(/[0-9]/g, (d) => AR[d]); }

export function toWestern(s) { return String(s || '').replace(/[٠-٩]/g, (d) => DIG[d]).replace(/[^0-9]/g, ''); }

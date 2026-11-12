<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Reciter;
use App\Models\User;
use App\Services\Audio\AudioStore;
use App\Services\Audio\RangeTrack;
use App\Services\Quran\QuranRepo;
use App\Services\Settings;
use App\Support\Ar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/** Recitation audio (AUDIO.md §3–4): signed cacheable per-ayah files (Range), per-surah manifest, listening log. */
class AudioController extends Controller
{
    /** Signed (no expiry → stable, cacheable) per-ayah file. BinaryFileResponse handles Range requests. */
    public function file(Request $r, string $slug, string $q, int $surah, int $ayah)
    {
        abort_unless(in_array($q, ['low', 'std'], true), 404);
        abort_unless(self::sameSite($r), 403);
        abort_unless(self::fileAllowed($r, $slug, $surah), 403);
        $rec = Reciter::where('slug', $slug)->where('active', true)->firstOrFail();
        $row = DB::table('ayah_audio')->where(['reciter_id' => $rec->id, 'surah_no' => $surah, 'ayah_no' => $ayah])->first();
        abort_unless($row, 404);
        $path = AudioStore::path($q === 'low' ? $row->path_low : $row->path_std);
        abort_unless(is_file($path), 404);
        $range = (string) $r->headers->get('range');
        // guests get expiring links (members' are stable) → count a guest file once, not every byte range; no session here (W5)
        if (($r->query('expires') || (int) $r->query('e', 0) > 0) && ($range === '' || str_starts_with($range, 'bytes=0-'))) {
            self::countPublic('audio', (int) ($q === 'low' ? $row->bytes_low : $row->bytes_std));
        }

        return response()->file($path, ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'private, max-age=31536000, immutable', 'Accept-Ranges' => 'bytes', 'X-Robots-Tag' => 'noindex']);
    }

    /** Which reciter a viewer uses: own pref → child's suggested → dar default. */
    public static function reciterFor(?User $u, ?Child $c, ?string $asked = null): ?Reciter
    {
        $q = Reciter::where('active', true)->where('verified_pct', '>=', 100);
        foreach ([$asked, $u?->pref('reciter'), $c?->prefs['reciter'] ?? null, $c?->suggested_reciter, app(Settings::class)->get('default_reciter')] as $slug) {
            if ($slug && ($r = (clone $q)->where('slug', $slug)->first())) {
                return $r;
            }
        }

        return (clone $q)->where('is_default', true)->first() ?? $q->orderBy('sort')->first() ?? Reciter::default();
    }

    private function viewer(Request $r, bool $guestOk = false): array
    {
        $u = $r->user();
        $kid = $r->session()->get('kid_child_id') ? Child::find($r->session()->get('kid_child_id')) : null;
        abort_unless($u || $kid || $guestOk, 403);

        return [$u, $kid];
    }

    /** UPDATE-03 W3: no hotlinking — a Referer/Origin from another site is refused (none = direct/app use, allowed). */
    public static function sameSite(Request $r): bool
    {
        $host = $r->getHost();
        foreach (['origin', 'referer'] as $h) {
            $v = (string) $r->headers->get($h);
            if ($v !== '' && parse_url($v, PHP_URL_HOST) !== $host) {
                return false;
            }
        }

        return true;
    }

    public static function countPublic(string $what, int $bytes = 0): void
    {
        try {
            $day = now()->toDateString();
            DB::table('public_usage')->insertOrIgnore(['day' => $day, 'created_at' => now(), 'updated_at' => now()]);
            $q = DB::table('public_usage')->where('day', $day);
            $what === 'visit' ? $q->increment('visits') : $q->incrementEach(['audio_requests' => 1, 'audio_bytes' => $bytes]);
        } catch (\Throwable $e) { /* usage counters never break a page */
        }
    }

    public function manifest(Request $r, int $surah)
    {
        abort_unless(self::sameSite($r), 403);
        [$u, $kid] = $this->viewer($r, true); // UPDATE-03 W3: guests (public Mushaf) get verified reciters only, short-lived URLs
        $guest = ! $u && ! $kid;
        if ($guest) {
            $r->query->remove('child');
        }
        $child = $kid ?? ($r->query('child') ? Child::find($r->query('child')) : null);
        if ($child && $u && ! $kid) {
            abort_unless($u->can('view', $child), 403);
        }
        $rec = self::reciterFor($kid ? null : $u, $child, $r->query('reciter'));
        abort_unless($rec && $surah >= 1 && $surah <= 114, 404);
        if ((float) $rec->verified_pct < 100) {   // UPDATE-01 W3: no partial playback
            return response()->json(['message' => 'التلاوة دي لسه بتتجهز ('.Ar::num($rec->verified_pct, 0).'٪)'], 409);
        }
        $from = max(1, (int) $r->query('from', 1));
        $to = (int) $r->query('to', 999);
        $audio = DB::table('ayah_audio')->where('reciter_id', $rec->id)->where('surah_no', $surah)->whereBetween('ayah_no', [$from, $to])->orderBy('ayah_no')->get(['ayah_no', 'duration_ms']);
        $timings = $rec->has_word_timings ? DB::table('ayah_audio_words')->where('reciter_id', $rec->id)->where('surah_no', $surah)->whereBetween('ayah_no', [$from, $to])->pluck('timings', 'ayah_no') : collect();
        $offsets = [];
        if ($timings->isNotEmpty()) {
            $tOff = DB::table('ayat')->where('surah_no', $surah)->whereBetween('ayah_no', [$from, $to])->pluck('text_offset', 'ayah_no');
            foreach (DB::table('ayah_words')->where('surah_no', $surah)->whereBetween('ayah_no', [$from, $to])->orderBy('ayah_no')->orderBy('word_no')->get(['ayah_no', 'word_no', 'char_start', 'char_end']) as $w) {
                $o = (int) ($tOff[$w->ayah_no] ?? 0);
                $offsets[$w->ayah_no][$w->word_no] = [$w->char_start - $o, $w->char_end - $o];
            }
        }
        $lite = $u?->pref('lite', false);
        $sign = fn (string $q, int $ayah) => $guest
            ? URL::temporarySignedRoute('audio.file', now()->addHours(3), ['slug' => $rec->slug, 'q' => $q, 'surah' => $surah, 'ayah' => $ayah], absolute: false)
            : URL::signedRoute('audio.file', ['slug' => $rec->slug, 'q' => $q, 'surah' => $surah, 'ayah' => $ayah], absolute: false);
        // UPDATE-06 W5 (k=1, current app): ONE token for the surah instead of two 64-hex signatures per ayah (Al-Baqarah 82 → ~30 KB
        // gzip); the app builds the same /audio/… paths. Older cached app code (no k=1) still gets the signed URLs.
        $compact = $r->boolean('k');
        $exp = $guest ? (int) (ceil(now()->addHours(3)->timestamp / 3600) * 3600) : 0;
        $items = $audio->map(function ($a) use ($timings, $offsets, $sign, $compact) {
            $t = isset($timings[$a->ayah_no]) ? json_decode($timings[$a->ayah_no], true) : null;

            return [
                'a' => (int) $a->ayah_no, 'd' => (int) $a->duration_ms,
                ...($compact ? [] : ['u' => $sign('std', $a->ayah_no), 'l' => $sign('low', $a->ayah_no)]),
                // [word, start, end, charStart, charEnd] (offsets in the DISPLAYED ayah text)
                't' => $t ? array_map(fn ($x) => [$x[0], $x[1], $x[2], ...($offsets[$a->ayah_no][$x[0]] ?? [0, 0])], $t) : null,
            ];
        })->values();

        return response()->json([
            'reciter' => ['slug' => $rec->slug, 'name' => $rec->name_ar, 'timings' => $rec->has_word_timings, 'basmala' => $rec->includes_basmala],
            'reciters' => Reciter::where('active', true)->orderBy('sort')->get(['slug', 'name_ar', 'has_word_timings', 'verified_pct'])
                ->map(fn ($x) => [$x->slug, $x->name_ar, $x->has_word_timings, (float) $x->verified_pct >= 100, (int) floor((float) $x->verified_pct)]),
            'surah' => $surah, 'name' => app(QuranRepo::class)->name($surah), 'lite' => (bool) $lite, 'items' => $items,
            ...($compact ? ['src' => ['b' => '/audio/'.$rec->slug.'/', 'q' => 'e='.$exp.'&k='.self::surahToken($rec->slug, $surah, $exp)]] : []),
        ], 200, ['Cache-Control' => 'private, max-age=600'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** UPDATE-06 W5: per-surah access token for the audio files (all ayat, both qualities); $exp 0 = members (stable, cacheable). */
    public static function surahToken(string $slug, int $surah, int $exp): string
    {
        return substr(hash_hmac('sha256', "audio|$slug|$surah|$exp", (string) config('app.key')), 0, 24);
    }

    /** a file request carries either the legacy Laravel signature or the per-surah token (k + e) */
    private static function fileAllowed(Request $r, string $slug, int $surah): bool
    {
        if ($r->query('k') !== null) {
            $exp = (int) $r->query('e', 0);

            return ($exp === 0 || $exp >= now()->timestamp) && hash_equals(self::surahToken($slug, $surah, $exp), (string) $r->query('k'));
        }

        return URL::hasValidRelativeSignature($r);
    }

    public function setReciter(Request $r)
    {
        [$u, $kid] = $this->viewer($r, true);
        if (! $u && ! $kid) {
            return response()->noContent(); // guests keep it in the browser
        }
        $slug = (string) $r->input('reciter');
        abort_unless(Reciter::where('slug', $slug)->where('active', true)->exists(), 422);
        if ($kid) {
            $kid->forceFill(['prefs' => array_merge($kid->prefs ?? [], ['reciter' => $slug])])->save();
        } else {
            $u->setPref('reciter', $slug);
        }

        return response()->noContent();
    }

    /** UPDATE-04 W3: the «كرّر واحفظ» pause the learner chose — seconds 0–120 or «قد طول الآية» x1/x2 — remembered per user and per child. */
    public function setPause(Request $r)
    {
        [$u, $kid] = $this->viewer($r, true);
        $d = $r->validate(['pause' => ['required', 'string', 'regex:/^(x1|x2|\d{1,3})$/'], 'child' => 'nullable|integer']);
        $v = in_array($d['pause'], ['x1', 'x2'], true) ? $d['pause'] : min(120, (int) $d['pause']);
        if ($kid) {
            $kid->forceFill(['prefs' => array_merge($kid->prefs ?? [], ['repeat_pause' => ['_' => $v]])])->save();
        } elseif ($u) {
            $map = (array) ($u->pref('repeat_pause') ?? []);
            $child = (int) ($d['child'] ?? 0);
            if ($child && ($c = Child::find($child)) && $u->can('view', $c)) {
                $map[(string) $child] = $v;
            }
            $map['_'] = $v;
            $u->setPref('repeat_pause', $map);
        }

        return response()->noContent();
    }

    /** Final playback failures from the player (after retries) → admin report (UPDATE-01 W3). */
    public function error(Request $r)
    {
        $d = $r->validate(['reciter' => 'nullable|string|max:60', 'surah' => 'nullable|integer', 'ayah' => 'nullable|integer', 'quality' => 'nullable|string|max:5', 'code' => 'nullable|string|max:40', 'net' => 'nullable|string|max:20']);
        DB::table('audio_errors')->insert(['reciter' => $d['reciter'] ?? null, 'surah_no' => (int) ($d['surah'] ?? 0), 'ayah_no' => (int) ($d['ayah'] ?? 0),
            'quality' => $d['quality'] ?? null, 'code' => $d['code'] ?? null, 'net' => $d['net'] ?? null, 'user_id' => $r->user()?->id,
            'ua' => mb_substr((string) $r->userAgent(), 0, 160), 'created_at' => now(), 'updated_at' => now()]);

        return response()->noContent();
    }

    /** Listening log (one row per child/range/day) + listening task progress (completed range repeats). */
    public function log(Request $r)
    {
        [$u, $kid] = $this->viewer($r, true);
        if (! $u && ! $kid) {
            return response()->noContent(); // public Mushaf: no server writes
        }
        $d = $r->validate(['child' => 'nullable|integer', 'surah' => 'required|integer|min:1|max:114', 'from' => 'required|integer|min:1', 'to' => 'required|integer|min:1',
            'repeats' => 'required|integer|min:0|max:100', 'seconds' => 'required|integer|min:0|max:7200', 'task' => 'nullable|integer']);
        if (empty($d['task'])) {
            return response()->noContent(); // UPDATE-05-ADD1: plain listening records NOTHING (only an explicit listening task is logged)
        }
        $child = $kid ?? (isset($d['child']) ? Child::find($d['child']) : null);
        if (! $child || ($u && ! $kid && ! $u->can('view', $child))) {
            return response()->noContent();
        }
        $key = ['child_id' => $child->id, 'surah_no' => $d['surah'], 'ayah_from' => $d['from'], 'ayah_to' => $d['to'], 'day' => now()->toDateString()];
        $row = DB::table('listening_log')->where($key)->first();
        if ($row) {
            DB::table('listening_log')->where('id', $row->id)->update(['repeats_completed' => $row->repeats_completed + $d['repeats'], 'seconds_listened' => $row->seconds_listened + $d['seconds'], 'updated_at' => now()]);
        } else {
            DB::table('listening_log')->insert($key + ['task_id' => $d['task'] ?? null, 'repeats_completed' => $d['repeats'], 'seconds_listened' => $d['seconds'], 'created_at' => now(), 'updated_at' => now()]);
        }
        if (! empty($d['task']) && $d['repeats'] > 0) {
            $t = DB::table('listening_tasks')->where('id', $d['task'])->where('child_id', $child->id)->first();
            if ($t && ! $t->completed_at) {
                $done = $t->done_repeats + $d['repeats'];
                DB::table('listening_tasks')->where('id', $t->id)->update(['done_repeats' => $done, 'completed_at' => $done >= $t->repeat_range ? now() : null, 'updated_at' => now()]);
            }
        }

        return response()->noContent();
    }

    /**
     * UPDATE-03 W1: build (or reuse) ONE continuous track for the client's play queue → signed URL + timing map.
     * Body: {surah, reciter, q: std|low, items: [{a, from, to, pause}]}.
     */
    public function range(Request $r, RangeTrack $tracks)
    {
        abort_unless(self::sameSite($r), 403);
        [$u, $kid] = $this->viewer($r, true);
        $d = $r->validate(['surah' => 'required|integer|min:1|max:114', 'reciter' => 'nullable|string|max:40', 'q' => 'required|in:std,low',
            'items' => 'required|array|min:1|max:'.RangeTrack::MAX_ITEMS, 'items.*.a' => 'required|integer|min:1|max:286',
            'items.*.from' => 'nullable|integer|min:0', 'items.*.to' => 'nullable|integer|min:0', 'items.*.pause' => 'nullable|integer|min:0|max:120000']);
        $rec = self::reciterFor($kid ? null : $u, $kid, $d['reciter'] ?? null);
        abort_unless($rec && (! ($d['reciter'] ?? null) || $rec->slug === $d['reciter']), 404);
        try {
            $t = $tracks->build($rec, $d['q'], (int) $d['surah'], $d['items']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => 'المدى ده مش متاح كتلاوة متواصلة'], 422);
        }

        return response()->json([
            'url' => URL::temporarySignedRoute('audio.range.file', now()->addHours(12), ['hash' => $t['hash']], absolute: false),
            'map' => $t['map'], 'duration' => $t['duration'], 'reciter' => $rec->slug,
        ])->header('Cache-Control', 'no-store');
    }

    /** UPDATE-03 W1: silent pause between repetitions (chain mode) — played through the same element, never a timer. */
    public function silence(string $q, int $ms, RangeTrack $tracks)
    {
        abort_unless(isset(RangeTrack::FORMATS[$q]) && $ms >= 250 && $ms <= 120000 && $ms % 250 === 0, 404);

        return response()->file($tracks->silence($q, $ms), ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    public function rangeFile(Request $r, string $hash)
    {
        abort_unless(self::sameSite($r), 403);
        abort_unless(preg_match('/^[a-f0-9]{40}$/', $hash), 404);
        $f = RangeTrack::dir()."/$hash.mp3";
        abort_unless(is_file($f), 404);

        return response()->file($f, ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'private, max-age=43200', 'Accept-Ranges' => 'bytes', 'X-Robots-Tag' => 'noindex']);
    }
}

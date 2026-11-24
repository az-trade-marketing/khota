<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\VoiceTasmee;
use App\Services\Asr\VoiceTasmeeService;
use App\Services\Kid\KidAccount;
use App\Services\Plan\PlanMarks;
use App\Services\Plan\PlanService;
use App\Services\Quran\QuranRepo;
use App\Policies\ChildPolicy;
use App\Support\Ar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

/** Child view (CLAUDE.md §3): never shows peers; reached by PIN (shared device) or from the parent account. */
class KidController extends Controller
{
    public function loginForm(Request $request)
    {
        if (KidAccount::fromDevice($request->cookie(KidAccount::COOKIE))) {
            return redirect()->route('kid.home'); // this device is still signed in
        }

        return view('kid.login');
    }

    /** Code (CH-0001) or — UPDATE-08 W4 — the child's username, + the 4-digit PIN. */
    public function login(Request $request)
    {
        $d = $request->validate(['code' => 'required|string|max:24', 'pin' => 'required|string|size:4'], [], ['code' => 'اسم الدخول', 'pin' => 'الرمز']);
        $code = strtoupper(trim(Ar::toWestern($d['code'])));
        if (preg_match('/^\d+$/', $code)) {
            $code = 'CH-'.str_pad($code, 4, '0', STR_PAD_LEFT);
        }
        $key = 'kidpin:'.$code;
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts('kidpin-ip:'.$request->ip(), 30)) {
            throw ValidationException::withMessages(['pin' => 'محاولات كتير. استنى ربع ساعة.']);
        }
        $q = Child::withoutGlobalScopes()->whereNull('deleted_at')->whereNotNull('child_pin_hash');
        $child = str_starts_with($code, 'CH-') ? (clone $q)->where('code', $code)->first()
            : (clone $q)->where('kid_account', true)->where('kid_username', KidAccount::normalizeUsername($d['code']))->first();
        if (! $child || ! Hash::check(Ar::toWestern($d['pin']), $child->child_pin_hash)) {
            RateLimiter::hit($key, 900);
            RateLimiter::hit('kidpin-ip:'.$request->ip(), 900);
            throw ValidationException::withMessages(['pin' => 'اسم الدخول أو الرمز مش صحيح.']);
        }
        RateLimiter::clear($key);
        activity('kid')->performedOn($child)->log('child pin login');

        return $this->signIn($request, $child, 'pin');
    }

    /** UPDATE-08 W4: scanning the QR the adult shows / prints signs this device in (until the QR is changed or the account is closed). */
    public function qr(Request $request, string $token)
    {
        $child = KidAccount::byToken($token);
        if (! $child) {
            RateLimiter::hit('kidqr:'.$request->ip(), 900);

            return redirect()->route('kid.login')->withErrors(['pin' => 'الكود ده اتغيّر أو اتقفل — اطلب من ولي أمرك كود جديد.']);
        }
        activity('kid')->performedOn($child)->log('child qr login');

        return $this->signIn($request, $child, 'qr');
    }

    private function signIn(Request $request, Child $child, string $via)
    {
        $request->session()->regenerate();
        $request->session()->put(['kid_child_id' => $child->id, 'kid_via' => $via, 'kid_sig' => KidAccount::deviceValue($child)]);
        $res = redirect()->route('kid.home');
        // the device stays signed in (child account): a long-lived cookie bound to the current PIN / QR
        if ($child->kid_account) {
            $res->withCookie(cookie(KidAccount::COOKIE, KidAccount::deviceValue($child), KidAccount::COOKIE_DAYS * 1440, '/', null, $request->isSecure(), true, false, 'lax'));
        }

        return $res;
    }

    /** «سمّع بصوتك» for the child: only parts of TODAY's plan; the recording goes to the responsible adult. */
    public function voice(Request $request, PlanService $p, QuranRepo $quran)
    {
        $c = $request->attributes->get('kid');
        $parts = $this->planParts($c, $p, $quran);
        $sel = $parts[(int) $request->query('i', 0)] ?? ($parts[0] ?? null);
        $gid = KidAccount::groupId($c);
        $on = config('asr.enabled') && \App\Support\GroupContext::run($gid, fn () => (bool) (new \App\Services\Settings)->get('voice_enabled', true));

        return view('kid.voice', ['c' => $c, 'parts' => $parts, 'sel' => $sel, 'i' => array_search($sel, $parts, true),
            'adult' => KidAccount::responsible($c), 'on' => $on && KidAccount::responsible($c),
            'consent' => VoiceTasmeeService::consented($c),
            'cfg' => $sel ? ['kid' => true, 'items' => $sel['s'].':'.$sel['from'].'-'.$sel['to'].':'.$sel['kind'],
                'startUrl' => route('kid.voice.start'), 'chunkUrl' => url('/kid/home/voice/__ID__/chunk'),
                'finishUrl' => url('/kid/home/voice/__ID__/finish'), 'statusUrl' => url('/kid/home/voice/__ID__/status')] : null,
            'recent' => VoiceTasmee::where('child_id', $c->id)->where('by_child', true)->latest('id')->limit(5)->get()]);
    }

    private function planParts(Child $c, PlanService $p, QuranRepo $quran): array
    {
        $plan = $p->today($c);
        $out = [];
        foreach (PlanMarks::items($plan) as $kind => $items) {
            foreach ($items as $it) {
                $out[] = ['s' => (int) $it['surah'], 'from' => (int) $it['from'], 'to' => (int) $it['to'], 'kind' => $kind, 'name' => $quran->name((int) $it['surah'])];
            }
        }

        return $out;
    }

    public function voiceStart(Request $request, PlanService $p, QuranRepo $quran, VoiceTasmeeService $svc)
    {
        $c = $request->attributes->get('kid');
        $items = TasmeeController::parseItems((string) $request->input('items', ''), $quran);
        $allowed = collect($this->planParts($c, $p, $quran))->map(fn ($x) => $x['s'].':'.$x['from'].'-'.$x['to']);
        abort_if(! $items || collect($items)->contains(fn ($x) => ! $allowed->contains($x['s'].':'.$x['from'].'-'.$x['to'])), 422, 'ده مش من خطة النهارده');
        $v = $svc->startForChild($c, $items, (string) $request->input('mime', 'audio/webm'));
        activity('kid')->performedOn($c)->withProperties(['voice' => $v->id])->log('child voice recording started');

        return response()->json(['id' => $v->id, 'size' => 0]);
    }

    private function ownVoice(Request $request, VoiceTasmee $voice): VoiceTasmee
    {
        abort_unless((int) $voice->child_id === (int) $request->attributes->get('kid')->id && $voice->by_child, 404);

        return $voice;
    }

    public function voiceChunk(Request $request, VoiceTasmee $voice, VoiceTasmeeService $svc)
    {
        return response()->json(['size' => $svc->append($this->ownVoice($request, $voice), (int) $request->header('X-Offset', '0'), (string) $request->getContent())]);
    }

    public function voiceFinish(Request $request, VoiceTasmee $voice, VoiceTasmeeService $svc)
    {
        $svc->finish($this->ownVoice($request, $voice));

        return response()->json(['status' => $voice->fresh()->status, 'url' => route('kid.voice')]);
    }

    public function voiceStatus(Request $request, VoiceTasmee $voice)
    {
        $v = $this->ownVoice($request, $voice);

        return response()->json(['status' => $v->status, 'label' => VoiceTasmee::STATUS[$v->status] ?? $v->status, 'url' => route('kid.voice'),
            'ahead' => $v->status === 'queued' ? VoiceTasmee::where('status', 'queued')->where('id', '<', $v->id)->count() : 0]);
    }

    public function enter(Request $request, Child $child)
    {
        abort_unless(ChildPolicy::guardianLink($request->user(), $child) && ChildPolicy::hasConsent($request->user(), $child), 403);
        $request->session()->put(['kid_child_id' => $child->id, 'kid_via' => 'parent']);

        return redirect()->route('kid.home');
    }

    public function home(Request $request)
    {
        $child = $request->attributes->get('kid');

        // UPDATE-09 W1: the child account opens on its «النهارده» (the same hero, kid look, «ابدأ» only)
        return view('v2.kid-today', ['child' => $child, 'card' => app(\App\Services\Plan\TodayCard::class)->for($child)]);
    }

    /** Leaving the child view from a parent session requires the parent's password (shared phone). */
    public function exit(Request $request)
    {
        if ($request->session()->get('kid_via') === 'parent' && Auth::check()) {
            $request->validate(['password' => 'required|current_password'], ['password.current_password' => 'كلمة السر مش صحيحة.']);
            $request->session()->forget(['kid_child_id', 'kid_via', 'kid_sig']);

            return redirect()->route('home');
        }
        $request->session()->forget(['kid_child_id', 'kid_via', 'kid_sig']);

        return redirect()->route('kid.login')->withoutCookie(KidAccount::COOKIE);
    }
}

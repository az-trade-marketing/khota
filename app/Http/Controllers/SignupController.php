<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Individual\IndividualAccount;
use App\Services\Individual\OpenSignup;
use App\Services\WhatsApp\Sender;
use App\Support\Ar;
use App\Support\Credential;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * UPDATE-08 W3 «سجّل» — open self sign-up for EVERY type (ولي أمر / أسرة / محفظ / مسجد / دار / فرد), no approval.
 * A reachable contact is mandatory and VERIFIED by a 6-digit code: the mobile by WhatsApp when configured, else the
 * e-mail (then required). One account per mobile / e-mail; honeypot + too-fast + rate limits. The owner reviews later.
 */
class SignupController extends Controller
{
    public function show(Request $r)
    {
        abort_unless(app(\App\Services\Settings::class)->get('self_signup', true), 404);
        $r->session()->put('su_shown', now()->timestamp);

        return view('auth.signup', ['type' => array_key_exists((string) $r->query('type'), OpenSignup::TYPES) ? $r->query('type') : null,
            'waVerify' => app(Sender::class)->configured('otp')]);
    }

    public function store(Request $r, OtpService $otp)
    {
        abort_unless(app(\App\Services\Settings::class)->get('self_signup', true), 404);
        $shown = (int) $r->session()->pull('su_shown', 0);
        if ($r->filled('website') || ($shown && now()->timestamp - $shown < 4)) {
            return redirect()->route('signup.show'); // bots: silently nothing
        }
        $waVerify = app(Sender::class)->configured('otp');
        $r->merge(['mobile' => Ar::toWestern((string) $r->input('mobile')), 'age' => Ar::toWestern((string) $r->input('age')) ?: null,
            'password' => Credential::normalize((string) $r->input('password')), 'password_confirmation' => Credential::normalize((string) $r->input('password_confirmation')),
            'email' => trim((string) $r->input('email')) ?: null]);
        $d = $r->validate([
            'type' => 'required|in:'.implode(',', array_keys(OpenSignup::TYPES)),
            'name' => 'required|string|min:2|max:80', 'mobile' => 'required|string|max:20',
            'email' => ($waVerify ? 'nullable' : 'required').'|email|max:120',
            'group_name' => 'nullable|string|max:120',
            'age' => 'required_if:type,individual|nullable|integer|min:'.IndividualAccount::MIN_AGE.'|max:100', 'gender' => 'required_if:type,individual|nullable|in:boy,girl',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()], 'agree' => 'accepted',
        ], ['age.min' => 'أقل سن ١٦ سنة — الأصغر بيضيفه ولي أمره.', 'agree.accepted' => 'لازم توافق على الشروط وسياسة الخصوصية.',
            'email.required' => 'اكتب إيميلك — هنبعتلك عليه رمز التأكيد.'],
            ['name' => 'الاسم', 'mobile' => 'رقم الموبايل', 'email' => 'الإيميل', 'age' => 'السن', 'password' => 'كلمة السر', 'group_name' => 'اسم المجموعة']);
        $mobile = Phone::normalize($d['mobile']);
        if (! $mobile) {
            return back()->withInput($r->except('password', 'password_confirmation'))->withErrors(['mobile' => 'رقم الموبايل مش صحيح (رقم مصري ١١ رقم).']);
        }
        $email = $d['email'] ? mb_strtolower($d['email']) : null;
        if (User::withoutGlobalScopes()->where('mobile', $mobile)->exists() || ($email && User::withoutGlobalScopes()->where('email', $email)->exists())) {
            return back()->withInput($r->except('password', 'password_confirmation'))->withErrors(['mobile' => 'الرقم أو الإيميل ده عنده حساب بالفعل — ادخل من صفحة الدخول (أو «نسيت كلمة السر»).']);
        }
        $channel = config('khota.otp_fake') ? 'fake' : ($waVerify ? 'whatsapp' : 'mail');
        $to = $channel === 'whatsapp' ? $mobile : ($email ?? $mobile);
        $res = $otp->send('signup', $to, $channel, null, $r->ip());
        if (! $res['ok']) {
            return back()->withInput($r->except('password', 'password_confirmation'))->withErrors(['email' => $res['error'] ?? 'معرفناش نبعت الرمز — جرّب تاني.']);
        }
        $r->session()->put('signup', ['d' => ['type' => $d['type'], 'name' => trim($d['name']), 'mobile' => $mobile, 'email' => $email, 'group_name' => $d['group_name'] ?? null,
            'age' => $d['age'] ?? null, 'gender' => $d['gender'] ?? null, 'password' => Hash::make($d['password'])], 'to' => $to, 'via' => $channel === 'fake' ? 'mail' : $channel, 'at' => now()->timestamp]);

        return redirect()->route('signup.verify');
    }

    public function verifyForm(Request $r)
    {
        $s = $r->session()->get('signup') ?? abort(404);
        $masked = str_contains($s['to'], '@') ? preg_replace('/(?<=.).(?=[^@]*@)/u', '•', $s['to']) : '•••'.substr($s['to'], -3);

        return view('auth.signup-verify', ['masked' => $masked, 'via' => $s['via']]);
    }

    public function verify(Request $r, OtpService $otp, OpenSignup $open)
    {
        $s = $r->session()->get('signup') ?? abort(404);
        $r->validate(['code' => 'required|string|max:12'], [], ['code' => 'الرمز']);
        if (now()->timestamp - $s['at'] > OtpService::TTL + 120 || ! $otp->verify('signup', $s['to'], (string) $r->input('code'))) {
            return back()->withErrors(['code' => 'الرمز غلط أو انتهى — ارجع واطلب رمز جديد.']);
        }
        if (User::withoutGlobalScopes()->where('mobile', $s['d']['mobile'])->exists()) { // double submit
            return redirect()->route('login');
        }
        $res = $open->create($s['d'], $s['via']);
        $r->session()->forget('signup');
        Auth::login($res['user'], true);
        $r->session()->regenerate();
        $r->session()->put('auth_at', time());
        $r->session()->put('group_id', $res['group']->id);
        $res['user']->setPref('group_id', $res['group']->id);
        $res['user']->setPref('terms_accepted', ['v' => config('khota.legal_version'), 'at' => now()->toIso8601String()]); // UPDATE-08 W8

        return redirect($res['home'])->with('status', 'أهلًا بيك في «خُطى» ✓ — حسابك جاهز.');
    }
}

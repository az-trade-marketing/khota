<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\OtpService;
use App\Services\Notify\Notifier;
use App\Support\Credential;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * UPDATE-08 W2 «نسيت كلمة السر» self-service: mobile or e-mail → a 6-digit code on a CONFIGURED channel (e-mail now;
 * WhatsApp when Nasser's number + templates exist) → new password. The same answer whether or not the account exists
 * (no enumeration). Without any channel the page explains the old way (ask the group manager / WhatsApp the Dar).
 */
class PasswordResetController extends Controller
{
    public function form()
    {
        return view('auth.forgot');
    }

    public function send(Request $r, OtpService $otp, Notifier $n)
    {
        $r->validate(['login' => 'required|string|max:120']);
        $login = trim(\App\Support\Ar::toWestern((string) $r->input('login')));
        $dest = OtpService::dest($login);
        $u = User::withoutGlobalScopes()->where(str_contains($dest, '@') ? 'email' : 'mobile', $dest)->where('is_active', true)->first();
        $ch = $u ? $n->channels($u->email, $u->mobile) : ['mail' => false, 'whatsapp' => false];
        $channel = config('khota.otp_fake') ? 'fake' : ($ch['mail'] ? 'mail' : ($ch['whatsapp'] ? 'whatsapp' : null));
        if ($u && $channel) {
            $to = $channel === 'whatsapp' ? $u->mobile : ($channel === 'mail' ? $u->email : $dest);
            $res = $otp->send('reset', $to, $channel, $u->id, $r->ip());
            if (! $res['ok']) {
                return back()->withErrors(['login' => $res['error'] ?? 'حصلت مشكلة — جرّب تاني.'])->withInput();
            }
            activity('auth')->performedOn($u)->withProperties(['channel' => $channel])->log('password reset code sent');
            $r->session()->put('pwreset', ['uid' => $u->id, 'dest' => $to, 'at' => time()]);
        } else {
            $r->session()->put('pwreset', ['uid' => null, 'dest' => $dest, 'at' => time()]); // same page either way
        }
        $masked = $channel === 'mail' && $u ? preg_replace('/(?<=.).(?=[^@]*@)/u', '•', $u->email) : ($u && $channel === 'whatsapp' ? '•••'.substr((string) $u->mobile, -3) : null);

        return redirect()->route('password.forgot.code')->with('masked', $masked)->with('nochannel', $u && ! $channel);
    }

    public function codeForm(Request $r)
    {
        abort_unless($r->session()->has('pwreset'), 404);

        return view('auth.forgot-code');
    }

    public function reset(Request $r, OtpService $otp)
    {
        $s = $r->session()->get('pwreset') ?? abort(404);
        $r->merge(['password' => Credential::normalize((string) $r->input('password')), 'password_confirmation' => Credential::normalize((string) $r->input('password_confirmation'))]);
        $r->validate(['code' => 'required|string|max:12', 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]],
            [], ['code' => 'الرمز', 'password' => 'كلمة السر']);
        if (! $s['uid'] || time() - $s['at'] > OtpService::TTL + 60 || ! $otp->verify('reset', $s['dest'], (string) $r->input('code'))) {
            return back()->withErrors(['code' => 'الرمز غلط أو انتهى — اطلب رمز جديد.']);
        }
        $u = User::withoutGlobalScopes()->findOrFail($s['uid']);
        $u->forceFill(['password' => $r->input('password'), 'must_change_password' => false, 'temp_password_expires_at' => null, 'failed_logins' => 0, 'locked_until' => null,
            'password_changed_at' => now()])->save();
        $u->setPref('force_logout_at', time()); // other devices sign in again
        activity('auth')->performedOn($u)->causedBy($u)->log('password reset by code');
        $r->session()->forget('pwreset');

        return redirect()->route('login')->with('status', 'اتغيّرت كلمة السر ✓ — ادخل بالجديدة.');
    }
}

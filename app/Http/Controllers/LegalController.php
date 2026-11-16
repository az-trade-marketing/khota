<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Account\AccountDeletion;
use App\Services\Auth\OtpService;
use App\Support\Ar;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * UPDATE-08 W8 legal pages (Arabic + English, versioned by date): الخصوصية · الشروط · الحقوق والمصادر · حذف الحساب · تواصل.
 * Account deletion works from inside the app (password) AND from the public page (one-time code to the account's e-mail /
 * WhatsApp) — Google Play needs a web link that works without the app.
 */
class LegalController extends Controller
{
    public function page(string $page)
    {
        return view('legal.'.$page, ['page' => $page, 'version' => config('khota.legal_version')]);
    }

    public function deletion(Request $r)
    {
        return view('legal.delete', ['page' => 'delete', 'version' => config('khota.legal_version'), 'u' => $r->user(),
            'pending' => $r->user() ? AccountDeletion::pending($r->user()) : false, 'step' => $r->session()->get('del_to') ? 'code' : 'start',
            'grace' => AccountDeletion::GRACE_DAYS]);
    }

    /** Signed in: password + typed confirmation. */
    public function deleteMine(Request $r, AccountDeletion $del)
    {
        $u = $r->user() ?? abort(403);
        $r->validate(['password' => 'required|current_password', 'confirm' => 'required|in:احذف,احذف حسابي'],
            ['password.current_password' => 'كلمة السر مش صحيحة.', 'confirm.in' => 'اكتب «احذف» عشان نتأكد.']);
        if ($u->isOwner() || $u->protected) {
            return back()->withErrors(['confirm' => 'الحساب ده مينفعش يتمسح من هنا — كلمنا.']);
        }
        $del->request($u, 'app');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('legal.delete')->with('status', 'وصل طلبك ✓ — حسابك اتقفل، وهيتمسح نهائي بعد '.Ar::digits(AccountDeletion::GRACE_DAYS).' أيام.');
    }

    /** Without the app: the account's mobile or e-mail → a 6-digit code to the account's e-mail (or WhatsApp when configured). */
    public function sendCode(Request $r, OtpService $otp)
    {
        $r->validate(['contact' => 'required|string|max:120'], [], ['contact' => 'الموبايل أو الإيميل']);
        $c = trim(Ar::toWestern((string) $r->input('contact')));
        $u = str_contains($c, '@') ? User::withoutGlobalScopes()->where('email', mb_strtolower($c))->first()
            : (($m = Phone::normalize($c)) ? User::withoutGlobalScopes()->where('mobile', $m)->first() : null);
        $wa = app(\App\Services\WhatsApp\Sender::class)->configured('otp');
        $channel = config('khota.otp_fake') ? 'fake' : ($u && $u->email ? 'mail' : ($u && $u->mobile && $wa ? 'whatsapp' : null));
        // the same answer whether the account exists or not (no account discovery)
        if ($u && $channel && ! $u->isOwner() && ! $u->protected) {
            $to = $channel === 'whatsapp' ? $u->mobile : ($u->email ?? $u->mobile);
            $res = $otp->send('delete', $to, $channel, $u->id, $r->ip());
            if (! $res['ok']) {
                return back()->withErrors(['contact' => $res['error'] ?? 'جرّب تاني بعد شوية.']);
            }
            $r->session()->put('del_to', ['to' => $to, 'uid' => $u->id, 'at' => now()->timestamp]);
        } else {
            $r->session()->put('del_to', ['to' => null, 'uid' => null, 'at' => now()->timestamp]);
        }

        return redirect()->route('legal.delete')->with('status', 'لو الحساب ده عندنا وعليه إيميل، هيوصله رمز من ٦ أرقام دلوقتي.');
    }

    public function confirmCode(Request $r, OtpService $otp, AccountDeletion $del)
    {
        $s = $r->session()->get('del_to') ?? abort(404);
        $r->validate(['code' => 'required|string|max:12'], [], ['code' => 'الرمز']);
        if (! $s['to'] || now()->timestamp - $s['at'] > OtpService::TTL + 120 || ! $otp->verify('delete', $s['to'], (string) $r->input('code'))) {
            return back()->withErrors(['code' => 'الرمز غلط أو انتهى.']);
        }
        $r->session()->forget('del_to');
        $del->request(User::withoutGlobalScopes()->findOrFail($s['uid']), 'web');

        return redirect()->route('legal.delete')->with('status', 'وصل طلبك ✓ — الحساب اتقفل، وهيتمسح نهائي بعد '.Ar::digits(AccountDeletion::GRACE_DAYS).' أيام.');
    }

    public function restart(Request $r)
    {
        $r->session()->forget('del_to');

        return redirect()->route('legal.delete');
    }
}

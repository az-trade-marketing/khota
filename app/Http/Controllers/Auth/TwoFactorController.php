<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TwoFactorController extends Controller
{
    public function show(Request $r)
    {
        $u = $r->user();
        $setup = ! $u->totp_secret;
        if ($setup && ! $r->session()->has('totp_pending')) {
            $r->session()->put('totp_pending', Totp::secret());
        }
        $secret = $setup ? $r->session()->get('totp_pending') : null;

        return view('auth.twofactor', [
            'setup' => $setup, 'secret' => $secret,
            'qr' => $secret ? QrCode::format('svg')->size(180)->margin(1)->generate(Totp::uri($secret, $u->email ?? $u->mobile)) : null,
        ]);
    }

    public function verify(Request $r)
    {
        $r->validate(['code' => 'required|string|max:10']);
        $u = $r->user();
        $key = '2fa:'.$u->id;
        abort_if(RateLimiter::tooManyAttempts($key, 6), 429);
        $secret = $u->totp_secret ? decrypt($u->totp_secret) : $r->session()->get('totp_pending');
        if (! $secret || ! Totp::verify($secret, $r->input('code'))) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['code' => 'الكود مش صحيح.']);
        }
        RateLimiter::clear($key);
        if (! $u->totp_secret) {
            $u->forceFill(['totp_secret' => encrypt($secret)])->save();
            $r->session()->forget('totp_pending');
            activity('auth')->causedBy($u)->log('totp enabled');
        }
        $r->session()->put('2fa_ok', true);

        return redirect()->intended(route('home'));
    }
}

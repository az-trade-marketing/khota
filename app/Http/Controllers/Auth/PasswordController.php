<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Credential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /** UPDATE-04 W0: forced change right after a login in THIS session (≤ 2 h) → no «current password» field. */
    private static function proven(Request $r): bool
    {
        $t = (int) $r->session()->get('pw_proven_at', 0);

        return $r->user()->must_change_password && $t && now()->timestamp - $t < 7200;
    }

    public function show(Request $request)
    {
        return view('auth.change-password', ['askCurrent' => ! self::proven($request)]);
    }

    public function save(Request $request)
    {
        $user = $request->user();
        // UPDATE-04 W0 root cause: a double tap sent the form twice — the 1st POST changed the password, the 2nd (same data,
        // the temp password as «current») then failed and the browser showed «كلمة السر الحالية مش صحيحة» after a SUCCESS.
        // A resubmission of the password that was just saved = success.
        if (! $user->must_change_password && $user->password_changed_at && $user->password_changed_at->gt(now()->subMinutes(2))
            && collect(Credential::candidates((string) $request->input('password')))->contains(fn ($p) => Hash::check($p, $user->password))) {
            return redirect()->route('home')->with('status', 'اتغيرت كلمة السر ✓');
        }
        $askCurrent = ! self::proven($request);
        $request->validate([
            'current_password' => [$askCurrent ? 'required' : 'nullable', 'string', function ($attr, $value, $fail) use ($request, $askCurrent) {
                if (! $askCurrent) {
                    return;
                }
                // HOTFIX-01 rule: raw input first, then the normalised form (Arabic digits, spaces, bidi marks)
                foreach (Credential::candidates((string) $value) as $c) {
                    if (Hash::check($c, $request->user()->password)) {
                        return;
                    }
                }
                $fail('كلمة السر الحالية مش صحيحة.');
            }],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'كلمة السر الحالية مش صحيحة.',
        ], ['password' => 'كلمة السر الجديدة', 'current_password' => 'كلمة السر الحالية']);

        if (Hash::check(Credential::normalize($request->input('password')), $user->password)) {
            return back()->withErrors(['password' => 'اختار كلمة سر مختلفة عن الحالية.']);
        }
        $user->forceFill([
            'password' => Credential::normalize($request->input('password')),
            'must_change_password' => false, 'temp_password_expires_at' => null,
            'password_changed_at' => now(),
        ])->save();
        $request->session()->forget('pw_proven_at');
        activity('auth')->causedBy($user)->log('password changed');

        return redirect()->route('home')->with('status', 'اتغيرت كلمة السر ✓');
    }
}

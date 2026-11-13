<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Ar;
use App\Support\Credential;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login = email OR Egyptian mobile + password (CLAUDE.md §3).
 * Rate limit 10/min per IP+login; lock after 8 consecutive failures for 15 minutes.
 */
class LoginController extends Controller
{
    public const MAX_FAILURES = 8;

    public const LOCK_MINUTES = 15;

    public function show()
    {
        return view('auth.login');
    }

    public static function findUser(string $login): ?User
    {
        $login = trim((string) Ar::toWestern($login));
        if (str_contains($login, '@')) {
            return User::withoutGlobalScopes()->where('email', mb_strtolower($login))->first();
        }
        $m = Phone::normalize($login);

        return $m ? User::withoutGlobalScopes()->where('mobile', $m)->first() : null;
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['login' => 'الموبايل أو الإيميل', 'password' => 'كلمة السر']);

        $key = 'login:'.sha1(mb_strtolower($data['login']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['login' => 'محاولات كتير. استنى دقيقة وجرب تاني.']);
        }
        RateLimiter::hit($key, 60);

        $user = self::findUser($data['login']);
        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            $mins = (int) ceil(now()->diffInSeconds($user->locked_until) / 60);
            throw ValidationException::withMessages(['login' => 'الحساب مقفول مؤقتًا بسبب محاولات غلط. جرب بعد '.Ar::digits($mins).' دقيقة.']);
        }

        $ok = false;
        if ($user && $user->is_active) {
            foreach (Credential::candidates($data['password']) as $candidate) {
                if (Auth::validate(['id' => $user->id, 'password' => $candidate])) {
                    $ok = true;
                    break;
                }
            }
        }
        if (! $ok) {
            if ($user) {
                $fails = $user->failed_logins + 1;
                $user->forceFill([
                    'failed_logins' => $fails >= self::MAX_FAILURES ? 0 : $fails,
                    'locked_until' => $fails >= self::MAX_FAILURES ? now()->addMinutes(self::LOCK_MINUTES) : null,
                ])->saveQuietly();
                if ($fails >= self::MAX_FAILURES) {
                    activity('auth')->performedOn($user)->log('account locked after failed logins');
                }
            }
            throw ValidationException::withMessages(['login' => 'البيانات مش صحيحة.']);
        }

        // UPDATE-02 W1: an onboarding temp password that was never used expires (owner re-issues it)
        if ($user->must_change_password && $user->temp_password_expires_at && $user->temp_password_expires_at->isPast()) {
            throw ValidationException::withMessages(['login' => 'الباسورد المؤقت ده انتهى. كلم مسؤول المجموعة يبعتلك واحد جديد.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember', true));
        $request->session()->regenerate();
        $request->session()->put('auth_at', time()); // UPDATE-07 W0: compared with the owner's «force logout» cut-off
        // UPDATE-04 W0: the user just proved the temp password — the forced change screen won't ask for it again
        if ($user->must_change_password) {
            $request->session()->put('pw_proven_at', now()->timestamp);
        }
        $user->forceFill(['failed_logins' => 0, 'locked_until' => null, 'last_login_at' => now()])->saveQuietly();
        activity('auth')->causedBy($user)->log('login');

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

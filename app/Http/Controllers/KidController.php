<?php

namespace App\Http\Controllers;

use App\Models\Child;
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
    public function loginForm()
    {
        return view('kid.login');
    }

    public function login(Request $request)
    {
        $d = $request->validate(['code' => 'required|string|max:12', 'pin' => 'required|string|size:4'], [], ['code' => 'كود الطفل', 'pin' => 'الرمز']);
        $code = strtoupper(trim(Ar::toWestern($d['code'])));
        if (preg_match('/^\d+$/', $code)) {
            $code = 'CH-'.str_pad($code, 4, '0', STR_PAD_LEFT);
        }
        $key = 'kidpin:'.$code;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['pin' => 'محاولات كتير. استنى ربع ساعة.']);
        }
        $child = Child::withoutGlobalScopes()->whereNull('deleted_at')->where('code', $code)->whereNotNull('child_pin_hash')->first();
        if (! $child || ! Hash::check(Ar::toWestern($d['pin']), $child->child_pin_hash)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['pin' => 'الكود أو الرمز مش صحيح.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put(['kid_child_id' => $child->id, 'kid_via' => 'pin']);
        activity('kid')->performedOn($child)->log('child pin login');

        return redirect()->route('kid.home');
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
        if (Route::has('kid.garden')) {
            return redirect()->route('kid.garden');
        }

        return view('kid.home', ['child' => $child]);
    }

    /** Leaving the child view from a parent session requires the parent's password (shared phone). */
    public function exit(Request $request)
    {
        if ($request->session()->get('kid_via') === 'parent' && Auth::check()) {
            $request->validate(['password' => 'required|current_password'], ['password.current_password' => 'كلمة السر مش صحيحة.']);
            $request->session()->forget(['kid_child_id', 'kid_via']);

            return redirect()->route('home');
        }
        $request->session()->forget(['kid_child_id', 'kid_via']);

        return redirect()->route('kid.login');
    }
}

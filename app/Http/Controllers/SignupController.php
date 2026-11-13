<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Individual\IndividualAccount;
use App\Support\Ar;
use App\Support\Credential;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** UPDATE-03 W4 «ابدأ لوحدك» — open self sign-up (16+), honeypot + rate limits, one account per mobile, no SMS/OTP. */
class SignupController extends Controller
{
    public function show(Request $r)
    {
        abort_unless(app(\App\Services\Settings::class)->get('self_signup', true), 404); // UPDATE-07 W0: the owner can close it
        $r->session()->put('su_shown', time());

        return view('auth.signup');
    }

    public function store(Request $r, IndividualAccount $acc)
    {
        abort_unless(app(\App\Services\Settings::class)->get('self_signup', true), 404);
        $shown = (int) $r->session()->pull('su_shown', 0);
        if ($r->filled('website') || ($shown && time() - $shown < 4)) {
            return redirect()->route('signup.show'); // bots: silently nothing
        }
        $r->merge(['mobile' => Ar::toWestern((string) $r->input('mobile')), 'age' => Ar::toWestern((string) $r->input('age')),
            'password' => Credential::normalize((string) $r->input('password')), 'password_confirmation' => Credential::normalize((string) $r->input('password_confirmation'))]);
        $d = $r->validate([
            'name' => 'required|string|min:2|max:80', 'mobile' => 'required|string|max:20', 'email' => 'nullable|email|max:120',
            'age' => 'required|integer|min:'.IndividualAccount::MIN_AGE.'|max:100', 'gender' => 'required|in:boy,girl',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()], 'agree' => 'accepted',
        ], ['age.min' => 'أقل سن ١٦ سنة — الأصغر بيضيفه ولي أمره.', 'agree.accepted' => 'لازم توافق على سياسة الخصوصية.'],
            ['name' => 'الاسم', 'mobile' => 'رقم الموبايل', 'age' => 'السن', 'password' => 'كلمة السر']);
        $mobile = Phone::normalize($d['mobile']);
        if (! $mobile) {
            return back()->withInput($r->except('password', 'password_confirmation'))->withErrors(['mobile' => 'رقم الموبايل مش صحيح (رقم مصري ١١ رقم).']);
        }
        if (User::withoutGlobalScopes()->where('mobile', $mobile)->exists()
            || ($d['email'] ?? null) && User::withoutGlobalScopes()->where('email', mb_strtolower($d['email']))->exists()) {
            return back()->withInput($r->except('password', 'password_confirmation'))->withErrors(['mobile' => 'الرقم ده عنده حساب بالفعل — ادخل بيه من صفحة الدخول.']);
        }
        $res = $acc->create(['name' => trim($d['name']), 'mobile' => $mobile, 'email' => isset($d['email']) ? mb_strtolower($d['email']) : null,
            'password' => $d['password'], 'gender' => $d['gender'], 'birth_date' => now()->subYears((int) $d['age'])->subMonths(6)->toDateString()]);
        Auth::login($res['user'], true);
        $r->session()->regenerate();
        $r->session()->put('group_id', $res['group']->id);

        return redirect()->route('app.prior', ['child' => $res['child'], 'onboarding' => 1]);
    }
}

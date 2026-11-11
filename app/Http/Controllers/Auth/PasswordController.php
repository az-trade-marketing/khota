<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Credential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function show()
    {
        return view('auth.change-password');
    }

    public function save(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'كلمة السر الحالية مش صحيحة.',
        ], ['password' => 'كلمة السر الجديدة', 'current_password' => 'كلمة السر الحالية']);

        if (Hash::check(Credential::normalize($request->input('password')), $user->password)) {
            return back()->withErrors(['password' => 'اختار كلمة سر مختلفة عن الحالية.']);
        }
        $user->forceFill([
            'password' => Credential::normalize($request->input('password')),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();
        activity('auth')->causedBy($user)->log('password changed');

        return redirect()->route('home')->with('status', 'اتغيرت كلمة السر ✓');
    }
}

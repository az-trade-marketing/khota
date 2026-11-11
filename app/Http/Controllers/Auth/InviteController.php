<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\InviteService;
use App\Support\Credential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class InviteController extends Controller
{
    public function show(string $token, InviteService $svc)
    {
        $invite = $svc->find($token);
        if (! $invite || ! $invite->isUsable()) {
            return response()->view('auth.invite-invalid', [], 410);
        }

        return view('auth.invite', ['invite' => $invite, 'token' => $token]);
    }

    public function accept(Request $request, string $token, InviteService $svc)
    {
        $invite = $svc->find($token);
        if (! $invite || ! $invite->isUsable()) {
            return response()->view('auth.invite-invalid', [], 410);
        }
        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['password' => 'كلمة السر']);

        $user = $invite->user;
        $user->forceFill([
            'password' => Credential::normalize($request->input('password')), 'must_change_password' => false, 'temp_password_expires_at' => null, 'password_changed_at' => now(),
            'failed_logins' => 0, 'locked_until' => null, 'is_active' => true,
        ])->save();
        $invite->forceFill(['used_at' => now()])->save();
        activity('invites')->causedBy($user)->performedOn($user)->log('invite used — password set');
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'أهلًا '.$user->name.' — اتعملت كلمة السر ✓');
    }
}

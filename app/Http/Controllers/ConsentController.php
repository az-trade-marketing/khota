<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureConsent;
use App\Models\Child;
use App\Models\Consent;
use App\Services\Settings;
use Illuminate\Http\Request;

class ConsentController extends Controller
{
    public function show(Request $request)
    {
        $ids = EnsureConsent::pending($request->user()->id);
        if ($ids->isEmpty()) {
            return redirect()->route('home');
        }

        return view('auth.consent', ['children' => Child::whereIn('id', $ids)->orderBy('name')->get(['id', 'name'])]);
    }

    public function accept(Request $request, Settings $s)
    {
        $request->validate(['child_id' => 'required|integer', 'agree' => 'accepted'], ['agree.accepted' => 'لازم توافق على السياسة الأول.']);
        $u = $request->user();
        $childId = (int) $request->input('child_id');
        abort_unless(EnsureConsent::pending($u->id)->contains($childId), 403);
        Consent::firstOrCreate(
            ['user_id' => $u->id, 'child_id' => $childId, 'policy_version' => (string) $s->get('policy_version')],
            ['accepted_at' => now(), 'ip' => $request->ip()]
        );
        activity('consent')->causedBy($u)->performedOn(Child::find($childId))->log('privacy notice accepted');

        return redirect()->route(EnsureConsent::pending($u->id)->isEmpty() ? 'home' : 'consent.show');
    }
}

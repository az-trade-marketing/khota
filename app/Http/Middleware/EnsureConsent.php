<?php

namespace App\Http\Middleware;

use App\Models\Consent;
use App\Services\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Guardians must accept the privacy notice for EACH linked child before any child data is shown (CLAUDE.md §3). */
class EnsureConsent
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && self::pending($u->id)->isNotEmpty()) {
            return redirect()->route('consent.show');
        }

        return $next($request);
    }

    public static function pending(int $userId)
    {
        $v = (string) app(Settings::class)->get('policy_version');
        $accepted = Consent::where('user_id', $userId)->where('policy_version', $v)->pluck('child_id');

        return DB::table('guardians')->where('user_id', $userId)->whereNotIn('child_id', $accepted)->pluck('child_id');
    }
}

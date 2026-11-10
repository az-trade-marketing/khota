<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Role-based landing. */
class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $u = $request->user();
        if ($u->hasAnyRole(['owner', 'admin', 'supervisor'])) {
            return redirect()->route('admin.dashboard');
        }
        if ($u->hasRole('teacher')) {
            return redirect()->route('app.map');
        }
        if ($u->hasRole('parent')) {
            return redirect()->route('parent.home');
        }
        abort(403, 'الحساب ده مالوش دور في النظام لسه. كلم إدارة الدار.');
    }
}

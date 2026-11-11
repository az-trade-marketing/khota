<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\User;
use App\Notifications\SimpleNotice;
use App\Support\Ar;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** UPDATE-02 W3 public «اطلب مجموعة لعيلتك أو مسجدك أو دارك» — rate-limited, captcha-free honeypot; the owner decides. */
class GroupRequestController extends Controller
{
    public function show()
    {
        return view('pages.request-group', ['sent' => session('sent')]);
    }

    public function store(Request $r)
    {
        // honeypot (hidden field) + too-fast submit (< 4 s after the form was shown) → silently "accepted"
        $shown = (int) $r->session()->pull('rg_shown', 0);
        if ($r->filled('website') || ($shown && time() - $shown < 4)) {
            return redirect()->route('group-request.show')->with('sent', true);
        }
        $r->merge(['manager_mobile' => Ar::toWestern((string) $r->input('manager_mobile')), 'expected_children' => Ar::toWestern((string) $r->input('expected_children')) ?: null]);
        $d = $r->validate([
            'type' => 'required|in:family,mosque,dar', 'name' => 'required|string|min:3|max:120', 'area' => 'nullable|string|max:120',
            'manager_name' => 'required|string|min:2|max:80', 'manager_mobile' => 'required|string|max:20', 'expected_children' => 'nullable|integer|min:1|max:2000',
        ], [], ['name' => 'اسم المجموعة', 'manager_name' => 'اسم المسؤول', 'manager_mobile' => 'رقم الموبايل', 'expected_children' => 'عدد الأطفال']);
        $mobile = Phone::normalize($d['manager_mobile']);
        if (! $mobile) {
            return back()->withInput()->withErrors(['manager_mobile' => 'رقم الموبايل مش صحيح (رقم مصري ١١ رقم).']);
        }
        $ip = hash('sha256', $r->ip().config('app.key'));
        if (DB::table('group_requests')->where('ip_hash', $ip)->where('created_at', '>=', now()->subDay())->count() >= 3) {
            return back()->withInput()->withErrors(['name' => 'وصلنا طلبات كتير من نفس المكان النهارده. جرّب بكرة.']);
        }
        $id = DB::table('group_requests')->insertGetId(['type' => $d['type'], 'name' => trim($d['name']), 'area' => $d['area'] ?? null,
            'manager_name' => trim($d['manager_name']), 'manager_mobile' => $mobile, 'expected_children' => $d['expected_children'] ?? null,
            'status' => 'pending', 'ip_hash' => $ip, 'created_at' => now(), 'updated_at' => now()]);
        $owners = User::withoutGlobalScopes()->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'owner')->select('model_id'))->get();
        Notification::send($owners, new SimpleNotice('طلب مجموعة جديد: «'.trim($d['name']).'» ('.(Group::TYPES[$d['type']] ?? '').')', route('admin.groups')));
        activity('group_requests')->withProperties(['id' => $id, 'type' => $d['type']])->log('group requested');

        return redirect()->route('group-request.show')->with('sent', true);
    }
}

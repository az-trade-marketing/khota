<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/** Admin navigation in ONE place (rendered by components/admin-nav). Items filtered by permission. */
class Nav
{
    public static function admin(User $u): array
    {
        $g = GroupContext::group(); // UPDATE-02 W2: wording follows the active group's type
        $owner = $u->isOwner();
        $groups = [
            // UPDATE-07 W0 «لوحة المالك» on top for the platform owner — none of it depends on the active group
            ['label' => 'لوحة المالك', 'owner' => true, 'items' => [
                [(($n = $owner && \Illuminate\Support\Facades\Schema::hasTable('signups') ? \Illuminate\Support\Facades\DB::table('signups')->where('status', 'new')->count() : 0) ? 'تسجيلات جديدة ('.\App\Support\Ar::digits($n).')' : 'تسجيلات جديدة'), 'admin.owner.signups', null, 'M12 5v14M5 12h14'],
                [(($nf = $owner && \Illuminate\Support\Facades\Schema::hasTable('feedback') ? \Illuminate\Support\Facades\DB::table('feedback')->where('status', 'new')->count() : 0) ? 'الاقتراحات والشكاوى ('.\App\Support\Ar::digits($nf).')' : 'الاقتراحات والشكاوى'), 'admin.owner.feedback', null, 'M4 5h16v11H8l-4 4z'], // UPDATE-08 W5
                ['كل المستخدمين', 'admin.owner.users', null, 'M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM16 11a3 3 0 1 0 0-6M2 21v-1a6 6 0 0 1 12 0v1M14 15a6 6 0 0 1 8 5v1'],
                ['كل المجموعات', 'admin.groups', null, 'M3 7h7v7H3zM14 7h7v7h-7zM8 17h8'],
                ['كل الأطفال', 'admin.owner.children', null, 'M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 21v-2a6 6 0 0 1 12 0v2'],
                ['استهلاك السيرفر', 'admin.usage', null, 'M4 20h16M6 16V9M11 16V5M16 16v-4'],
                ['هوية البرنامج', 'admin.identity', null, 'M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z'],
                ['مكتبة التلاوات', 'admin.audio', null, 'M9 18V5l12-2v13M9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0zM21 16a3 3 0 1 1-6 0 3 3 0 0 1 6 0z'],
                ['ربط واتساب', 'admin.whatsapp', null, 'M21 12a9 9 0 0 1-13.5 7.8L3 21l1.2-4.5A9 9 0 1 1 21 12z'],
            ]],
            ['label' => $g?->name ?? 'المجموعة', 'items' => [
                ['لوحة التحكم', 'admin.dashboard', 'dashboard.view', 'M3 12l9-8 9 8M5 10v10h14V10'],
                [$g ? $g->word('subs') : 'المجموعات الفرعية', 'admin.halaqat', 'halaqat.view_all', 'M4 6h16M4 12h16M4 18h10'],
                ['الأطفال', 'admin.children', 'children.view_all', 'M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 21v-2a6 6 0 0 1 12 0v2'],
                ['المحفظين', 'admin.teachers', 'users.manage', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
                ['أولياء الأمور', 'admin.parents', 'guardians.manage', 'M8 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM16 11a3 3 0 1 0 0-6M2 21v-1a6 6 0 0 1 12 0v1M14 15a6 6 0 0 1 8 5v1'],
                ['المستخدمين والصلاحيات', 'admin.users', 'users.manage', 'M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6z'],
                ['الخصائص', 'admin.features', 'settings.manage', 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0M14 4v4M8 10v4M16 16v4'],
                ['الحضور', 'admin.attendance', 'attendance.view_all', 'M8 2v4M16 2v4M3 9h18M5 4h14v17H5z'],
                ['التسميعات وتسجيلات البيت', 'admin.recordings', 'recordings.review_all', 'M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3zM5 11a7 7 0 0 0 14 0'],
            ]],
            ['label' => 'التقييم والتقارير', 'items' => [
                ['التقييمات الشهرية', 'admin.evaluations', 'evaluations.view_all', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
                ['التقارير', 'admin.reports', 'reports.view', 'M6 2h9l5 5v15H6zM14 2v6h6'],
                ['الدرجات المعدّلة', 'admin.adjusted', 'reports.view', 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z'],
                ['الأوسمة والشهادات', 'admin.certificates', 'certificates.manage', 'M12 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM9 14l-2 7 5-3 5 3-2-7'],
            ]],
            ['label' => 'إعدادات المجموعة', 'items' => [
                ['الإعدادات', 'admin.settings', 'settings.manage', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 12l2-1-2-4-2 1-2-1V5h-4v2l-2 1-2-1-2 4 2 1v2l-2 1 2 4 2-1 2 1v2h4v-2l2-1 2 1 2-4-2-1z'],
                ['طاعاتي (البنود)', 'admin.deeds', 'settings.manage', 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z'],
                ['لائحة التقييم', 'admin.rubric', 'rubric.manage', 'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11'],
                ['سجل التعديلات', 'admin.audit', 'audit.view', 'M12 8v4l3 2M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5'],
            ]],
        ];
        $out = [];
        foreach ($groups as $g) {
            $items = [];
            if (! empty($g['owner']) && ! $owner) {
                continue;
            }
            foreach ($g['items'] as [$label, $route, $perm, $icon]) {
                if ($route === 'admin.fees') { // UPDATE-02 W3: free platform — no fees module
                    continue;
                }
                if (Route::has($route) && ($perm === null || $u->can($perm))) {
                    $items[] = compact('label', 'route', 'icon');
                }
            }
            if ($items) {
                $out[] = ['label' => $g['label'], 'items' => $items, 'owner' => ! empty($g['owner'])];
            }
        }

        return $out;
    }
}

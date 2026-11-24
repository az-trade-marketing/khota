<?php

namespace App\Services\Individual;

use App\Models\Group;
use App\Models\Halaqa;
use App\Models\User;
use App\Notifications\SimpleNotice;
use App\Support\GroupContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * UPDATE-08 W3 open self sign-up for every type — instant account + group, NO approval; the platform owner gets a review
 * item («تسجيلات جديدة») + a notification. Quotas follow the group type automatically (UPDATE-02).
 *  guardian / family → a family group, he manages it and is the responsible of its sub-group (adds his children, teaches them)
 *  teacher → a «حلقة» (mosque-type group) he manages and teaches · mosque / dar → the group, he is its manager
 *  individual → the existing «ابدأ لوحدك» personal account
 */
class OpenSignup
{
    public const TYPES = [
        'guardian' => ['ولي أمر', 'بتابع حفظ ولادك وتسمّعلهم', 'family'],
        'family' => ['أسرة', 'العيلة كلها في مجموعة واحدة', 'family'],
        'teacher' => ['محفظ', 'حلقتك وطلابك', 'mosque'],
        'mosque' => ['مسجد', 'حلقات المسجد والمحفظين', 'mosque'],
        'dar' => ['دار تحفيظ', 'الدار بكل حلقاتها', 'dar'],
        'individual' => ['بحفظ لنفسي', 'حسابك الشخصي (١٦ سنة أو أكبر)', 'individual'],
    ];

    public function __construct(private IndividualAccount $acc) {}

    /** @param array{type:string,name:string,mobile:string,email:?string,password:string,group_name:?string,gender:?string,age:?int} $d */
    public function create(array $d, string $verifiedVia): array
    {
        return DB::transaction(function () use ($d, $verifiedVia) {
            if ($d['type'] === 'individual') {
                $r = $this->acc->create(['name' => $d['name'], 'mobile' => $d['mobile'], 'email' => $d['email'], 'password' => $d['password'],
                    'gender' => $d['gender'] ?? 'boy', 'birth_date' => now()->subYears((int) ($d['age'] ?? 30))->subMonths(6)->toDateString()]);
                $u = $r['user'];
                $g = $r['group'];
                $home = route('app.plan.setup', $r['child']); // UPDATE-09 W4: first run = the 3-question plan → «النهارده»
            } else {
                $u = User::create(['name' => $d['name'], 'mobile' => $d['mobile'], 'email' => $d['email'], 'password' => $d['password'],
                    'must_change_password' => false, 'is_active' => true]);
                $type = self::TYPES[$d['type']][2];
                $gname = trim((string) ($d['group_name'] ?? '')) ?: match ($d['type']) {
                    'teacher' => 'حلقة '.$d['name'], 'guardian', 'family' => 'أسرة '.$d['name'], default => $d['name'],
                };
                $g = Group::create(['type' => $type, 'name' => mb_substr($gname, 0, 120), 'created_by' => $u->id]);
                GroupContext::run($g->id, function () use ($u, $g, $d) {
                    $u->assignRole('admin');
                    if (in_array($d['type'], ['guardian', 'family', 'teacher'], true)) {
                        $u->assignRole($d['type'] === 'teacher' ? 'teacher' : 'parent');
                        $h = Halaqa::create(['group_id' => $g->id, 'name' => $d['type'] === 'teacher' ? 'حلقتي' : 'أولادي', 'teacher_id' => $u->id,
                            'gender' => 'mixed', 'active' => true, 'schedule' => ['days' => []]]);
                        $h->responsibles()->syncWithoutDetaching([$u->id => ['kind' => $d['type'] === 'teacher' ? 'teacher' : 'guardian']]);
                    }
                });
                $home = in_array($d['type'], ['guardian', 'family'], true) ? route('parent.children.new') : route('admin.dashboard');
            }
            $id = DB::table('signups')->insertGetId(['user_id' => $u->id, 'group_id' => $g->id, 'type' => $d['type'], 'mobile' => $d['mobile'], 'email' => $d['email'],
                'verified_via' => $verifiedVia, 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]);
            activity('signups')->causedBy($u)->performedOn($g)->withProperties(['signup' => $id, 'type' => $d['type'], 'verified' => $verifiedVia])->log('self sign-up');
            $owners = User::withoutGlobalScopes()->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('roles.name', 'owner')->select('model_id'))->get();
            Notification::send($owners, new SimpleNotice('تسجيل جديد: '.$u->name.' — '.self::TYPES[$d['type']][0].' («'.$g->name.'»)', route('admin.owner.signups')));

            return ['user' => $u, 'group' => $g, 'home' => $home];
        });
    }
}

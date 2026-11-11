<?php

namespace Database\Seeders;

use App\Models\Child;
use App\Models\Consent;
use App\Models\Halaqa;
use App\Models\User;
use App\Services\PinService;
use App\Services\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Staging demo story (CLAUDE.md §11). Idempotent: keyed by mobile / child name; passwords are generated only
 * when an account is created (or with KHOTA_RESET_DEMO_PASSWORDS=1) and written ONLY to ACCOUNTS-STAGING.txt (chmod 600).
 * NEVER run on production (guarded by SYSTEM_INSTANCE).
 * History (segments, recitations, attendance, evaluations) is added by DemoHistorySeeder when those modules exist.
 */
class StagingDemoSeeder extends GuardedSeeder
{
    protected static bool $demoGroup = true;

    private array $accounts = [];

    public const TEACHERS = [
        ['الشيخ محمود', '01099900001', 'حلقة الفجر', 'boys', [6, 1, 3], '16:00'],
        ['الأستاذة فاطمة', '01099900002', 'حلقة النور', 'girls', [0, 2, 4], '17:00'],
        ['الشيخ عمر', '01099900003', 'حلقة الهدى', 'mixed', [6, 0, 2], '10:00'],
    ];

    /** [name, age, gender, halaqa index|null, parent index] */
    public const CHILDREN = [
        ['يوسف أحمد', 9, 'boy', 0, 0], ['عمر خالد', 8, 'boy', 0, 1], ['حمزة محمود', 10, 'boy', 0, 2], ['مالك سامي', 6, 'boy', 0, 3],
        ['آدم طارق', 7, 'boy', 0, 4], ['زياد هشام', 12, 'boy', 0, 5], ['علي حسن', 11, 'boy', 0, 6], ['إياد وليد', 9, 'boy', 0, 7],
        ['مريم أحمد', 7, 'girl', 1, 0], ['جنى محمد', 9, 'girl', 1, 8], ['سلمى إبراهيم', 12, 'girl', 1, 9], ['حبيبة علاء', 14, 'girl', 1, 10],
        ['رقية مصطفى', 6, 'girl', 1, 11], ['نور الهدى سعيد', 10, 'girl', 1, 12], ['فرح ياسر', 13, 'girl', 1, 13], ['ملك أشرف', 8, 'girl', 1, 14],
        ['عبد الرحمن عادل', 15, 'boy', 2, 15], ['تسنيم رامي', 11, 'girl', 2, 16], ['أنس شريف', 5, 'boy', 2, 17], ['خديجة كريم', 9, 'girl', 2, 18],
        ['معاذ جمال', 13, 'boy', 2, 19], ['ريم فتحي', 16, 'girl', 2, 20],
        // family-only learners (no halaqa) taught by their parent
        ['سارة محمود', 8, 'girl', null, 21], ['بلال محمود', 11, 'boy', null, 21],
    ];

    public const PARENTS = [
        ['أحمد محمد', '01099910000', true],   // Yusuf + Maryam's father — also "المحفظ في البيت" for Yusuf (prototype story)
        ['خالد عمر', '01099910001', false], ['محمود حمزة', '01099910002', false], ['سامي مالك', '01099910003', false],
        ['طارق آدم', '01099910004', false], ['هشام زياد', '01099910005', false], ['حسن علي', '01099910006', false],
        ['وليد إياد', '01099910007', false], ['محمد جنى', '01099910008', false], ['إبراهيم سلمى', '01099910009', false],
        ['علاء حبيبة', '01099910010', false], ['مصطفى رقية', '01099910011', false], ['سعيد نور', '01099910012', false],
        ['ياسر فرح', '01099910013', false], ['أشرف ملك', '01099910014', false], ['عادل عبد الرحمن', '01099910015', false],
        ['رامي تسنيم', '01099910016', false], ['شريف أنس', '01099910017', false], ['كريم خديجة', '01099910018', false],
        ['جمال معاذ', '01099910019', false], ['فتحي ريم', '01099910020', false],
        ['محمود سعد', '01099910021', true],   // family-only teacher of Sara + Bilal
    ];

    public function run(): void
    {
        if (config('app.instance') === 'live' || app()->environment('production')) {
            $this->command?->error('StagingDemoSeeder refused: production instance.');

            return;
        }
        $this->call(DatabaseSeeder::class);
        $s = app(Settings::class);
        $s->setMany(['dar_name' => 'دار النور لتحفيظ القرآن', 'dar_phone' => '01099999999', 'setup_done' => true]);

        $admin = $this->account('إدارة دار النور', '01099990001', 'admin');
        $this->account('المشرف أ. حسام', '01099990002', 'supervisor');

        $teachers = [];
        $halaqat = [];
        foreach (self::TEACHERS as $i => [$name, $mobile, $hName, $gender, $days, $time]) {
            $t = $this->account($name, $mobile, 'teacher');
            $teachers[$i] = $t;
            $halaqat[$i] = Halaqa::updateOrCreate(['name' => $hName], [
                'teacher_id' => $t->id, 'gender' => $gender, 'active' => true,
                'schedule' => ['days' => $days, 'time' => $time, 'duration' => 90],
            ]);
        }

        $parents = [];
        foreach (self::PARENTS as $i => [$name, $mobile]) {
            $parents[$i] = $this->account($name, $mobile, 'parent');
        }
        // A teacher who is also a parent (multi-role): الشيخ عمر is the father of أنس شريف? keep explicit: link him to Anas too.
        $teachers[2]->assignRole('parent');

        $today = Carbon::today();
        $v = (string) $s->get('policy_version');
        foreach (self::CHILDREN as $k => [$name, $age, $gender, $hIdx, $pIdx]) {
            $birth = $today->copy()->subYears($age)->subDays(40 + ($k * 23) % 300);
            $child = Child::withTrashed()->firstOrNew(['name' => $name]);
            $child->fill([
                'birth_date' => $birth->toDateString(), 'gender' => $gender, 'halaqa_id' => $hIdx === null ? null : $halaqat[$hIdx]->id,
                'joined_at' => $today->copy()->subMonths(6 + $k % 12)->toDateString(), 'status' => 'active',
            ]);
            $child->deleted_at = null;
            $child->save();
            $p = $parents[$pIdx];
            $family = $k === 0 || $hIdx === null; // Yusuf's father + the family-only parent teach at home
            $child->guardians()->syncWithoutDetaching([$p->id => ['relation' => 'father', 'is_primary' => true, 'family_teacher' => $family]]);
            Consent::firstOrCreate(['user_id' => $p->id, 'child_id' => $child->id, 'policy_version' => $v], ['accepted_at' => now(), 'ip' => '127.0.0.1']);
            if ($name === 'أنس شريف') {
                $child->guardians()->syncWithoutDetaching([$teachers[2]->id => ['relation' => 'guardian', 'is_primary' => false, 'family_teacher' => false]]);
                Consent::firstOrCreate(['user_id' => $teachers[2]->id, 'child_id' => $child->id, 'policy_version' => $v], ['accepted_at' => now()]);
            }
        }
        // Yusuf's child PIN for the shared-device demo; his father decides the segmentation (prototype story)
        $yusuf = Child::where('name', 'يوسف أحمد')->first();
        if ($yusuf && empty(($yusuf->prefs ?? [])['seg_owner'])) {
            $yusuf->forceFill(['prefs' => array_merge($yusuf->prefs ?? [], ['seg_owner' => 'parent'])])->save();
        }
        if ($yusuf && ! $yusuf->child_pin_hash) {
            $pin = PinService::generate();
            $yusuf->forceFill(['child_pin_hash' => bcrypt($pin)])->save();
            $this->accounts[] = "role: child | login: {$yusuf->code} | password: {$pin}";
        }

        if (class_exists(DemoHistorySeeder::class)) {
            $this->call(DemoHistorySeeder::class);
        }
        $this->call(DemoDeedsSeeder::class);
        $this->writeAccounts();
    }

    private function account(string $name, string $mobile, string $role): User
    {
        $u = User::where('mobile', $mobile)->first();
        $reset = (bool) env('KHOTA_RESET_DEMO_PASSWORDS', false);
        if (! $u || $reset) {
            $pw = Str::password(12, symbols: false);
            $u ??= new User(['mobile' => $mobile]);
            $u->fill(['name' => $name, 'password' => $pw, 'must_change_password' => false, 'is_active' => true, 'password_changed_at' => now()])->save();
            $this->accounts[] = "role: {$role} | login: {$mobile} | password: {$pw} | name: {$name}";
        }
        $u->assignRole($role);

        return $u;
    }

    private function writeAccounts(): void
    {
        if (! $this->accounts || app()->environment('testing')) {
            return;
        }
        $f = base_path('ACCOUNTS-STAGING.txt');
        $existing = is_file($f) ? file($f, FILE_IGNORE_NEW_LINES) : ['# Khota staging demo accounts — temporary passwords. NEVER commit / share.'];
        // replace lines of the same login
        foreach ($this->accounts as $line) {
            preg_match('/login: (\S+)/', $line, $m);
            $existing = array_values(array_filter($existing, fn ($l) => ! str_contains($l, 'login: '.$m[1].' ')));
            $existing[] = $line;
        }
        file_put_contents($f, implode("\n", $existing)."\n");
        chmod($f, 0600);
        DB::table('settings')->where('key', 'demo_accounts_written_at')->delete();
    }
}

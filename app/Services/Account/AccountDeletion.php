<?php

namespace App\Services\Account;

use App\Models\Child;
use App\Models\User;
use App\Notifications\SimpleNotice;
use App\Services\ChildDataService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * UPDATE-08 W8 «حذف الحساب والبيانات». A request stops the account AT ONCE (signed out everywhere); after GRACE days the
 * nightly job deletes: the account's personal data (name, mobile, e-mail, password, settings, push devices, notifications,
 * personal marks), the learner records that belong ONLY to this account (his own record, or a child with no other guardian
 * and no teacher), his guardian links, and his own single-person group. Kept: the records a Dar / mosque holds about
 * children it teaches (they belong to that group — deleted through its manager), and anonymous audit / statistics.
 * Cancel within the grace days: the owner re-activates the account.
 */
class AccountDeletion
{
    public const GRACE_DAYS = 7;

    public function request(User $u, string $via): int
    {
        abort_if($u->isOwner() || $u->protected, 403, 'الحساب ده مينفعش يتمسح من هنا — كلمنا.');
        if ($id = DB::table('account_deletions')->where('user_id', $u->id)->whereNull('cancelled_at')->whereNull('done_at')->value('id')) {
            return (int) $id;
        }
        $id = DB::table('account_deletions')->insertGetId(['user_id' => $u->id, 'via' => $via, 'requested_at' => now(),
            'purge_after' => now()->addDays(self::GRACE_DAYS), 'created_at' => now(), 'updated_at' => now()]);
        $u->forceFill(['is_active' => false, 'remember_token' => Str::random(60)])->save();
        $u->setPref('force_logout_at', time() + 1);
        activity('account')->causedBy($u)->performedOn($u)->withProperties(['via' => $via])->log('account deletion requested');
        foreach ($this->owners() as $o) {
            $o->notify(new SimpleNotice('🗑 طلب حذف حساب: '.$u->name.' — هيتمسح بعد '.self::GRACE_DAYS.' أيام', route('admin.owner.user', $u->id)));
        }
        try {
            app(\App\Services\Notify\Notifier::class)->notice($u, 'طلب حذف حسابك — خُطى', 'وصلنا طلب حذف حسابك في «خُطى». الحساب اتقفل، وهيتمسح نهائي بعد '.self::GRACE_DAYS.' أيام. لو مش إنت اللي طلبت، ردّ على الرسالة دي فورًا.');
        } catch (\Throwable $e) {
            report($e);
        }

        return $id;
    }

    /** Owner re-activates within the grace days → the request is cancelled. */
    public static function cancelFor(User $u, ?User $by): void
    {
        $n = DB::table('account_deletions')->where('user_id', $u->id)->whereNull('cancelled_at')->whereNull('done_at')->update(['cancelled_at' => now(), 'updated_at' => now()]);
        if ($n) {
            activity('account')->causedBy($by)->performedOn($u)->log('account deletion cancelled');
        }
    }

    public static function pending(User $u): bool
    {
        return Schema::hasTable('account_deletions') && DB::table('account_deletions')->where('user_id', $u->id)->whereNull('cancelled_at')->whereNull('done_at')->exists();
    }

    /** Nightly: every request past its grace days. */
    public function runDue(): int
    {
        $n = 0;
        foreach (DB::table('account_deletions')->whereNull('cancelled_at')->whereNull('done_at')->where('purge_after', '<=', now())->get() as $row) {
            $u = User::withoutGlobalScopes()->find($row->user_id);
            $summary = $u && ! $u->isOwner() && ! $u->protected ? $this->purge($u) : ['skipped' => true];
            DB::table('account_deletions')->where('id', $row->id)->update(['done_at' => now(), 'summary' => json_encode($summary), 'updated_at' => now()]);
            $n++;
        }

        return $n;
    }

    public function purge(User $u): array
    {
        $svc = app(ChildDataService::class);
        $kids = 0;
        $links = DB::table('guardians')->where('user_id', $u->id)->pluck('child_id');
        $own = Child::withoutGlobalScopes()->where('self_user_id', $u->id)->pluck('id');
        foreach ($links->merge($own)->unique() as $cid) {
            $c = Child::withoutGlobalScopes()->find($cid);
            if (! $c) {
                continue;
            }
            $others = DB::table('guardians')->where('child_id', $c->id)->where('user_id', '!=', $u->id)->exists();
            $taught = \App\Policies\ChildPolicy::hasTeacher($c) && ! ((int) $c->self_user_id === (int) $u->id);
            if ((int) $c->self_user_id === (int) $u->id || (! $others && ! $taught)) {
                $svc->purge($c, $u->id);
                $kids++;
            }
        }
        DB::transaction(function () use ($u) {
            DB::table('guardians')->where('user_id', $u->id)->delete();
            foreach (['highlights' => fn ($q) => $q->whereNull('group_id'), 'push_subscriptions' => null, 'otp_codes' => null] as $t => $f) {
                if (Schema::hasTable($t) && Schema::hasColumn($t, $t === 'push_subscriptions' ? 'subscribable_id' : 'user_id')) {
                    $q = DB::table($t)->where($t === 'push_subscriptions' ? 'subscribable_id' : 'user_id', $u->id);
                    $f ? $f($q)->delete() : $q->delete();
                }
            }
            DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $u->id)->delete();
            if (Schema::hasTable('feedback')) {
                DB::table('feedback')->where('user_id', $u->id)->update(['user_id' => null, 'name' => null, 'contact' => null]);
            }
            if (Schema::hasTable('signups')) {
                DB::table('signups')->where('user_id', $u->id)->update(['mobile' => null, 'email' => null]);
            }
            // his own single-person group closes
            foreach (DB::table('model_has_roles')->where('model_type', User::class)->where('model_id', $u->id)->pluck('team_id')->filter()->unique() as $gid) {
                $members = DB::table('model_has_roles')->where('team_id', $gid)->where('model_type', User::class)->distinct()->count('model_id');
                if ($members <= 1) {
                    DB::table('groups')->where('id', $gid)->update(['status' => 'suspended', 'updated_at' => now()]);
                }
            }
            DB::table('model_has_roles')->where('model_type', User::class)->where('model_id', $u->id)->delete();
            DB::table('users')->where('id', $u->id)->update(['name' => 'حساب محذوف', 'email' => null, 'mobile' => null, 'password' => Hash::make(Str::random(40)),
                'prefs' => null, 'totp_secret' => null, 'remember_token' => null, 'is_active' => false, 'updated_at' => now()]);
        });
        activity('account')->performedOn($u)->withProperties(['children_deleted' => $kids])->log('account deleted');

        return ['children_deleted' => $kids];
    }

    private function owners()
    {
        return User::withoutGlobalScopes()->whereIn('id', DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'owner')->where('model_type', User::class)->pluck('model_id'))->get();
    }
}

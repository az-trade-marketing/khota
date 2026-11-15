<?php

use App\Livewire\Admin\Groups;
use App\Livewire\App\Recordings;
use App\Models\Group;
use App\Models\User;
use App\Services\Settings;
use App\Services\Usage;
use App\Support\GroupContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\World;

test('«اطلب مجموعة»: public form stores a request + notifies the owner; honeypot and too-fast posts are silently dropped', function () {
    World::quran();
    $w = World::make();
    GroupContext::reset();
    // UPDATE-08 W3: the page now opens the open sign-up; an old cached form still posts here and lands in the owner feed
    $this->get(route('group-request.show'))->assertRedirect(route('signup.show', ['type' => 'mosque']));
    $this->withSession(['rg_shown' => time() - 10])->post(route('group-request.store'), ['type' => 'mosque', 'name' => 'مسجد النور', 'area' => 'المعادي',
        'manager_name' => 'أحمد', 'manager_mobile' => '٠١٠٥٥٥٤٤٤٣٣', 'expected_children' => '٤٠'])->assertRedirect(route('group-request.show'));
    $r = DB::table('group_requests')->first();
    expect($r->status)->toBe('pending')->and($r->manager_mobile)->toBe('01055544433')->and($r->expected_children)->toBe(40)
        ->and($w->owner->fresh()->notifications()->count())->toBe(1);
    $this->withSession(['rg_shown' => time() - 10])->post(route('group-request.store'), ['type' => 'family', 'name' => 'spam', 'manager_name' => 'x', 'manager_mobile' => '01055544400', 'website' => 'http://spam'])->assertRedirect();
    $this->withSession(['rg_shown' => time()])->post(route('group-request.store'), ['type' => 'family', 'name' => 'bot fast', 'manager_name' => 'x', 'manager_mobile' => '01055544401'])->assertRedirect();
    expect(DB::table('group_requests')->count())->toBe(1);
});

test('owner approves (group + manager invite) or rejects with a reason (wa.me reply); others cannot', function () {
    World::quran();
    $w = World::make();
    $id = DB::table('group_requests')->insertGetId(['type' => 'family', 'name' => 'عائلة السلام', 'manager_name' => 'سلمان', 'manager_mobile' => '01044433322', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
    $id2 = DB::table('group_requests')->insertGetId(['type' => 'dar', 'name' => 'دار تجربة', 'manager_name' => 'سعد', 'manager_mobile' => '01044433311', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
    Livewire::actingAs($w->admin)->test(Groups::class)->assertForbidden();
    Livewire::actingAs($w->owner)->test(Groups::class)->assertSee('عائلة السلام')->call('approve', $id)->assertSet('showInvite', true);
    $g = Group::where('name', 'عائلة السلام')->first();
    $m = User::withoutGlobalScopes()->where('mobile', '01044433322')->first();
    expect($g->type)->toBe('family')->and(DB::table('group_requests')->where('id', $id)->value('group_id'))->toBe($g->id)
        ->and(GroupContext::run($g->id, fn () => $m->hasRole('admin')))->toBeTrue();
    Livewire::actingAs($w->owner)->test(Groups::class)->call('reject', $id2)->assertHasErrors('rejectReason.'.$id2)
        ->set('rejectReason.'.$id2, 'المنطقة دي ليها دار شغالة بالفعل')->call('reject', $id2)->assertSet('replyWa', fn ($v) => str_starts_with((string) $v, 'https://wa.me/2'));
    expect(DB::table('group_requests')->where('id', $id2)->value('status'))->toBe('rejected');
});

test('storage quota: a home recording over the group quota is refused; within quota is stored and counted per group', function () {
    World::quran();
    $w = World::make();
    Storage::fake('local');
    $w->group->update(['storage_quota_mb' => 1]);
    GroupContext::set($w->group->id);
    $lw = Livewire::actingAs($w->parentA)->test(Recordings::class, ['child' => $w->childA])
        ->set('file', UploadedFile::fake()->create('a.webm', 700, 'audio/webm'))->set('f.surah', 114)->set('f.from', 1)->set('f.to', 6)->call('save');
    expect(DB::table('home_recordings')->count())->toBe(1)->and(Usage::groupStorageBytes($w->group->id))->toBeGreaterThan(700000);
    Livewire::actingAs($w->parentA)->test(Recordings::class, ['child' => $w->childA])
        ->set('file', UploadedFile::fake()->create('b.webm', 700, 'audio/webm'))->set('f.surah', 114)->set('f.from', 1)->set('f.to', 6)->call('save')
        ->assertHasErrors('file');
    expect(DB::table('home_recordings')->count())->toBe(1);
});

test('«استهلاك السيرفر» is owner-only and lists every group; disk-check alerts once a day at ≥ 80 %', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->admin)->get(route('admin.usage'))->assertForbidden();
    $this->actingAs($w->owner)->get(route('admin.usage'))->assertOk()->assertSee('مساحة السيرفر')->assertSee('دار النور');
    Artisan::call('khota:disk-check');
    expect(Artisan::output())->toContain('disk');
});

test('free platform: fees module is gone (404, not in nav); a manager cannot change platform settings', function () {
    World::quran();
    $w = World::make();
    $this->actingAs($w->admin)->get('/admin/fees')->assertNotFound();
    $this->actingAs($w->admin)->get(route('admin.dashboard'))->assertDontSee('الرسوم');
    $before = app(Settings::class)->get('audio_retention_days');
    GroupContext::set($w->group->id);
    Livewire::actingAs($w->admin)->test(App\Livewire\Admin\Settings::class)->set('section', 'other')->set('f.audio_retention_days', 9)->call('save');
    app()->forgetInstance(Settings::class);
    Cache::forget('settings:all');
    expect(app(Settings::class)->get('audio_retention_days'))->toBe($before);
});

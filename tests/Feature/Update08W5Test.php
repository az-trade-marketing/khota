<?php

use App\Livewire\Owner\Feedback;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\World;

/** UPDATE-08 W5 «اقتراح / شكوى / مشكلة»: guests too, optional photo (re-encoded, ≤ 1600 px), outbox, owner inbox + reply. */
function w85png(int $w = 2400, int $h = 1200): string
{
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 30, 107, 71));
    ob_start();
    imagepng($im);

    return (string) ob_get_clean();
}

test('a guest sends a complaint with a photo (no JS): stored, re-encoded ≤ 1600 px, version attached, owner notified', function () {
    World::quran();
    $w = World::make();
    Storage::fake('local');
    $this->withoutVite();
    $this->get('/feedback')->assertOk()->assertSee('اقتراح / شكوى / مشكلة')->assertSee('موبايل أو إيميل');
    $file = UploadedFile::fake()->createWithContent('shot.png', w85png());
    $this->post('/feedback', ['type' => 'complaint', 'message' => 'الصفحة بتقفل لوحدها', 'name' => 'زائر', 'contact' => 'guest@example.com', 'image' => $file, 'page' => '/mushaf'])
        ->assertRedirect('/feedback')->assertSessionHas('status');
    $f = DB::table('feedback')->first();
    $meta = json_decode($f->meta, true);
    [$iw, $ih, $type] = getimagesizefromstring(Storage::disk('local')->get($f->image_path));
    expect($f->type)->toBe('complaint')->and($f->user_id)->toBeNull()->and($f->status)->toBe('new')->and($meta['version'])->toBe(config('app.version'))
        ->and($meta['page'])->toBe('/mushaf')->and([$iw, $ih, $type])->toBe([1600, 800, IMAGETYPE_JPEG])
        ->and($w->owner->notifications()->count())->toBe(1)
        // the nightly backup runs as another user: group-shared, never 0700 (the 2026-11-16 02:30 backup failed on this)
        ->and(substr(sprintf('%o', fileperms(Storage::disk('local')->path($f->image_path))), -3))->toBe('660')
        ->and(substr(sprintf('%o', fileperms(dirname(Storage::disk('local')->path($f->image_path)))), -3))->toBe('770');
    // not an image → refused; honeypot → nothing
    $this->post('/feedback', ['type' => 'problem', 'message' => 'xxx', 'image' => UploadedFile::fake()->createWithContent('a.png', 'not an image')])->assertSessionHasErrors('image');
    $this->post('/feedback', ['type' => 'problem', 'message' => 'spam spam', 'website' => 'x'])->assertRedirect('/feedback');
    expect(DB::table('feedback')->count())->toBe(1);
});

test('offline: the outbox sends it once (same uuid twice = one row), never from a child session; JSON with a shrunk photo works', function () {
    World::quran();
    $w = World::make();
    Storage::fake('local');
    $uuid = (string) Str::uuid();
    $img = 'data:image/png;base64,'.base64_encode(w85png(300, 200));
    $item = ['uuid' => (string) Str::uuid(), 'type' => 'feedback', 'body' => ['uuid' => $uuid, 'type' => 'suggestion', 'message' => 'زودوا قارئ', 'image' => $img, 'meta' => ['viewport' => '360x800']]];
    $this->actingAs($w->parentA)->postJson('/sync', ['items' => [$item]])->assertOk()->assertJsonPath('items.0.status', 'ok');
    $this->actingAs($w->parentA)->postJson('/sync', ['items' => [array_merge($item, ['uuid' => (string) Str::uuid()])]])->assertOk();
    $f = DB::table('feedback')->where('uuid', $uuid)->first();
    expect(DB::table('feedback')->count())->toBe(1)->and($f->user_id)->toBe($w->parentA->id)->and($f->image_path)->not->toBeNull()
        ->and(json_decode($f->meta, true)['offline'])->toBeTrue();
    $this->postJson('/feedback', ['type' => 'problem', 'message' => 'من الموبايل', 'image_data' => $img])->assertOk()->assertJson(['ok' => true]);
    expect(DB::table('feedback')->count())->toBe(2);
    // a child session cannot send free text out
    auth()->logout();
    $this->withSession(['kid_child_id' => $w->childA->id])->postJson('/sync', ['items' => [['uuid' => (string) Str::uuid(), 'type' => 'feedback', 'body' => ['type' => 'problem', 'message' => 'hello']]]])
        ->assertJsonPath('items.0.status', 'rejected');
});

test('owner inbox: status, reply → the sender gets it in-app and sees it on «رسايلي»; the photo only for owner / sender', function () {
    World::quran();
    $w = World::make();
    Storage::fake('local');
    $this->withoutVite();
    $this->actingAs($w->parentA)->post('/feedback', ['type' => 'suggestion', 'message' => 'فكرة حلوة', 'image' => UploadedFile::fake()->createWithContent('s.png', w85png(200, 100))]);
    $id = (int) DB::table('feedback')->value('id');
    Livewire::actingAs($w->teacherA)->test(Feedback::class)->assertForbidden();
    Livewire::actingAs($w->owner)->test(Feedback::class)->assertSee('فكرة حلوة')->call('setStatus', $id, 'seen')
        ->set('replyTo', $id)->set('reply', 'شكرًا — هنعملها')->call('sendReply')->assertHasNoErrors();
    expect(DB::table('feedback')->value('reply'))->toBe('شكرًا — هنعملها')
        ->and($w->parentA->notifications()->get()->filter(fn ($n) => str_contains($n->data['text'] ?? '', 'رد على'))->count())->toBe(1);
    Livewire::actingAs($w->owner)->test(Feedback::class)->call('setStatus', $id, 'solved');
    expect(DB::table('feedback')->value('status'))->toBe('solved');
    $this->actingAs($w->parentA)->get('/feedback')->assertSee('رسايلي')->assertSee('شكرًا — هنعملها')->assertSee('اتحل');
    $this->actingAs($w->parentA)->get(route('feedback.image', $id))->assertOk();
    $this->actingAs($w->parentB)->get(route('feedback.image', $id))->assertForbidden();
    $this->actingAs($w->owner)->get(route('feedback.image', $id))->assertOk();
});

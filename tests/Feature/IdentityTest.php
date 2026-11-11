<?php

use App\Livewire\Admin\Identity;
use App\Services\Brand;
use App\Support\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\World;

test('owner sets product identity (name, logo → icon set, colour); admin cannot; manifest + login follow it', function () {
    $w = World::make();
    $this->withoutVite();
    expect(Brand::name())->toBe('خُطا');
    $this->actingAs($w->admin)->get('/admin/identity')->assertForbidden();
    $png = UploadedFile::fake()->image('logo.png', 600, 600);
    Livewire::actingAs($w->owner)->test(Identity::class)->set('nameAr', 'خُطا')->set('nameEn', 'Khota')->set('primary', '#1E6B47')->set('logo', $png)->call('save')->assertHasNoErrors();
    foreach (['favicon-16', 'favicon-32', 'apple-touch-icon', 'icon-192', 'icon-512', 'icon-maskable-512'] as $i) {
        expect(is_file(storage_path("app/public/brand/$i.png")))->toBeTrue();
    }
    [$wd] = getimagesize(storage_path('app/public/brand/icon-maskable-512.png'));
    expect($wd)->toBe(512);
    $m = $this->get('/manifest.webmanifest')->json();
    expect($m['name'])->toBe('خُطا')->and($m['icons'][0]['src'])->toContain('/storage/brand/icon-192.png');
    $small = UploadedFile::fake()->image('small.png', 200, 200);
    Livewire::actingAs($w->owner)->test(Identity::class)->set('logo', $small)->call('save')->assertHasErrors('logo');
    auth()->logout();
    $this->get('/login')->assertSee('خُطا')->assertSee(config('khota.dedication'));
    Storage::disk('public')->deleteDirectory('brand');
});

test('dedication line on every page footer and every PDF footer; old name gone', function () {
    expect(Pdf::footerHtml())->toContain(e(config('khota.dedication')))
        ->and(config('khota.dedication'))->toContain('نسألكم');
    $this->get('/privacy')->assertSee(config('khota.dedication'));
    $out = shell_exec('grep -rl --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=storage --exclude-dir=inbox --exclude-dir=.git --exclude-dir=build --exclude=IdentityTest.php "'.'خُ'.'طى'.'" '.base_path().' 2>/dev/null');
    expect(trim((string) $out))->toBe('');
});

<?php

use App\Livewire\App\AttendanceSheet;
use App\Livewire\App\Recordings;
use App\Models\Attendance;
use App\Models\HomeRecording;
use App\Models\Recitation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\World;

test('attendance: teacher marks all present then one absent; other teacher forbidden', function () {
    $w = World::make();
    $this->actingAs($w->teacherA);
    Livewire::test(AttendanceSheet::class, ['halaqa' => $w->halaqaA])->call('allPresent')->call('mark', $w->childA->id, 'absent');
    expect(Attendance::where('child_id', $w->childA->id)->value('status'))->toBe('absent');
    $this->actingAs($w->teacherB)->get('/attendance/'.$w->halaqaA->id)->assertForbidden();
});

test('home recording: parent uploads, teacher reviews in tasmee → recitation source audio_review; files are private', function () {
    World::quran();
    Storage::fake('local');
    $w = World::make();
    $this->actingAs($w->parentB);
    Livewire::test(Recordings::class, ['child' => $w->childB])
        ->set('f', ['surah' => 114, 'from' => 1, 'to' => 6, 'duration' => 60])
        ->set('file', UploadedFile::fake()->create('home.mp3', 300, 'audio/mpeg'))->call('save')->assertHasNoErrors();
    $rec = HomeRecording::first();
    expect($rec->status)->toBe('pending')->and($rec->file_path)->toStartWith('recordings/');
    // unsigned URL is rejected; other family cannot open it
    $this->get('/recordings/'.$rec->id.'/audio')->assertForbidden();
    $this->actingAs($w->parentA)->get($rec->signedUrl())->assertForbidden();
    // teacher reviews
    $this->actingAs($w->teacherB)->get('/recordings')->assertOk()->assertSee($w->childB->name);
    $this->actingAs($w->teacherB)->postJson("/app/{$w->childB->id}/tasmee", ['kind' => 'near_review', 'surah' => 114, 'ayah_from' => 1, 'ayah_to' => 6, 'errors' => [], 'recording_id' => $rec->id])->assertOk();
    expect($rec->fresh()->status)->toBe('reviewed')->and(Recitation::first()->source)->toBe('audio_review');
});

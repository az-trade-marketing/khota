<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Export / permanent delete of ONE child's data (CLAUDE.md §3). */
class ChildDataService
{
    /** Tables holding child_id rows (only those that exist are used). */
    public const CHILD_TABLES = [
        'guardians', 'consents', 'segment_plans', 'ayah_splits', 'segments', 'recitations', 'goals', 'attendance',
        'home_recordings', 'evaluations', 'fees', 'child_badges', 'listening_tasks', 'listening_log', 'strength_snapshots', 'daily_plans',
        'voice_tasmees', // UPDATE-04 W7 (audio files removed by purge below)
    ];

    public function export(Child $child): array
    {
        $out = ['child' => DB::table('children')->where('id', $child->id)->first(), 'exported_at' => now()->toIso8601String()];
        foreach (self::CHILD_TABLES as $t) {
            if (Schema::hasTable($t)) {
                $out[$t] = DB::table($t)->where('child_id', $child->id)->get();
            }
        }
        if (Schema::hasTable('recitations') && Schema::hasTable('recitation_errors')) {
            $out['recitation_errors'] = DB::table('recitation_errors')->whereIn('recitation_id', DB::table('recitations')->where('child_id', $child->id)->pluck('id'))->get();
        }
        if (Schema::hasTable('segments') && Schema::hasTable('segment_reviews')) {
            $out['segment_reviews'] = DB::table('segment_reviews')->whereIn('segment_id', DB::table('segments')->where('child_id', $child->id)->pluck('id'))->get();
        }
        unset($out['child']->child_pin_hash, $out['child']->kid_token_hash);
        if (isset($out['child']->prefs) && is_string($out['child']->prefs) && ($p = json_decode($out['child']->prefs, true)) && isset($p['kid_qr'])) {
            unset($p['kid_qr']); // UPDATE-08 W4: the child's sign-in QR never leaves the system
            $out['child']->prefs = json_encode($p, JSON_UNESCAPED_UNICODE);
        }

        return $out;
    }

    public function purge(Child $child, int $byUserId): void
    {
        $code = $child->code;
        $files = [];
        if ($child->photo) {
            $files[] = $child->photo;
        }
        if (Schema::hasTable('home_recordings')) {
            $files = array_merge($files, DB::table('home_recordings')->where('child_id', $child->id)->pluck('file_path')->all());
        }
        if (Schema::hasTable('voice_tasmees')) {
            $files = array_merge($files, DB::table('voice_tasmees')->where('child_id', $child->id)->whereNull('audio_deleted_at')->whereNotNull('audio_path')->pluck('audio_path')->all());
        }
        DB::transaction(function () use ($child) {
            if (Schema::hasTable('recitation_errors')) {
                DB::table('recitation_errors')->whereIn('recitation_id', DB::table('recitations')->where('child_id', $child->id)->pluck('id'))->delete();
            }
            if (Schema::hasTable('segment_reviews')) {
                DB::table('segment_reviews')->whereIn('segment_id', DB::table('segments')->where('child_id', $child->id)->pluck('id'))->delete();
            }
            foreach (self::CHILD_TABLES as $t) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->where('child_id', $child->id)->delete();
                }
            }
            // activity log rows about this child are anonymised (keep the audit trail, drop personal data)
            DB::table('activity_log')->where('subject_type', Child::class)->where('subject_id', $child->id)->update(['properties' => null]);
            DB::table('children')->where('id', $child->id)->delete();
        });
        foreach (array_filter($files) as $f) {
            Storage::disk('local')->delete($f);
        }
        activity('children')->causedBy($byUserId)->withProperties(['code' => $code])->log('child data permanently deleted');
    }
}

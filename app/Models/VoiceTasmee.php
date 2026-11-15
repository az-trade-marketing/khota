<?php

namespace App\Models;

use App\Models\Concerns\StampsGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/** UPDATE-04 W7 «التسميع الآلي»: a recorded session → ASR → alignment → provisional recitation(s) → human review. */
class VoiceTasmee extends Model
{
    use StampsGroup;

    protected $guarded = [];

    protected $casts = ['items' => 'array', 'transcript' => 'array', 'alignment' => 'array', 'recitation_ids' => 'array',
        'reviewed_at' => 'datetime', 'audio_deleted_at' => 'datetime', 'proposed_score' => 'float', 'confidence' => 'float', 'rtf' => 'float', 'by_child' => 'boolean'];

    public const STATUS = ['uploading' => 'بيترفع', 'queued' => 'مستني', 'processing' => 'بيتصحح', 'done' => 'جاهز للمراجعة',
        'needs_review' => 'محتاج مراجعة', 'reviewed' => 'اتراجع', 'failed' => 'محصلش'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function audioUrl(): ?string
    {
        return $this->audio_path && ! $this->audio_deleted_at ? URL::temporarySignedRoute('voice.audio', now()->addMinutes(60), ['voice' => $this->id]) : null;
    }
}

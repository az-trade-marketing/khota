<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class HomeRecording extends Model
{
    protected $guarded = [];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function signedUrl(): string
    {
        return URL::temporarySignedRoute('recordings.audio', now()->addMinutes(60), ['recording' => $this->id]);
    }
}

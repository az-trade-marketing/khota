<?php

namespace App\Models;

use App\Support\Ar;
use App\Support\Protection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Child extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'birth_date', 'gender', 'photo', 'halaqa_id', 'joined_at', 'status', 'notes',
        'child_pin_hash', 'plan_direction', 'far_review_daily', 'suggested_reciter', 'prefs',
    ];

    protected $hidden = ['child_pin_hash'];

    protected $casts = ['birth_date' => 'date', 'joined_at' => 'date', 'prefs' => 'array', 'protected' => 'boolean'];

    public const STATUSES = ['active' => 'منتظم', 'paused' => 'متوقف مؤقتًا', 'left' => 'ترك الدار'];

    protected static function booted(): void
    {
        static::addGlobalScope(new Scopes\OnboardScope);
        static::saving(fn ($m) => Protection::assertWritable($m, 'save'));
        static::deleting(fn ($m) => Protection::assertWritable($m, 'delete'));
        static::saving(function (Child $c) {
            $c->name_normalized = Ar::normalize($c->name);
        });
        static::creating(function (Child $c) {
            if (! $c->code) {
                $c->code = self::nextCode();
            }
        });
    }

    public static function nextCode(): string
    {
        $last = static::withoutGlobalScopes()->where('code', 'like', 'CH-%')->orderByDesc('id')->value('code');
        $n = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'CH-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function halaqa(): BelongsTo
    {
        return $this->belongsTo(Halaqa::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guardians', 'child_id', 'user_id')
            ->withPivot(['relation', 'is_primary', 'family_teacher'])->withTimestamps();
    }

    public function ageAt(?Carbon $at = null): ?int
    {
        return $this->birth_date ? (int) $this->birth_date->diffInYears($at ?? now()) : null;
    }

    public function initial(): string
    {
        return mb_substr(trim($this->name), 0, 1);
    }

    /** "٩ سنين · حلقة الفجر · الشيخ محمود" (header subtitle). */
    public function subtitle(): string
    {
        $parts = [];
        if (($a = $this->ageAt()) !== null) {
            $parts[] = Ar::years($a);
        }
        if ($this->halaqa) {
            $parts[] = $this->halaqa->name;
            if ($this->halaqa->teacher) {
                $parts[] = $this->halaqa->teacher->name;
            }
        } else {
            $parts[] = 'مع الأسرة';
        }

        return implode(' · ', $parts);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'birth_date', 'gender', 'halaqa_id', 'status', 'plan_direction', 'far_review_daily'])
            ->logOnlyDirty()->useLogName('children');
    }
}

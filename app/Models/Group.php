<?php

namespace App\Models;

use App\Support\Protection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** UPDATE-02 W2: a group (أسرة / مسجد / دار تحفيظ) = permission team. */
class Group extends Model
{
    protected $guarded = [];

    protected $casts = ['protected' => 'boolean'];

    public const TYPES = ['family' => 'أسرة', 'mosque' => 'مسجد', 'dar' => 'دار تحفيظ', 'individual' => 'فردي'];

    /** Types a manager / the request form may choose (فردي is created by self sign-up only). */
    public const GROUP_TYPES = ['family', 'mosque', 'dar'];

    /** Wording per type (same features). */
    public const WORDS = [
        'family' => ['sub' => 'مجموعة', 'subs' => 'المجموعات الفرعية', 'icon' => '🏡'],
        // UPDATE-07 W0: one wording everywhere (Nasser) — «المجموعات الفرعية»
        'mosque' => ['sub' => 'مجموعة فرعية', 'subs' => 'المجموعات الفرعية', 'icon' => '🕌'],
        'dar' => ['sub' => 'مجموعة فرعية', 'subs' => 'المجموعات الفرعية', 'icon' => '📖'],
        'individual' => ['sub' => 'مجموعتي', 'subs' => 'مجموعتي', 'icon' => '🧭'],
    ];

    protected static function booted(): void
    {
        static::saving(fn ($m) => Protection::assertWritable($m, 'save'));
        static::deleting(fn ($m) => Protection::assertWritable($m, 'delete'));
    }

    public function word(string $k): string
    {
        return self::WORDS[$this->type][$k] ?? self::WORDS['dar'][$k];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function halaqat(): HasMany
    {
        return $this->hasMany(Halaqa::class);
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Child::class, 'child_group')->withPivot(['halaqa_id', 'joined_at'])->withTimestamps();
    }

    public function memberIds(): array
    {
        return DB::table('model_has_roles')->where('team_id', $this->id)->where('model_type', User::class)
            ->distinct()->pluck('model_id')->all();
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        $v = DB::table('group_settings')->where('group_id', $this->id)->where('key', $key)->value('value');

        return $v === null ? $default : json_decode($v, true);
    }
}

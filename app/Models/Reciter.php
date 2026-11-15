<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reciter extends Model
{
    protected $guarded = [];

    protected $casts = ['has_word_timings' => 'boolean', 'includes_basmala' => 'boolean', 'is_default' => 'boolean', 'active' => 'boolean', 'import_report' => 'array', 'imported_at' => 'datetime', 'broken' => 'array', 'verified_at' => 'datetime', 'verified_pct' => 'float'];

    public const STYLES = ['murattal' => 'مرتل', 'muallim' => 'معلم', 'mujawwad' => 'مجوّد'];

    /** AUDIO.md §9 decided list (slug => [name, style, EveryAyah folder]). */
    public const DECIDED = [
        'husary' => ['محمود خليل الحصري', 'murattal', 'Husary_64kbps', 1],
        'abdulbasit-murattal' => ['عبد الباسط عبد الصمد — مرتل', 'murattal', 'Abdul_Basit_Murattal_64kbps', 2],
        'abdulbasit-mujawwad' => ['عبد الباسط عبد الصمد — مجوّد', 'mujawwad', 'Abdul_Basit_Mujawwad_128kbps', 3],
        'shatri' => ['أبو بكر الشاطري', 'murattal', 'Abu_Bakr_Ash-Shaatree_128kbps', 4],
        'ajmi' => ['أحمد بن علي العجمي', 'murattal', 'ahmed_ibn_ali_al_ajamy_128kbps', 5],
        'afasy' => ['مشاري العفاسي', 'murattal', 'Alafasy_128kbps', 6],
        'minshawy-murattal' => ['محمد صدّيق المنشاوي — مرتل', 'murattal', 'Minshawy_Murattal_128kbps', 7], // UPDATE-08 W1
    ];

    public static function default(): ?self
    {
        return static::where('active', true)->where('is_default', true)->first() ?? static::where('active', true)->orderBy('sort')->first();
    }
}

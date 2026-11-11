<?php

namespace App\Livewire\Admin;

use App\Support\Form;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «طاعاتي» items editor (UPDATE-01 W7). Optional text per item requires a source AND a reviewer — the system writes no religious text. */
#[Layout('layouts.admin', ['title' => 'طاعاتي — البنود'])]
class Deeds extends Component
{
    public array $rows = [];

    public const ICONS = ['sun' => 'شمس', 'moon' => 'قمر', 'bed' => 'سرير', 'book' => 'مصحف', 'heart' => 'قلب', 'hand' => 'إيد', 'star' => 'نجمة'];

    public const CATS = ['prayer' => 'صلاة', 'adhkar' => 'أذكار', 'quran' => 'قرآن', 'sunnah' => 'سنن', 'good' => 'أعمال خير'];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
        $this->load();
    }

    private function load(): void
    {
        $this->rows = DB::table('deed_items')->orderBy('sort')->get()->map(fn ($r) => (array) $r + ['days_list' => $r->days ? json_decode($r->days, true) : []])->all();
    }

    public function add(): void
    {
        $this->rows[] = ['id' => null, 'key' => '', 'name_ar' => '', 'category' => 'good', 'kind' => 'check', 'icon' => 'star', 'points' => 5, 'min_age' => null,
            'days_list' => [], 'linked_plan' => false, 'note' => '', 'note_source' => '', 'note_reviewer' => '', 'active' => true];
    }

    public function save(): void
    {
        $this->rows = array_map(fn ($r) => Form::normalize($r, ['active', 'linked_plan'], ['name_ar', 'key', 'note', 'note_source', 'note_reviewer', 'category', 'kind', 'icon']), $this->rows);
        $this->validate(['rows.*.name_ar' => 'required|string|max:40', 'rows.*.points' => 'required|integer|min:0|max:100', 'rows.*.min_age' => 'nullable|integer|min:3|max:18',
            'rows.*.category' => 'required|in:prayer,adhkar,quran,sunnah,good', 'rows.*.kind' => 'required|in:prayer,check', 'rows.*.icon' => 'required|in:'.implode(',', array_keys(self::ICONS))]);
        foreach ($this->rows as $i => $r) {
            if (! empty($r['note']) && (empty($r['note_source']) || empty($r['note_reviewer']))) {
                $this->addError("rows.$i.note", 'النص الاختياري لازم يكون له مصدر ومراجع.');

                return;
            }
        }
        foreach ($this->rows as $i => $r) {
            $data = ['name_ar' => $r['name_ar'], 'category' => $r['category'], 'kind' => $r['kind'], 'icon' => $r['icon'], 'points' => $r['points'], 'min_age' => $r['min_age'],
                'days' => ! empty($r['days_list']) ? json_encode(array_values(array_map('intval', $r['days_list']))) : null, 'linked_plan' => (bool) ($r['linked_plan'] ?? false),
                'note' => $r['note'] ?: null, 'note_source' => $r['note_source'] ?: null, 'note_reviewer' => $r['note_reviewer'] ?: null,
                'sort' => $i + 1, 'active' => (bool) ($r['active'] ?? true), 'updated_at' => now()];
            $r['id'] ? DB::table('deed_items')->where('id', $r['id'])->update($data)
                : DB::table('deed_items')->insert($data + ['key' => 'custom_'.substr(md5(uniqid('', true)), 0, 10), 'created_at' => now()]);
        }
        activity('deeds')->causedBy(auth()->user())->log('deed items saved');
        $this->load();
        $this->dispatch('toast', msg: 'اتحفظت البنود ✓');
    }

    public function render()
    {
        return view('livewire.admin.deeds');
    }
}

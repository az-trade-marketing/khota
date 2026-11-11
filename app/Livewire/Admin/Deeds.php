<?php

namespace App\Livewire\Admin;

use App\Models\Group;
use App\Support\Form;
use App\Support\GroupContext;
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
        // UPDATE-02 W2: defaults (shared) + this group's own items; a default hidden by the group shows as off
        $gid = GroupContext::id();
        $hidden = $gid ? (array) (Group::find($gid)?->setting('deed_items_hidden', []) ?? []) : [];
        $this->rows = DB::table('deed_items')->where(fn ($q) => $q->whereNull('group_id')->when($gid, fn ($w) => $w->orWhere('group_id', $gid)))
            ->orderBy('sort')->get()->map(fn ($r) => in_array($r->id, $hidden) ? tap($r, fn () => $r->active = 0) : $r)->map(fn ($r) => (array) $r + ['days_list' => $r->days ? json_decode($r->days, true) : []])->all();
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
        $hidden = [];
        foreach ($this->rows as $i => $r) {
            $data = ['name_ar' => $r['name_ar'], 'category' => $r['category'], 'kind' => $r['kind'], 'icon' => $r['icon'], 'points' => $r['points'], 'min_age' => $r['min_age'],
                'days' => ! empty($r['days_list']) ? json_encode(array_values(array_map('intval', $r['days_list']))) : null, 'linked_plan' => (bool) ($r['linked_plan'] ?? false),
                'note' => $r['note'] ?: null, 'note_source' => $r['note_source'] ?: null, 'note_reviewer' => $r['note_reviewer'] ?: null,
                'sort' => $i + 1, 'active' => (bool) ($r['active'] ?? true), 'updated_at' => now()];
            $gid = GroupContext::id();
            $isDefault = $r['id'] && DB::table('deed_items')->where('id', $r['id'])->whereNull('group_id')->exists();
            if ($gid && $isDefault && ! auth()->user()->isOwner()) {
                // a group never edits the shared defaults: switching one off only hides it in this group
                $hidden[$r['id']] = ! (bool) ($r['active'] ?? true);

                continue;
            }
            $r['id'] ? DB::table('deed_items')->where('id', $r['id'])->when($gid && ! $isDefault, fn ($q) => $q->where('group_id', $gid))->update($data)
                : DB::table('deed_items')->insert($data + ['group_id' => $gid, 'key' => 'custom_'.substr(md5(uniqid('', true)), 0, 10), 'created_at' => now()]);
        }
        if ($gid = GroupContext::id()) {
            $g = Group::find($gid);
            $list = array_values(array_unique(array_merge(array_diff((array) $g->setting('deed_items_hidden', []), array_keys(array_filter($hidden ?? [], fn ($h) => ! $h))),
                array_keys(array_filter($hidden ?? [], fn ($h) => $h)))));
            DB::table('group_settings')->updateOrInsert(['group_id' => $gid, 'key' => 'deed_items_hidden'], ['value' => json_encode($list), 'updated_at' => now(), 'created_at' => now()]);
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

<div class="space-y-4">
    @foreach ($alerts as $a)<div role="alert" class="bg-red-soft text-red rounded-btn px-4 py-3 text-sm font-bold">{{ $a }}</div>@endforeach
    @if ($setupNeeded && auth()->user()->can('settings.manage'))
        <x-card title="ابدأ تجهيز الدار">
            <ol class="list-decimal pr-5 text-sm leading-8">
                <li><a class="text-green font-bold" href="{{ route('admin.settings') }}">اسم الدار واللوجو والتليفون</a></li>
                <li><a class="text-green font-bold" href="{{ route('admin.teachers') }}">ضيف المحفظين</a></li>
                <li><a class="text-green font-bold" href="{{ route('admin.halaqat') }}">اعمل المجموعات الفرعية</a></li>
                <li><a class="text-green font-bold" href="{{ route('admin.children') }}">ضيف الأطفال (أو ارفع ملف Excel)</a></li>
            </ol>
        </x-card>
    @endif
    @if ($owner)
        {{-- UPDATE-07 W0: the platform owner's shortcuts (whole platform, not the open group) --}}
        <div class="bg-gold-soft bg-opacity-60 rounded-card p-4">
            <div class="font-bold text-gold-ink mb-2">★ المنصة كلها</div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
                <a href="{{ route('admin.owner.users') }}" wire:navigate class="bg-surface rounded-tile border border-line p-3"><div class="text-2xl font-bold">{{ ar($owner['users']) }}</div>كل المستخدمين ‹</a>
                <a href="{{ route('admin.groups') }}" wire:navigate class="bg-surface rounded-tile border border-line p-3"><div class="text-2xl font-bold">{{ ar($owner['groups']) }}</div>مجموعة ‹</a>
                <a href="{{ route('admin.owner.users', ['only' => 'individual']) }}" wire:navigate class="bg-surface rounded-tile border border-line p-3"><div class="text-2xl font-bold">{{ ar($owner['individual']) }}</div>حساب فردي ‹</a>
                <a href="{{ route('admin.owner.users', ['only' => 'never']) }}" wire:navigate class="bg-surface rounded-tile border border-line p-3"><div class="text-2xl font-bold">{{ ar($owner['never']) }}</div>عمرهم ما دخلوا ‹</a>
            </div>
        </div>
    @endif
    <div class="font-bold text-muted text-sm">{{ \App\Support\GroupContext::group()?->name }}</div>
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach ($counts as $label => $n)
            <div class="bg-surface rounded-tile border border-line p-4"><div class="text-2xl font-bold">{{ ar($n) }}</div><div class="text-sm text-muted">{{ $label }}</div></div>
        @endforeach
    </div>
    <div class="grid lg:grid-cols-2 gap-4">
        <x-card title="مواعيد النهارده" :sub="\App\Support\Ar::date(now(), true)">
            @forelse ($sessions as $h)
                @php($s = ($att[$h->id] ?? collect())->pluck('n', 'status'))
                @php($marked = $s->sum())
                <div class="flex items-center border-t border-line py-2 first:border-0">
                    <div class="flex-1"><div class="font-bold">{{ $h->name }}</div><div class="text-xs text-muted">{{ $h->teacher?->name }} · {{ \App\Support\Ar::digits($h->schedule['time'] ?? '') }}</div></div>
                    <div class="text-sm ml-3">
                        @if ($marked)
                            <span class="text-green font-bold">{{ ar((int) (($s['present'] ?? 0) + ($s['late'] ?? 0))) }} حاضر</span> · <span class="text-red">{{ ar((int) ($s['absent'] ?? 0)) }} غايب</span> · من {{ ar($h->children_count) }}
                        @else <span class="text-gold-ink">الحضور لسه متسجلش</span> @endif
                    </div>
                    <x-btn variant="ghost" :href="route('attendance.sheet', $h)">الكشف</x-btn>
                </div>
            @empty
                <div class="text-sm text-muted">مفيش مواعيد النهارده.</div>
            @endforelse
        </x-card>
        <x-card title="أطفال محتاجين متابعة">
            @forelse ($risk as $r)
                <a href="{{ route('admin.children.show', $r['child']) }}" class="flex items-center border-t border-line py-2 first:border-0">
                    <span class="w-8 h-8 flex-shrink-0 rounded-full bg-gold text-on-gold flex items-center justify-center font-bold text-sm ml-2">{{ $r['child']->initial() }}</span>
                    <span class="flex-1"><span class="font-bold">{{ $r['child']->name }}</span> <span class="text-xs text-muted">· {{ $r['child']->halaqa?->name ?? 'مع الأسرة' }}</span></span>
                    <span class="text-xs text-red">{{ $r['why'] }}</span>
                </a>
            @empty
                <div class="text-sm text-muted">كله تمام ✓</div>
            @endforelse
        </x-card>
    </div>
    <x-card title="مقارنة المجموعات الفرعية" :sub="$lastPeriod ? 'متوسط التقييم — '.\App\Support\Ar::MONTHS[(int) substr($lastPeriod, 5, 2) - 1].' '.\App\Support\Ar::digits(substr($lastPeriod, 0, 4)) : 'لسه مفيش تقييمات'">
        <div class="space-y-3">
            @foreach ($halaqat as $h)
                @php($v = $byHalaqa->get($h->id))
                <div class="flex items-center text-sm">
                    <span class="w-32 flex-shrink-0 font-bold ml-3">{{ $h->name }}</span>
                    <div class="flex-1 h-6 bg-track rounded overflow-hidden"><div class="h-6 bg-green" style="width: {{ $v ? (int) round($v->a) : 0 }}%"></div></div>
                    <span class="w-28 flex-shrink-0 mr-3"><strong>{{ $v ? ar((int) round($v->a)) : '—' }}</strong> <span class="text-xs text-muted">من ١٠٠ · {{ ar($v->n ?? 0) }} طفل</span></span>
                </div>
            @endforeach
            @if ($family)
                <div class="flex items-center text-sm">
                    <span class="w-32 flex-shrink-0 font-bold ml-3">مع الأسرة</span>
                    <div class="flex-1 h-6 bg-track rounded overflow-hidden"><div class="h-6 bg-gold" style="width: {{ (int) round($family->a) }}%"></div></div>
                    <span class="w-28 flex-shrink-0 mr-3"><strong>{{ ar((int) round($family->a)) }}</strong> <span class="text-xs text-muted">من ١٠٠ · {{ ar($family->n) }} طفل</span></span>
                </div>
            @endif
        </div>
    </x-card>
    <div class="text-xs text-muted">مساحة تسجيلات البيت: {{ \App\Support\Ar::num($storageMb) }} ميجا · بتتمسح بعد المراجعة بـ {{ ar((int) $settings->get('audio_retention_days')) }} يوم.</div>
</div>

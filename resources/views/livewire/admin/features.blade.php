<div class="space-y-4 max-w-3xl">
    @if ($groups->isNotEmpty())
        <form method="GET" class="flex items-end [&>*]:m-1.5">
            <label class="text-sm flex-1">الخصائص بتاعة مجموعة
                <select name="group" onchange="this.form.submit()" class="block w-full mt-1 min-h-[44px] rounded-btn border border-pill-line bg-surface px-2">
                    @foreach ($groups as $gg)<option value="{{ $gg->id }}" @selected($gg->id === $g->id)>{{ $gg->name }}</option>@endforeach
                </select></label>
            <noscript><x-btn type="submit">افتح</x-btn></noscript>
        </form>
    @endif
    <form wire:submit="save" class="space-y-4">
        <section class="bg-surface rounded-card border border-line p-4 space-y-3">
            <h2 class="font-bold">التسميع الآلي («سمّع بصوتك») — {{ $g->name }}</h2>
            @foreach ([['voice_enabled', 'شغّال في المجموعة دي', 'لو قفلته، زرار «سمّع بصوتك» بيختفي من كل الشاشات.']] as [$k, $l, $h])
                <label class="flex items-start min-h-[44px]">
                    <button type="button" role="switch" aria-checked="{{ $f[$k] ? 'true' : 'false' }}" wire:click="$toggle('f.{{ $k }}')"
                            class="w-12 h-7 rounded-full ml-3 mt-0.5 relative shrink-0 {{ $f[$k] ? 'bg-green' : 'bg-track' }}"><span class="absolute top-1 w-5 h-5 rounded-full bg-surface {{ $f[$k] ? 'left-1' : 'right-1' }}"></span></button>
                    <span><b>{{ $l }}</b><span class="block text-xs text-muted">{{ $h }}</span></span>
                </label>
            @endforeach
            <div class="grid sm:grid-cols-3 gap-3 text-sm">
                <x-input type="number" label="دقايق في اليوم للمجموعة" model="f.asr_daily_minutes" min="0" max="1440" />
                <x-input type="number" label="التسجيلات تتمسح بعد (يوم)" model="f.voice_retention_days" min="1" max="365" />
                <x-input type="number" label="يقدر يعدّل الدرجة خلال (يوم)" model="f.auto_review_days" min="1" max="60" />
            </div>
        </section>
        <section class="bg-surface rounded-card border border-line p-4 space-y-3">
            <h2 class="font-bold">أولياء الأمور</h2>
            <label class="flex items-start min-h-[44px]">
                <button type="button" role="switch" aria-checked="{{ $f['guardian_teacher_default'] ? 'true' : 'false' }}" wire:click="$toggle('f.guardian_teacher_default')"
                        class="w-12 h-7 rounded-full ml-3 mt-0.5 relative shrink-0 {{ $f['guardian_teacher_default'] ? 'bg-green' : 'bg-track' }}"><span class="absolute top-1 w-5 h-5 rounded-full bg-surface {{ $f['guardian_teacher_default'] ? 'left-1' : 'right-1' }}"></span></button>
                <span><b>ولي الأمر الجديد يبقى هو المحفظ من الأول</b><span class="block text-xs text-muted">لما تربط ولي أمر بطفل. (الطفل اللي مالوش محفظ، ولي أمره محفظه تلقائي في كل الأحوال.)</span></span>
            </label>
            <label class="flex items-start">
                <button type="button" role="switch" aria-checked="{{ $f['kid_marks_need_confirm'] ? 'true' : 'false' }}" wire:click="$toggle('f.kid_marks_need_confirm')"
                        class="w-12 h-7 rounded-full ml-3 mt-0.5 relative shrink-0 {{ $f['kid_marks_need_confirm'] ? 'bg-green' : 'bg-track' }}"><span class="absolute top-1 w-5 h-5 rounded-full bg-surface {{ $f['kid_marks_need_confirm'] ? 'left-1' : 'right-1' }}"></span></button>
                <span><b>«حفظت ✓» من حساب الطفل محتاجة تأكيد</b><span class="block text-xs text-muted">الطفل يعلّم بنفسه، وولي الأمر أو المحفظ يدوس «أكّد ✓» عشان تتحسب. (تسجيلات صوت الطفل دايمًا بتستنى مراجعة الكبار.)</span></span>
            </label>
        </section>
        <section class="bg-surface rounded-card border border-line p-4 space-y-3">
            <h2 class="font-bold">التذكير (افتراضي للأعضاء الجداد)</h2>
            <div class="grid sm:grid-cols-4 gap-3 text-sm">
                <x-input type="time" label="ميعاد التذكير" model="f.reminder_time_default"  />
                <x-input type="number" label="أقصى عدد في اليوم" model="f.reminder_max_default" min="1" max="6" />
                <x-input type="time" label="هدوء من" model="f.reminder_quiet_from"  />
                <x-input type="time" label="لحد" model="f.reminder_quiet_to"  />
            </div>
        </section>
        @if (auth()->user()->isOwner())
            <section class="bg-surface rounded-card border border-line p-4 space-y-2">
                <h2 class="font-bold">مساحة التخزين (المالك بس)</h2>
                <x-input type="number" label="الحد الأقصى بالميجا (فاضي = من غير حد)" model="f.storage_quota_mb" min="50" class="sm:w-60" />
            </section>
        @endif
        <x-btn type="submit" class="w-full sm:w-auto">احفظ خصائص «{{ $g->name }}»</x-btn>
    </form>
    @if (auth()->user()->isOwner())
        <form wire:submit="savePlatform" class="bg-surface rounded-card border border-gold p-4 space-y-3">
            <h2 class="font-bold">المنصة كلها (المالك بس)</h2>
            <label class="flex items-start min-h-[44px]">
                <button type="button" role="switch" aria-checked="{{ $p['self_signup'] ? 'true' : 'false' }}" wire:click="$toggle('p.self_signup')"
                        class="w-12 h-7 rounded-full ml-3 mt-0.5 relative shrink-0 {{ $p['self_signup'] ? 'bg-green' : 'bg-track' }}"><span class="absolute top-1 w-5 h-5 rounded-full bg-surface {{ $p['self_signup'] ? 'left-1' : 'right-1' }}"></span></button>
                <span><b>التسجيل مفتوح («سجّل»)</b><span class="block text-xs text-muted">أي حد يعمل حساب لنفسه أو لعيلته أو مسجده أو داره — من غير موافقة، والتسجيلات الجديدة بتوصلك في «تسجيلات جديدة».</span></span>
            </label>
            <x-btn type="submit" variant="outline">احفظ</x-btn>
        </form>
    @endif
</div>

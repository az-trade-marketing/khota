<div class="space-y-4">
    <div class="flex flex-wrap -m-1">
        @foreach (\App\Livewire\Admin\Settings::SECTIONS as $k => $label)
            <x-pill class="m-1" :on="$section === $k" wire:click="$set('section', '{{ $k }}')">{{ $label }}</x-pill>
        @endforeach
    </div>

    <form wire:submit="save">
    @if ($section === 'dar')
        <x-card title="بيانات الدار" sub="بتظهر جنب «{{ \App\Services\Brand::name() }}» في الهيدر وصفحة الدخول والتقارير">
            <div class="grid lg:grid-cols-2 gap-4">
                <x-input label="اسم الدار" model="f.dar_name" />
                <x-input label="تليفون الدار" model="f.dar_phone" ltr inputmode="tel" />
                <div>
                    <div class="text-sm font-bold mb-1">لوجو الدار (PNG/JPG، أقل من ١ ميجا)</div>
                    @if ($settings->get('dar_logo'))
                        <div class="flex items-center mb-2"><img src="{{ route('dar.logo') }}?v={{ md5((string) $settings->get('dar_logo')) }}" alt="اللوجو الحالي" class="w-14 h-14 rounded-full border border-line ml-3"><x-btn variant="danger" wire:click="removeLogo">امسح اللوجو</x-btn></div>
                    @endif
                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="block text-sm">
                    <x-field-error name="logo" />
                </div>
            </div>
        </x-card>
    @elseif ($section === 'seg')
        <x-card title="تقسيم السور" sub="الافتراضي للدار — المحفظ أو ولي الأمر يقدر يغيره لكل طفل">
            <div class="grid lg:grid-cols-3 gap-4">
                <x-input type="number" label="حجم الجزء (آيات)" model="f.default_segment_size" min="3" max="40" />
                <x-input type="number" label="السورة القصيرة: لحد كام آية زيادة تفضل جزء واحد" model="f.short_surah_extra" min="0" max="20" hint="مثال: الحجم ١٠ + ٤ = السورة لحد ١٤ آية جزء واحد" />
                <x-input type="number" label="الآية الطويلة (عدد كلمات) لاقتراح تقسيمها" model="f.long_ayah_words" />
                <x-input type="number" label="حجم الجزء المقترح من الآية (كلمات)" model="f.ayah_part_words" />
                <x-input type="number" label="أقل جزء مسموح (كلمات)" model="f.min_part_words" />
            </div>
        </x-card>
    @elseif ($section === 'plan')
        <x-card title="الخطة اليومية">
            <div class="grid lg:grid-cols-3 gap-4">
                <x-input type="number" label="عدد أجزاء المراجعة القديمة يوميًا" model="f.far_review_daily" />
                <x-input type="number" label="الربط: الأجزاء المحفوظة آخر كام يوم" model="f.near_review_days" />
                <x-input type="number" label="أقصى عدد آيات جديدة في اليوم" model="f.daily_new_ayat_cap" />
                <x-input type="number" label="أقصى عدد أجزاء مراجعة في اليوم" model="f.daily_review_segments_cap" />
                <div>
                    <label class="block text-sm font-bold mb-1" for="ws">أول يوم في الأسبوع</label>
                    <select id="ws" wire:model="f.week_start" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3">
                        <option value="6">السبت</option><option value="0">الأحد</option><option value="1">الاثنين</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1" for="pd">اتجاه الحفظ الافتراضي</label>
                    <select id="pd" wire:model="f.plan_direction_default" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3">
                        <option value="backward">من الناس للبقرة</option><option value="forward">من الفاتحة للأمام</option>
                    </select>
                </div>
            </div>
        </x-card>
    @elseif ($section === 'tasmee')
        <x-card title="تعديل الدرجة يدويًا" sub="المحفظ أو ولي الأمر يقدر يعدّل الدرجة اللي السيستم حسبها">
            <div class="flex flex-wrap -m-1 mb-3">
                @foreach (['limit' => 'بحد أقصى', 'disabled' => 'ممنوع التعديل', 'unlimited' => 'بدون حد'] as $k => $l)
                    <x-pill class="m-1" :on="($f['adjust_mode'] ?? '') === $k" wire:click="$set('f.adjust_mode', '{{ $k }}')">{{ $l }}</x-pill>
                @endforeach
            </div>
            @if (($f['adjust_mode'] ?? '') === 'limit')
                <x-input type="number" step="0.25" class="max-w-xs" label="أقصى فرق مسموح (درجة لفوق أو لتحت)" model="f.max_manual_adjust" hint="الإدارة والمشرف مش ليهم حد." />
            @endif
        </x-card>
        {{-- UPDATE-04 W7 automatic tasmee policy (per group) --}}
        <x-card title="التسميع الآلي «سمّع بصوتك»" sub="الصوت بيتصحح على سيرفر «خُطا» بس، والدرجة الآلية مؤقتة لحد ما المحفظ أو ولي الأمر يراجعها">
            <div class="grid gap-3 sm:grid-cols-3">
                <x-input type="number" label="التسجيلات بتتمسح بعد (يوم)" model="f.voice_retention_days" min="1" max="365" ltr />
                <x-input type="number" label="دقايق التصحيح الآلي في اليوم (للمجموعة)" model="f.asr_daily_minutes" min="0" max="1440" ltr />
                <x-input type="number" label="المراجعة مسموحة لحد (يوم)" model="f.auto_review_days" min="1" max="60" ltr />
            </div>
        </x-card>
    @elseif ($section === 'reminders')
        <x-card title="التذكير — الافتراضي لأعضاء المجموعة" sub="كل عضو يقدر يغيّر مواعيده من «التذكير» في القائمة">
            <div class="grid gap-3 sm:grid-cols-2">
                <x-input type="time" label="معاد التذكير" model="f.reminder_time_default" ltr />
                <x-input type="number" label="أقصى عدد في اليوم" model="f.reminder_max_default" min="1" max="6" ltr />
                <x-input type="time" label="الهدوء من" model="f.reminder_quiet_from" ltr />
                <x-input type="time" label="لحد" model="f.reminder_quiet_to" ltr />
            </div>
        </x-card>
    @else
        <x-card title="أخرى">
            <div class="grid lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-1" for="rd">يوم التقرير الأسبوعي لولي الأمر</label>
                    <select id="rd" wire:model="f.report_day" class="w-full min-h-[44px] rounded-btn border border-pill-line bg-surface px-3">
                        @foreach (\App\Support\Ar::DAYS as $i => $d)<option value="{{ $i }}">{{ $d }}</option>@endforeach
                    </select>
                </div>
                <x-input type="time" label="الساعة" model="f.report_time" />
                @if (auth()->user()->isOwner()) {{-- UPDATE-02: platform-level settings (owner only) --}}
                <x-input type="number" label="مسح تسجيلات البيت بعد المراجعة بـ (يوم)" model="f.audio_retention_days" />
                <x-input type="number" label="أقصى مساحة للتلاوات بدون نت على الجهاز (ميجا)" model="f.audio_offline_cap_mb" />
                <label class="flex items-center min-h-[44px]"><input type="checkbox" wire:model="f.admin_totp" class="w-5 h-5 ml-2"> تحقق بخطوتين (TOTP) للإدارة — اختياري</label>
                @endif
            </div>
        </x-card>
    @endif
    <div class="mt-3"><x-btn type="submit" wire:loading.attr="disabled">حفظ</x-btn></div>
    </form>

    @if ($section === 'tasmee')
        <x-card title="أنواع الأخطاء" sub="الخصم من ١٠ لكل خطأ">
            <div class="space-y-2">
                @foreach ($errorTypes as $i => $t)
                    <div class="grid grid-cols-12 gap-2 items-center" wire:key="et-{{ $i }}">
                        <span class="col-span-1 w-6 h-6 rounded" style="background: {{ $t['color'] }}"></span>
                        <input class="col-span-4 min-h-[44px] rounded-btn border border-pill-line px-3" wire:model="errorTypes.{{ $i }}.name_ar" aria-label="الاسم">
                        <input class="col-span-2 min-h-[44px] rounded-btn border border-pill-line px-3" type="number" step="0.25" wire:model="errorTypes.{{ $i }}.cost" aria-label="الخصم">
                        <input class="col-span-3 min-h-[44px] rounded-btn border border-pill-line px-2" dir="ltr" wire:model="errorTypes.{{ $i }}.color" aria-label="اللون">
                        <label class="col-span-2 text-sm flex items-center"><input type="checkbox" class="w-5 h-5 ml-1" wire:model="errorTypes.{{ $i }}.active"> مفعّل</label>
                    </div>
                @endforeach
                @error('errorTypes.*')<div class="text-sm text-red">{{ $message }}</div>@enderror
            </div>
            <div class="mt-3 flex space-x-reverse space-x-2"><x-btn variant="outline" wire:click="addErrorType">+ نوع جديد</x-btn><x-btn wire:click="saveErrorTypes">حفظ الأنواع</x-btn></div>
        </x-card>
        <x-card title="سلم درجات التسميع" sub="الدرجة من ١٠ → التقدير">
            <div class="space-y-2">
                @foreach ($grades as $i => $g)
                    <div class="grid grid-cols-12 gap-2 items-center" wire:key="gr-{{ $i }}">
                        <input class="col-span-5 min-h-[44px] rounded-btn border border-pill-line px-3" wire:model="grades.{{ $i }}.name_ar" aria-label="التقدير">
                        <span class="col-span-1 text-sm text-muted text-center">من</span>
                        <input class="col-span-2 min-h-[44px] rounded-btn border border-pill-line px-3" type="number" step="0.25" wire:model="grades.{{ $i }}.min_score" aria-label="أقل درجة">
                        <input class="col-span-3 min-h-[44px] rounded-btn border border-pill-line px-2" dir="ltr" wire:model="grades.{{ $i }}.color" aria-label="اللون">
                        <button type="button" class="col-span-1 text-red text-sm min-h-[44px]" wire:click="removeGrade({{ $i }})" aria-label="حذف">✕</button>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 flex space-x-reverse space-x-2"><x-btn variant="outline" wire:click="addGrade">+ تقدير</x-btn><x-btn wire:click="saveGrades">حفظ السلم</x-btn></div>
        </x-card>
    @endif
</div>

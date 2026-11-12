{{-- UPDATE-06 W5 «توفير البيانات» — per device (localStorage), automatic with Save-Data / 2G–3G. + data used this month (≈). --}}
<div {{ $attributes->merge(['class' => 'rounded-btn bg-paper p-3 text-sm']) }} data-khota-ds
     x-data="{ s: { choice: 'auto', on: false, auto: false }, mb: null,
        load() { if (window.khotaDataSaverState) this.s = window.khotaDataSaverState(); if (window.khotaUsage) window.khotaUsage().then((b) => this.mb = b) },
        set(v) { window.khotaDataSaverSet(v); this.load() } }"
     x-init="setTimeout(() => load(), 0)" x-on:khota-net.window="load()">
    <div class="font-bold mb-1">توفير البيانات <span class="font-normal text-muted" x-text="s.on ? '— شغال' + (s.choice === 'auto' ? ' تلقائي (النت ضعيف أو «توفير البيانات» في الموبايل)' : '') : '— مقفول'"></span></div>
    <div class="flex" role="group" aria-label="توفير البيانات">
        @foreach (['auto' => 'تلقائي', '1' => 'شغال', '0' => 'مقفول'] as $v => $l)
            <button type="button" class="flex-1 min-h-[44px] ml-1 last:ml-0 rounded-btn border font-bold"
                    :class="s.choice === '{{ $v }}' ? 'bg-deep text-on-deep border-deep' : 'bg-surface border-pill-line'" :aria-pressed="s.choice === '{{ $v }}' ? 'true' : 'false'"
                    x-on:click="set({{ $v === 'auto' ? "'auto'" : ($v === '1' ? 'true' : 'false') }})">{{ $l }}</button>
        @endforeach
    </div>
    <p class="text-[12px] text-muted mt-1 leading-5">التلاوة بجودة أقل (٣٢ ك.ب/ث)، مفيش تحميل مسبق غير للآية والصفحة الجاية، تسجيلات التسميع بتترفع على الـ Wi-Fi بس، والصور بتظهر لما تدوس.</p>
    <p class="text-[12px] mt-1" x-show="mb !== null" x-text="'البرنامج صرف على الجهاز ده حوالي ' + window.khotaMb(mb || 0) + ' م.ب نت الشهر ده'"></p>
</div>

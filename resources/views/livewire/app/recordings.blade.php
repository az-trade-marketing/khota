<div class="space-y-3">
    <h1 class="text-xl font-bold">تسميع من البيت</h1>
    <div class="bg-surface rounded-card p-3.5 space-y-3"
         x-data="{ rec: null, chunks: [], on: false, secs: 0, t: null, url: null, supported: !!(navigator.mediaDevices && window.MediaRecorder), err: '',
                   async start() {
                       this.err = '';
                       try { const s = await navigator.mediaDevices.getUserMedia({ audio: true }); this.rec = new MediaRecorder(s); }
                       catch (e) { this.err = 'مش قادرين نوصل للمايك — اسمح بالمايك أو ارفع ملف.'; return; }
                       this.chunks = []; this.secs = 0; this.on = true;
                       this.rec.ondataavailable = (e) => this.chunks.push(e.data);
                       this.rec.onstop = () => { const b = new Blob(this.chunks, { type: this.rec.mimeType || 'audio/webm' }); this.url = URL.createObjectURL(b);
                           const ext = (this.rec.mimeType || '').indexOf('mp4') !== -1 ? 'm4a' : 'webm';
                           $wire.set('f.duration', this.secs, false);
                           $wire.upload('file', new File([b], 'home.' + ext, { type: b.type }), () => {}, () => { this.err = 'الرفع فشل، جرب تاني.' });
                           this.rec.stream.getTracks().forEach((tr) => tr.stop()); };
                       this.rec.start(1000);
                       this.t = setInterval(() => { this.secs++; if (this.secs >= 600) this.stop(); }, 1000);
                   },
                   stop() { if (this.rec && this.on) { this.on = false; clearInterval(this.t); this.rec.stop(); } } }">
        <div class="grid grid-cols-3 gap-2">
            <select wire:model="f.surah" class="col-span-3 min-h-[48px] rounded-btn border border-pill-line bg-surface px-2" aria-label="السورة">@foreach ($surahs as $n => $s)<option value="{{ $n }}">{{ ar($n) }} · {{ $s }}</option>@endforeach</select>
            <x-input type="number" label="من آية" model="f.from" min="1" />
            <x-input type="number" label="لحد آية" model="f.to" min="1" />
        </div>
        <template x-if="supported">
            <div class="flex items-center">
                <button type="button" x-show="!on" x-on:click="start()" class="min-h-[52px] flex-1 rounded-btn bg-red text-white font-bold">● ابدأ التسجيل</button>
                <button type="button" x-show="on" x-on:click="stop()" class="min-h-[52px] flex-1 rounded-btn bg-deep text-on-deep font-bold">■ إيقاف</button>
                <span class="mr-3 text-lg font-bold w-20 text-center" x-text="window.khotaDigits(Math.floor(secs / 60)) + ':' + window.khotaDigits(String(secs % 60).padStart(2, '0'))"></span>
            </div>
        </template>
        <audio x-show="url" :src="url" controls class="w-full" x-cloak></audio>
        <div class="text-xs text-muted">أو ارفع ملف صوت (m4a / mp3 / webm) — أقصى ١٠ دقايق أو ١٥ ميجا:</div>
        <input type="file" wire:model="file" accept="audio/*" class="block text-sm">
        <div x-show="err" class="text-sm text-red" x-text="err"></div>
        <x-field-error name="file" /><x-field-error name="f.to" /><x-field-error name="f.duration" />
        <div wire:loading wire:target="file" class="text-sm text-muted">بيترفع…</div>
        <x-btn wire:click="save" class="w-full" wire:loading.attr="disabled" wire:target="file,save">ابعت للمحفظ</x-btn>
        <p class="text-xs text-muted">التسجيل بيتخزن بشكل خاص، وبيتمسح تلقائي بعد مراجعته بـ {{ ar((int) $settings->get('audio_retention_days')) }} يوم.</p>
    </div>
    <div class="bg-surface rounded-card p-3.5 space-y-2">
        <strong>التسجيلات</strong>
        @forelse ($rows as $r)
            <div class="flex items-center border-t border-line pt-2 text-sm">
                <span class="flex-1">{{ app(\App\Services\Quran\QuranRepo::class)->name($r->surah_no) }} {{ ar($r->ayah_from) }}–{{ ar($r->ayah_to) }} · {{ \App\Support\Ar::date($r->created_at) }}</span>
                <span class="text-xs font-bold rounded-full px-2 py-0.5 {{ $r->status === 'reviewed' ? 'bg-mint text-accent' : 'bg-gold-soft text-gold-ink' }}">{{ $r->status === 'reviewed' ? 'اتراجع' : 'مستني المراجعة' }}</span>
            </div>
        @empty
            <div class="text-base text-muted">لسه مفيش تسجيلات. اضغط زرار التسجيل فوق وخلّي الطفل يقرا — المحفظ هيسمعه ويعلّم الأخطاء.</div>
        @endforelse
    </div>
</div>

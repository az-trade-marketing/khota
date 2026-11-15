{{-- UPDATE-08 W5 «اقتراح / شكوى / مشكلة»: plain form (works without JS); with JS: photo shrunk in the browser, offline → outbox --}}
<div class="max-w-xl mx-auto space-y-4" x-data="khotaFeedback()">
    <div>
        <h1 class="text-[24px] font-bold">اقتراح / شكوى / مشكلة</h1>
        <p class="text-sm text-muted leading-6">اكتبلنا أي حاجة — فكرة، حاجة مضايقاك، أو حاجة مش شغالة. ممكن تضيف صورة للشاشة. بنقرا كل رسالة.</p>
    </div>
    @if (session('status'))<div class="bg-mint rounded-card p-3 font-bold" role="status">{{ session('status') }}</div>@endif
    <div x-show="done" x-cloak class="bg-mint rounded-card p-3 font-bold" role="status" x-text="done"></div>
    <form method="POST" action="{{ route('feedback.store') }}" enctype="multipart/form-data" class="bg-surface rounded-card border border-line p-4 space-y-4" x-ref="f" x-on:submit.prevent="send($event)" x-show="!done">
        @csrf
        <input type="hidden" name="page" value="{{ $from }}">
        <div style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0)" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
        <fieldset>
            <legend class="text-sm font-bold mb-2">النوع</legend>
            <div class="grid grid-cols-3">
                @foreach ($types as $k => $l)
                    <label class="m-1 cursor-pointer">
                        <input type="radio" name="type" value="{{ $k }}" class="peer sr-only" @checked(old('type', 'suggestion') === $k)>
                        <span class="flex min-h-[52px] items-center justify-center rounded-btn border-2 border-pill-line font-bold peer-checked:bg-deep peer-checked:border-deep peer-checked:text-on-deep peer-focus-visible:ring-2 peer-focus-visible:ring-accent">{{ $l }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div>
            <label for="fb-msg" class="block text-sm font-bold mb-1">رسالتك</label>
            <textarea id="fb-msg" name="message" rows="5" required minlength="3" maxlength="3000" class="w-full rounded-btn border border-pill-line p-3 leading-7">{{ old('message') }}</textarea>
            <x-field-error name="message" />
        </div>
        <div>
            <div class="text-sm font-bold mb-1">صورة (اختياري — لحد ٥ ميجا)</div>
            <input id="fb-img" type="file" name="image" accept="image/*" class="peer sr-only" x-on:change="pick($event)">
            <label for="fb-img" class="inline-flex min-h-[48px] items-center px-4 rounded-btn border-2 border-dashed border-pill-line font-bold cursor-pointer peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
                <x-icon d="M4 7h3l2-3h6l2 3h3v12H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" class="w-5 h-5 ml-2" /><span x-text="preview ? 'غيّر الصورة' : 'اختار صورة أو صوّر الشاشة'">اختار صورة</span></label>
            <img x-show="preview" x-cloak :src="preview" alt="الصورة اللي اخترتها" class="mt-2 max-h-48 rounded-btn border border-line">
            <x-field-error name="image" />
        </div>
        @guest
            <div class="grid sm:grid-cols-2">
                <div class="m-1"><label for="fb-name" class="block text-sm font-bold mb-1">اسمك (اختياري)</label>
                    <input id="fb-name" name="name" maxlength="80" value="{{ old('name') }}" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3"></div>
                <div class="m-1"><label for="fb-contact" class="block text-sm font-bold mb-1">موبايل أو إيميل عشان نرد (اختياري)</label>
                    <input id="fb-contact" name="contact" maxlength="120" dir="ltr" value="{{ old('contact') }}" class="w-full min-h-[48px] rounded-btn border border-pill-line px-3"></div>
            </div>
        @endguest
        <p class="text-xs text-muted">بيتبعت معاها لوحده: رقم الإصدار، الصفحة اللي كنت فيها، ونوع الجهاز — عشان نفهم المشكلة أسرع.</p>
        <div x-show="err" x-cloak role="alert" class="text-sm text-red" x-text="err"></div>
        <button class="w-full min-h-[56px] rounded-btn bg-deep text-on-deep text-[18px] font-bold" :disabled="busy" x-text="busy ? 'بيتبعت…' : 'ابعت'">ابعت</button>
    </form>
    @if ($mine->isNotEmpty())
        <section id="mine" class="bg-surface rounded-card border border-line p-4">
            <h2 class="font-bold text-[18px] mb-1">رسايلي</h2>
            @foreach ($mine as $m)
                <div class="border-t border-line first:border-0 py-3">
                    <div class="flex items-center text-[13px] text-muted"><span class="flex-1">{{ $types[$m->type] ?? '' }} · {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($m->created_at), false, false) }}</span>
                        <span class="px-2 py-0.5 rounded-full font-bold {{ $m->status === 'solved' ? 'bg-mint text-accent' : 'bg-track' }}">{{ $status[$m->status] ?? $m->status }}</span></div>
                    <div class="mt-1 leading-7 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($m->message, 400) }}</div>
                    @if ($m->reply)<div class="mt-2 bg-paper rounded-btn p-3 leading-7"><b>الرد:</b> <span class="whitespace-pre-line">{{ $m->reply }}</span></div>@endif
                </div>
            @endforeach
        </section>
    @endif
</div>

{{-- AZ credit footer — mandatory, not hideable (CLAUDE.md §10). Zero JS: <details> opens "ما الجديد". --}}
@props(['kid' => false])
@php($v = config('app.version'))
<footer {{ $attributes->merge(['class' => 'text-center text-xs text-muted py-4 px-3 leading-6']) }}>
    {{-- UPDATE-08 W4: the child view has NO links out — the credit stays, as plain text --}}
    @if ($kid)<span>تصميم وتنفيذ AZ For Trade &amp; Marketing · az-eg.net</span>@else<a href="https://az-eg.net" target="_blank" rel="noopener" class="text-muted underline-offset-2 hover:underline">تصميم وتنفيذ AZ For Trade &amp; Marketing · az-eg.net</a>@endif
    <details class="inline-block align-top">
        <summary class="inline cursor-pointer list-none hover:underline">· الإصدار <span dir="ltr">v{{ $v }}</span> · {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse(config('app.build_date')), false, false) }}</summary>
        <div class="mt-2 text-right bg-surface border border-line rounded-card p-3 text-ink max-w-sm mx-auto">
            <div class="font-bold mb-1">ما الجديد</div>
            {{-- UPDATE-06 W4: only the LATEST release here (this footer is on every page) — the full history lives on «عن البرنامج» --}}
            @foreach (collect(config('whatsnew'))->take(1) as $ver => $lines)
                <div class="text-muted mt-1" dir="ltr" style="text-align: right">v{{ $ver }}</div>
                <ul class="list-disc pr-5">
                    @foreach ($lines as $l)<li>{{ $l }}</li>@endforeach
                </ul>
            @endforeach
            @unless ($kid)<a href="{{ route('about') }}#whatsnew" class="inline-flex min-h-[44px] items-center font-bold text-accent underline">كل التحديثات</a>@endunless
        </div>
    </details>
    @unless ($kid)<div class="mt-0.5"><a href="{{ route('feedback.show', ['from' => request()->getRequestUri()]) }}" class="inline-flex min-h-[44px] items-center font-bold text-accent underline">اقتراح / شكوى / مشكلة</a>
        · <a href="{{ route('privacy') }}" class="inline-flex min-h-[44px] items-center underline">الخصوصية</a> · <a href="{{ route('terms') }}" class="inline-flex min-h-[44px] items-center underline">الشروط</a> · <a href="{{ route('legal.delete') }}" class="inline-flex min-h-[44px] items-center underline">حذف الحساب</a></div>@endunless {{-- UPDATE-08 W5 --}}
    <div class="mt-0.5">{{ config('khota.dedication') }}</div>
</footer>

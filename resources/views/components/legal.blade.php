@props(['page', 'version'])
{{-- UPDATE-08 W8 legal pages: tabs + version; Arabic first, English below (same content) --}}
@php($tabs = ['privacy' => 'الخصوصية', 'terms' => 'الشروط', 'rights' => 'الحقوق والمصادر', 'delete' => 'حذف الحساب', 'contact' => 'تواصل معنا'])
<nav class="flex flex-wrap -m-1 mb-3" aria-label="الصفحات القانونية">
    @foreach ($tabs as $k => $l)
        <a href="{{ route($k === 'delete' ? 'legal.delete' : $k) }}" class="m-1 min-h-[44px] px-3 rounded-full border-[1.5px] text-sm font-bold flex items-center {{ $page === $k ? 'bg-deep border-deep text-on-deep' : 'border-pill-line bg-surface' }}" @if ($page === $k) aria-current="page" @endif>{{ $l }}</a>
    @endforeach
</nav>
<article class="bg-surface rounded-card p-5 border border-line space-y-3 text-[15px] leading-8">
    {{ $slot }}
    <p class="text-xs text-muted pt-2 border-t border-line">آخر تحديث: <span dir="ltr">{{ $version }}</span> · «خُطى» — khota.app · تشغيل: AZ For Trade &amp; Marketing</p>
</article>
@isset($en)
    <details class="mt-3 bg-surface rounded-card p-4 border border-line" lang="en" dir="ltr">
        <summary class="cursor-pointer font-bold min-h-[44px] flex items-center">English</summary>
        <div class="text-[14px] leading-7 space-y-2 mt-2" style="text-align: left">{{ $en }}<p class="text-xs text-muted">Last updated: {{ $version }}</p></div>
    </details>
@endisset

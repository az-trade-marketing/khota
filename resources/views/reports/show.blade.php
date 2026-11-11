@extends('layouts.app')
@section('content')
<div class="space-y-3">
    @include('reports.body')
    @if ($canNote)
        <form method="POST" action="{{ route('app.reports.note', [$child, $r]) }}" class="bg-surface rounded-card p-3.5 space-y-2">@csrf
            <label for="tn" class="text-sm font-bold">كلمة المحفظ</label>
            <textarea id="tn" name="teacher_note" rows="2" maxlength="1000" class="w-full rounded-btn border border-pill-line px-3 py-2 text-sm">{{ $r->teacher_note }}</textarea>
            <x-btn type="submit" variant="outline">حفظ</x-btn>
        </form>
    @endif
    <div class="bg-surface rounded-card p-3.5 space-y-2">
        <div class="text-sm font-bold">إرسال عبر واتساب</div>
        @foreach ($wa as $w)
            <a href="{{ $w['url'] }}" target="_blank" rel="noopener" x-data x-on:click="fetch('{{ route('app.reports.share', [$child, $r]) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: new URLSearchParams({ to: @js($w['name']) }) })"
               class="flex items-center justify-center min-h-[48px] rounded-btn bg-green text-white font-bold">ابعت لـ{{ $w['name'] }}</a>
        @endforeach
        <a href="{{ $share }}" target="_blank" rel="noopener" class="block text-center text-sm text-accent font-bold min-h-[40px]">مشاركة مع حد تاني</a>
        <div class="text-xs text-muted">اللينك اللي في الرسالة صالح ١٤ يوم ومبيظهرش غير تقرير الطفل ده.</div>
    </div>
</div>
@endsection

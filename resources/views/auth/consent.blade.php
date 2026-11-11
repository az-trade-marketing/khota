@extends('layouts.guest')
@section('title', 'الموافقة على سياسة الخصوصية')
@section('content')
@php($c = $children->first())
<form method="POST" action="{{ route('consent.accept') }}" class="bg-surface rounded-card p-5 border border-line space-y-4">
    @csrf
    <input type="hidden" name="child_id" value="{{ $c->id }}">
    <h1 class="text-lg font-bold">قبل ما تشوف بيانات {{ $c->name }}</h1>
    @include('pages.privacy-body')
    <label class="flex items-start text-sm font-bold"><input type="checkbox" name="agree" value="1" class="w-5 h-5 ml-2 mt-0.5"> قريت وموافق على طريقة التعامل مع بيانات {{ $c->name }}</label>
    <x-field-error name="agree" />
    <button class="w-full min-h-[48px] rounded-btn bg-deep text-on-deep font-bold">موافق</button>
    @if ($children->count() > 1)<p class="text-xs text-muted">هتوافق لكل طفل لوحده ({{ \App\Support\Ar::digits($children->count()) }} أطفال).</p>@endif
</form>
@endsection

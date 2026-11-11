@extends('layouts.guest')
@section('title', 'بستان '.$child->name)
@section('content')
<div class="bg-surface rounded-card p-5 border border-line text-center space-y-3">
    <h1 class="text-xl font-bold">بستان {{ $child->name }}</h1>
    <p class="text-muted text-sm">البستان بيتجهز…</p>
    <form method="POST" action="{{ route('kid.exit') }}" class="space-y-2">@csrf
        @if (session('kid_via') === 'parent')<x-input type="password" name="password" label="كلمة سر ولي الأمر للرجوع" ltr /><x-field-error name="password" />@endif
        <button class="text-sm text-muted underline">خروج من وضع الطفل</button>
    </form>
</div>
@endsection

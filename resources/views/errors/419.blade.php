@extends('layouts.guest')
@section('title', 'دوس تاني')
@section('content')
{{-- UPDATE-02 ADD1: last line of defence — normally the handler redirects back to the form --}}
<div class="bg-surface rounded-card p-5 border border-line space-y-3 text-center">
    <p class="font-bold">الصفحة فضلت مفتوحة كتير، دوس تاني</p>
    <a href="{{ url()->previous() ?: route('login') }}" class="inline-flex items-center justify-center min-h-[48px] px-5 rounded-btn bg-deep text-on-deep font-bold">رجوع</a>
</div>
@endsection

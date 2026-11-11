@extends('layouts.guest')
@section('title', 'سياسة الخصوصية')
@section('content')
<div class="bg-surface rounded-card p-5 border border-line">
    <h1 class="text-xl font-bold mb-3">خصوصية بيانات الأطفال</h1>
    @include('pages.privacy-body')
</div>
@endsection

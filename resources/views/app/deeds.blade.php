@extends('layouts.app')
@section('content')
<div class="space-y-3">
    <div class="flex items-center justify-between"><h1 class="text-xl font-bold">طاعات {{ $child->name }}</h1><x-help screen="deeds" /></div>
    <x-medal-strip :child="$child" />
    <livewire:app.deeds-checklist :child-id="$child->id" mode="parent" />
    <p class="text-xs text-muted leading-5">الطفل بيعلّم من بستانه، وإنت بتأكد. اللي اتأكد بياخد نقطه كاملة، واللي لسه بياخد نصها لحد ما تأكد (الأسبوع بيقفل ليلة الجمعة). البيانات دي بتظهر للطفل وأولياء أمره ومحفظه والإدارة بس.</p>
</div>
@endsection

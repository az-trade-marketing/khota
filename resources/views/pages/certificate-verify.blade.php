@extends('layouts.guest')
@section('content')
{{-- UPDATE-07 W5 public QR check: only the initial of the name, the achievement and the date — never the full name / group / scores --}}
<div class="bg-surface rounded-card border border-line p-6 text-center space-y-3 max-w-md mx-auto">
    @if ($c && ! $c->revoked_at)
        <div class="text-5xl" aria-hidden="true">✓</div>
        <h1 class="text-xl font-bold text-green">شهادة صحيحة من «خُطى»</h1>
        <p class="text-lg"><b>{{ $initial }}</b> — {{ $c->achievement }}</p>
        <p class="text-muted">بتاريخ {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($c->issued_at), false, false) }} · <span dir="ltr">{{ $c->code }}</span></p>
    @elseif ($c)
        <h1 class="text-xl font-bold text-red">الشهادة دي اتلغت</h1>
    @else
        <h1 class="text-xl font-bold text-red">مفيش شهادة بالرقم ده</h1>
    @endif
</div>
@endsection

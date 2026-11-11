{{-- Admin table wrapper: horizontal scroll on small screens. --}}
<div class="bg-surface rounded-card border border-line overflow-x-auto">
    <table {{ $attributes->merge(['class' => 'w-full text-sm']) }}>{{ $slot }}</table>
</div>

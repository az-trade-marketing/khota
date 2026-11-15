{{-- UPDATE-08 W5 «الاقتراحات والشكاوى» (platform owner) --}}
<div class="space-y-4 max-w-5xl">
    <div class="flex flex-wrap items-center">
        <h1 class="text-[24px] font-bold flex-1">الاقتراحات والشكاوى</h1>
        @foreach (['open' => 'المفتوحة', 'solved' => 'اتحلت', 'all' => 'الكل'] as $k => $l)
            <button type="button" wire:click="$set('show', '{{ $k }}')" class="m-1 min-h-[44px] px-4 rounded-full border-[1.5px] font-bold {{ $show === $k ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}">{{ $l }}</button>
        @endforeach
    </div>
    <p class="text-sm text-muted">جديد {{ ar($counts['new'] ?? 0) }} · بيتشاف {{ ar($counts['seen'] ?? 0) }} · اتحل {{ ar($counts['solved'] ?? 0) }}</p>
    @forelse ($rows as $f)
        @php($meta = json_decode($f->meta ?? '{}', true) ?: [])
        <article class="bg-surface rounded-card border {{ $f->status === 'new' ? 'border-gold border-2' : 'border-line' }} p-4" wire:key="fb-{{ $f->id }}">
            <div class="flex flex-wrap items-center text-sm">
                <span class="font-bold text-[16px] ml-2">{{ $types[$f->type] ?? $f->type }}</span>
                <span class="text-muted flex-1">{{ $f->user_name ?: ($f->name ?: 'زائر') }}{{ $f->group_name ? ' · '.$f->group_name : '' }} · {{ \App\Support\Ar::date(\Illuminate\Support\Carbon::parse($f->created_at), false, false) }} {{ \App\Support\Ar::digits(\Illuminate\Support\Carbon::parse($f->created_at)->timezone('Africa/Cairo')->format('H:i')) }}</span>
                @foreach ($status as $k => $l)
                    <button type="button" wire:click="setStatus({{ $f->id }}, '{{ $k }}')" class="m-0.5 min-h-[40px] px-3 rounded-full text-[13px] font-bold border {{ $f->status === $k ? 'bg-deep border-deep text-on-deep' : 'border-pill-line' }}" aria-pressed="{{ $f->status === $k ? 'true' : 'false' }}">{{ $l }}</button>
                @endforeach
            </div>
            <div class="mt-2 leading-7 whitespace-pre-line">{{ $f->message }}</div>
            @if ($f->image_path)<a href="{{ route('feedback.image', $f->id) }}" target="_blank" rel="noopener" class="inline-block mt-2"><img src="{{ route('feedback.image', $f->id) }}" alt="الصورة المرفقة" loading="lazy" class="max-h-56 rounded-btn border border-line"></a>@endif
            <div class="mt-2 text-[12px] text-muted" dir="ltr" style="text-align: right">v{{ $meta['version'] ?? '?' }}{{ ! empty($meta['page']) ? ' · '.$meta['page'] : '' }}{{ ! empty($meta['viewport']) ? ' · '.$meta['viewport'] : '' }}{{ ! empty($meta['net']) ? ' · '.$meta['net'] : '' }}{{ ! empty($meta['offline']) ? ' · offline' : '' }}<br>{{ $meta['ua'] ?? '' }}</div>
            @php($contact = $f->user_mobile ?: ($f->user_email ?: $f->contact))
            @if ($contact)<div class="mt-1 text-sm">للتواصل: <span dir="ltr">{{ $contact }}</span>@if (preg_match('/^01\d{9}$/', (string) $f->contact ?: (string) $f->user_mobile)) · <a class="text-green font-bold underline" target="_blank" rel="noopener" href="https://wa.me/2{{ $f->user_mobile ?: $f->contact }}">واتساب</a>@endif</div>@endif
            @if ($f->reply)<div class="mt-2 bg-paper rounded-btn p-3 text-sm leading-7"><b>ردك:</b> <span class="whitespace-pre-line">{{ $f->reply }}</span></div>@endif
            @if ($replyTo === $f->id)
                <form wire:submit="sendReply" class="mt-2 space-y-2">
                    <textarea wire:model="reply" rows="3" class="w-full rounded-btn border border-pill-line p-3" aria-label="الرد"></textarea>
                    <x-field-error name="reply" />
                    <button class="min-h-[44px] px-4 rounded-btn bg-deep text-on-deep font-bold">ابعت الرد</button>
                    <button type="button" wire:click="$set('replyTo', null)" class="min-h-[44px] px-4 rounded-btn border border-pill-line">إلغاء</button>
                </form>
            @elseif ($f->user_id || filter_var((string) $f->contact, FILTER_VALIDATE_EMAIL))
                <button type="button" wire:click="$set('replyTo', {{ $f->id }})" class="mt-2 min-h-[44px] px-4 rounded-btn border border-accent text-accent font-bold">{{ $f->reply ? 'رد تاني' : 'رد' }}</button>
            @endif
        </article>
    @empty
        <div class="bg-surface rounded-card p-6 text-center text-muted">مفيش رسايل هنا.</div>
    @endforelse
    {{ $rows->links() }}
</div>

@props(['c'])
<span class="block w-[15px] h-[15px] rounded-[3px] {{ ['strong' => 'bg-green', 'review' => 'bg-gold', 'weak' => 'bg-red', 'none' => 'bg-sand'][$c] ?? 'bg-sand' }}"></span>

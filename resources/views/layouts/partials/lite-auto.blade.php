{{-- UPDATE-06 W4: «وضع خفيف» turns itself ON for a weak / saving device (≤ 2 GB RAM, Save-Data, reduce-motion) unless the
     user chose (account pref → data-lite-pref "1"/"0"; guests & kid view → localStorage khota-lite). Runs before first paint. --}}
<script>(function () { try {
    var d = document.documentElement, ch = d.getAttribute('data-lite-pref') || '', ls = localStorage.getItem('khota-lite');
    if (!ch && (ls === '1' || ls === '0')) ch = ls;
    if (ch) { d.dataset.lite = ch; return; }
    var c = navigator.connection || {};
    if ((navigator.deviceMemory && navigator.deviceMemory <= 2) || c.saveData || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) { d.dataset.lite = '1'; d.dataset.liteAuto = '1'; }
} catch (e) {} })();</script>

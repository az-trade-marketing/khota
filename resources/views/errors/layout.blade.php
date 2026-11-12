{{-- UPDATE-04-ADD2: branded Arabic error page — never the raw Laravel screen. Standalone (no DB / auth needed: works for 500/503 too). --}}
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>@yield('title') — خُطا</title>
    @php
        try { $css = \Illuminate\Support\Facades\Vite::asset('resources/css/app.css'); } catch (\Throwable $e) { $css = null; }
    @endphp
    @if ($css)<link rel="stylesheet" href="{{ $css }}">@endif
    <style>body{font-family:'Cairo',system-ui,sans-serif;margin:0;background:#F7F3EA;color:#16241E}.k-card{max-width:420px;width:calc(100% - 28px);box-sizing:border-box;margin:12vh auto 0;padding:28px 22px;background:#fff;border:1px solid #E7E0D0;border-radius:22px;text-align:center}.k-mark{font-size:30px;font-weight:700;color:#1E6B47}.k-code{color:#8A8F86;font-size:13px;margin-top:4px}.k-msg{font-size:18px;font-weight:700;margin:18px 0 8px;line-height:1.7}.k-sub{color:#55645D;font-size:15px;line-height:1.7}.k-row{display:flex;justify-content:center;margin-top:22px}.k-row .k-btn{margin:0 5px}.k-btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 20px;border-radius:14px;font-weight:700;text-decoration:none;font-size:16px}.k-p{background:#12392C;color:#fff}.k-s{border:1.5px solid #1E6B47;color:#1E6B47;background:transparent}@media (prefers-color-scheme:dark){body{background:#0F1A15;color:#EDEBE3}.k-card{background:#16241E;border-color:#2A3B33}.k-sub{color:#B9C2BB}}</style>
</head>
<body>
<main class="k-card" role="main">
    <div class="k-mark">خُطا</div>
    <div class="k-code" dir="ltr">@yield('code')</div>
    <p class="k-msg">@yield('message')</p>
    <p class="k-sub">@yield('sub')</p>
    <div class="k-row">
        <a class="k-btn k-s" href="javascript:history.back()">رجوع</a>
        <a class="k-btn k-p" href="{{ url('/') }}">الرئيسية</a>
    </div>
</main>
</body>
</html>

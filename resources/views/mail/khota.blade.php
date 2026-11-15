<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $subjectLine }}</title></head>
<body style="margin:0;background:#F4F2EC;font-family:Tahoma,Arial,sans-serif;color:#13261F;direction:rtl;text-align:right">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" style="max-width:520px;background:#FFFCF3;border:1px solid #E5DAB8;border-radius:18px" cellpadding="0" cellspacing="0">
<tr><td style="padding:22px 24px 6px;font-size:24px;font-weight:bold;color:#123B2E">خُطى</td></tr>
<tr><td style="padding:6px 24px;font-size:16px;line-height:1.9">{!! nl2br(e($body)) !!}</td></tr>
@if ($code)<tr><td style="padding:12px 24px"><div style="font-size:34px;letter-spacing:8px;font-weight:bold;text-align:center;background:#E6F1EA;border-radius:14px;padding:14px;direction:ltr">{{ $code }}</div>
<div style="font-size:13px;color:#55645D;text-align:center;margin-top:6px">الرمز صالح ٥ دقايق — متدّيهوش لأي حد.</div></td></tr>@endif
@if ($button && $url)<tr><td style="padding:12px 24px"><a href="{{ $url }}" style="display:block;text-align:center;background:#123B2E;color:#F7F5EF;text-decoration:none;font-weight:bold;border-radius:14px;padding:13px">{{ $button }}</a></td></tr>@endif
<tr><td style="padding:16px 24px 20px;font-size:12px;color:#8A948F;line-height:1.7">{{ config('khota.dedication') }}<br>نظام من تصميم وتنفيذ AZ · az-eg.net</td></tr>
</table></td></tr></table></body></html>

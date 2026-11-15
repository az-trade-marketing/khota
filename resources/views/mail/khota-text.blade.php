{{ $subjectLine }}

{{ $body }}
@if ($code)

الرمز: {{ $code }} (صالح ٥ دقايق — متدّيهوش لأي حد)
@endif
@if ($button && $url)

{{ $button }}: {{ $url }}
@endif

{{ config('khota.dedication') }}

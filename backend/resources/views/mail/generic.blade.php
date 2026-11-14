<x-mail::message>
<div @if($rtl) dir="rtl" style="text-align: right" @endif>

# {{ $heading }}

{{ $line }}

@if($footer)
{{ $footer }}
@endif

{{ __('mail.signature') }}

</div>
</x-mail::message>

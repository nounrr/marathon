<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0B2545; font-size: 12px; }
        h1 { font-size: 20px; margin: 0; }
        .band { background: #000; color: #fff; padding: 18px 22px; border-bottom: 5px solid #FDCA00; }
        .muted { color: #4B5B73; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th { text-align: left; background: #F6EFE2; padding: 8px; }
        td { padding: 8px; border-bottom: 1px solid #E3D9C6; }
        .right { text-align: right; }
        .total td { font-weight: bold; font-size: 14px; border-bottom: none; }
    </style>
</head>
<body>
    <div class="band">
        <img src="{{ public_path('images/logo.png') }}" alt="" style="height: 54px; float: right;">
        <h1>{{ __('app.name', [], $locale) }}</h1>
        <div>{{ __('receipt.title', [], $locale) }}</div>
    </div>
    <p class="muted">
        {{ __('receipt.number', [], $locale) }} : {{ $order->ulid }}<br>
        {{ __('receipt.date', [], $locale) }} : {{ $order->paid_at?->timezone(config('deuxmers.timezone'))->format('d/m/Y H:i') }}<br>
        {{ __('receipt.account', [], $locale) }} : {{ $order->user->name }} — {{ $order->user->email }}<br>
        {{ __('receipt.method', [], $locale) }} : {{ strtoupper($order->payments->where('status', \App\Enums\PaymentStatus::Paid)->first()?->gateway ?? '-') }}
    </p>
    <table>
        <tr>
            <th>{{ __('receipt.race', [], $locale) }}</th>
            <th>{{ __('receipt.participant', [], $locale) }}</th>
            <th class="right">{{ __('receipt.amount', [], $locale) }}</th>
        </tr>
        @foreach ($order->registrations as $registration)
            <tr>
                <td>{{ $registration->race->getTranslation('name', $locale) }}</td>
                <td>{{ $registration->participant->fullName() }}</td>
                <td class="right">{{ number_format($registration->price_cents / 100, 2, ',', ' ') }} MAD</td>
            </tr>
        @endforeach
        @if ($order->discount_cents > 0)
            <tr>
                <td colspan="2">{{ __('receipt.discount', [], $locale) }}</td>
                <td class="right">- {{ number_format($order->discount_cents / 100, 2, ',', ' ') }} MAD</td>
            </tr>
        @endif
        <tr class="total">
            <td colspan="2">{{ __('receipt.total', [], $locale) }}</td>
            <td class="right">{{ number_format($order->total_cents / 100, 2, ',', ' ') }} MAD</td>
        </tr>
    </table>
</body>
</html>

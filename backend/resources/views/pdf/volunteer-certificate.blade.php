<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0B2545; text-align: center; padding: 40px; }
        .frame { border: 6px solid #009AE7; padding: 50px 40px; }
        h1 { font-size: 28px; margin-bottom: 4px; }
        .name { font-size: 26px; font-weight: bold; color: #E4572E; margin: 26px 0 10px; }
        .muted { color: #4B5B73; }
        .hours { font-size: 20px; font-weight: bold; margin-top: 24px; }
    </style>
</head>
<body>
    <div class="frame">
        <img src="{{ public_path('images/logo.png') }}" alt="" style="height: 90px; margin-bottom: 18px;">
        <div class="muted">{{ $profile->edition->getTranslation('name', 'fr') }}</div>
        <h1>Attestation de bénévolat</h1>
        <p>La Fondation Marathon Internationale de Tanger atteste que</p>
        <div class="name">{{ $profile->user->name }}</div>
        <p>a participé comme bénévole à l'organisation de l'événement.</p>
        @foreach ($groups as $group)
            <p><strong>{{ $group->name }}</strong>@if($group->zone) — {{ $group->zone }}@endif</p>
        @endforeach
        <div class="hours">{{ rtrim(rtrim(number_format($hours, 2, ',', ' '), '0'), ',') }} heure(s) de bénévolat</div>
        <p class="muted">Délivrée le {{ now()->timezone(config('deuxmers.timezone'))->format('d/m/Y') }}</p>
    </div>
</body>
</html>

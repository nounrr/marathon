<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paiement de test</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #F6EFE2; color: #0B2545; margin: 0; padding: 24px; }
        .card { background: #fff; border-radius: 22px; padding: 24px; max-width: 420px; margin: 40px auto; text-align: center; }
        .amount { font-size: 34px; font-weight: 700; margin: 12px 0 24px; }
        a { display: block; padding: 16px; border-radius: 999px; text-decoration: none; font-weight: 700; margin-top: 12px; }
        .pay { background: #E4572E; color: #fff; }
        .cancel { border: 2px solid #0B2545; color: #0B2545; }
        .note { color: #4B5B73; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <p class="note">Paiement de test — aucune carte n'est débitée</p>
        <div class="amount">{{ number_format($payment->amount_cents / 100, 2, ',', ' ') }} MAD</div>
        <a class="pay" href="{{ $payUrl }}">Payer</a>
        <a class="cancel" href="{{ $failUrl }}">Refuser le paiement</a>
    </div>
</body>
</html>

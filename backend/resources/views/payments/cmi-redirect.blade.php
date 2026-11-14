<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Redirection vers le paiement sécurisé</title>
</head>
<body onload="document.forms[0].submit()">
    <form method="post" action="{{ $action }}">
        @foreach ($fields as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <noscript><button type="submit">Continuer vers le paiement</button></noscript>
    </form>
</body>
</html>

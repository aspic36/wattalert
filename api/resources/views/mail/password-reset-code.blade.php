<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Réinitialisation du mot de passe WattAlert</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1B2433;">
<div style="max-width: 560px; margin: 0 auto; padding: 24px;">
    <h1 style="color: #0B2447;">WattAlert</h1>
    <p>Bonjour {{ $userName }},</p>
    <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
    <p>Voici votre code à 6 chiffres :</p>
    <p style="font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #1E5BFF;">{{ $code }}</p>
    <p>Ce code expire dans 15 minutes. Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.</p>
</div>
</body>
</html>

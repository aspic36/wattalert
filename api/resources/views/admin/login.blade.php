<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — WattAlert Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas font-sans text-ink">
<div class="flex w-full max-w-4xl overflow-hidden rounded-3xl bg-white shadow-sm">
    <div class="hidden w-1/2 flex-col justify-between bg-night p-10 text-white md:flex">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-spark text-xl text-night">⚡</span>
            <div>
                <div class="text-xl font-bold">WattAlert</div>
                <div class="text-xs text-white/60">Espace administrateur</div>
            </div>
        </div>
        <div>
            <h2 class="text-3xl font-bold leading-tight">Votre consommation électrique sous contrôle.</h2>
            <p class="mt-4 text-sm text-white/60">Supervision des compteurs, alertes et simulation pour la démonstration.</p>
        </div>
        <p class="text-xs text-white/40">Accès réservé aux administrateurs du projet.</p>
    </div>

    <div class="w-full p-10 md:w-1/2">
        <h1 class="text-2xl font-bold">Connexion</h1>
        <p class="mt-1 text-sm text-muted">Accédez au tableau de bord de supervision.</p>

        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 space-y-5">
            @csrf
            <div>
                <label for="email" class="mb-2 block text-sm font-medium">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', 'admin@wattalert.bj') }}" required
                       class="w-full rounded-xl border border-black/10 bg-canvas px-4 py-3 text-sm outline-none focus:border-electric">
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-medium">Mot de passe</label>
                <input id="password" name="password" type="password" required
                       class="w-full rounded-xl border border-black/10 bg-canvas px-4 py-3 text-sm outline-none focus:border-electric">
            </div>
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="remember" class="rounded"> Rester connecté
            </label>
            <button type="submit" class="w-full rounded-xl bg-electric px-4 py-3 text-sm font-semibold text-white hover:bg-deep">
                Se connecter
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-muted">Compte démo : admin@wattalert.bj · WattAlert!2026</p>
    </div>
</div>
</body>
</html>

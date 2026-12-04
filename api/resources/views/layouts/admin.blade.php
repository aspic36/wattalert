<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tableau de bord') — WattAlert Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink">
<div class="flex min-h-screen">
    <aside class="flex w-64 shrink-0 flex-col bg-night text-white">
        <div class="flex items-center gap-3 px-6 py-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-spark text-xl text-night">⚡</span>
            <div>
                <div class="text-lg font-bold">WattAlert</div>
                <div class="text-xs text-white/60">Espace administrateur</div>
            </div>
        </div>

        <nav class="flex-1 space-y-1 px-3">
            @php
                $links = [
                    ['route' => 'admin.dashboard', 'label' => 'Tableau de bord', 'icon' => '▦'],
                    ['route' => 'admin.users', 'label' => 'Utilisateurs', 'icon' => '◉'],
                    ['route' => 'admin.meters', 'label' => 'Compteurs', 'icon' => '▤'],
                    ['route' => 'admin.notifications', 'label' => 'Notifications', 'icon' => '△'],
                    ['route' => 'admin.settings', 'label' => 'Paramètres', 'icon' => '⚙'],
                ];
            @endphp

            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}"
                   class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium transition {{ request()->routeIs($link['route']) ? 'bg-electric text-white' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-base">{{ $link['icon'] }}</span>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="px-6 py-5 text-xs text-white/50">
            <span class="rounded-full bg-spark px-2 py-1 font-semibold text-night">SIMULATION</span>
            <p class="mt-3">v1.0 · mode démo</p>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between border-b border-black/5 bg-white px-8 py-4">
            <h1 class="text-xl font-semibold">@yield('heading', 'Tableau de bord')</h1>
            <div class="flex items-center gap-4">
                <span class="text-sm text-muted">{{ Auth::user()->name }}</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-deep text-sm font-semibold text-white">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-black/10 px-3 py-2 text-sm font-medium hover:bg-canvas">Déconnexion</button>
                </form>
            </div>
        </header>

        <main class="flex-1 space-y-6 p-8">
            @if (session('success'))
                <div class="rounded-xl border border-good/30 bg-good/10 px-4 py-3 text-sm font-medium text-good">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('temporary_password'))
                <div class="rounded-xl border border-warn/30 bg-warn/10 px-4 py-3 text-sm">
                    <p class="font-semibold">Mot de passe temporaire (à communiquer une seule fois) :</p>
                    <p class="mt-1 font-mono text-base">{{ session('temporary_password') }}</p>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>

@extends('layouts.admin')

@section('title', 'Tableau de bord')
@section('heading', 'Tableau de bord')

@section('content')
    @php
        $maxAlerts = max(1, $stats['alerts_per_day']->max());
        $totalMeters = max(1, $stats['meters']);
        $labels = [
            'comfortable' => ['Confortable', 'bg-good'],
            'info' => ['Information', 'bg-info'],
            'warning' => ['Avertissement', 'bg-warn'],
            'urgent' => ['Urgent', 'bg-urgent'],
            'critical' => ['Critique', 'bg-danger'],
        ];
    @endphp

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Utilisateurs', $stats['users'], 'text-electric'],
            ['Compteurs', $stats['meters'], 'text-deep'],
            ['Alertes (24 h)', $stats['alerts_24h'], 'text-warn'],
            ['Critiques', $stats['critical_meters'], 'text-danger'],
        ] as [$label, $value, $color])
            <div class="rounded-2xl bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold tracking-wide text-muted">{{ strtoupper($label) }}</p>
                <p class="mt-3 text-4xl font-bold {{ $color }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold">Alertes envoyées par jour (7 derniers jours)</h2>
            <div class="mt-8 flex h-48 items-end gap-3">
                @foreach ($stats['alerts_per_day'] as $day => $count)
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <div class="flex w-full flex-1 items-end">
                            <div class="w-full rounded-t-lg bg-electric transition-all" style="height: {{ max(4, (int) round($count / $maxAlerts * 100)) }}%"
                                 title="{{ $count }} alerte(s)"></div>
                        </div>
                        <span class="text-xs text-muted">{{ \Illuminate\Support\Carbon::parse($day)->translatedFormat('D') }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold">Répartition des compteurs</h2>
            <div class="mt-6 space-y-4">
                @foreach ($labels as $key => [$label, $color])
                    @php $count = $stats['meter_distribution'][$key]; @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-sm">
                            <span class="text-muted">{{ $label }}</span>
                            <span class="font-semibold">{{ $totalMeters ? round($count / $totalMeters * 100) : 0 }} %</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-canvas">
                            <div class="h-full rounded-full {{ $color }}" style="width: {{ $count / $totalMeters * 100 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-6 text-xs text-muted">Dernière synchro : il y a quelques minutes</p>
        </section>
    </div>

    <section class="rounded-2xl bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold">Compteurs en alerte</h2>
            <a href="{{ route('admin.meters') }}" class="text-sm font-medium text-electric hover:underline">Voir tous les compteurs</a>
        </div>
        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-muted">
                <tr><th class="pb-3">Compteur</th><th class="pb-3">Propriétaire</th><th class="pb-3">État</th><th class="pb-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                @forelse ($criticalMeters as $meter)
                    <tr>
                        <td class="py-3 font-medium">{{ $meter->label }}</td>
                        <td class="py-3 text-muted">{{ $meter->user->name }}</td>
                        <td class="py-3">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold
                                {{ $meter->alert_state === \App\Enums\AlertLevel::Critical ? 'bg-danger/10 text-danger' : 'bg-urgent/10 text-urgent' }}">
                                {{ $meter->alert_state->label() }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <a href="{{ route('admin.meters.show', $meter) }}" class="text-electric hover:underline">Voir la fiche</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-muted">Aucun compteur en alerte.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold">Dernières notifications</h2>
        <div class="mt-5 space-y-3">
            @forelse ($recentAlerts as $alert)
                <div class="flex items-center justify-between rounded-xl bg-canvas px-4 py-3">
                    <div>
                        <p class="text-sm font-medium">{{ $alert->user->name }} · {{ $alert->meter->label }}</p>
                        <p class="text-xs text-muted">{{ $alert->body }}</p>
                    </div>
                    <span class="text-xs text-muted">{{ $alert->created_at->translatedFormat('d/m H:i') }}</span>
                </div>
            @empty
                <p class="py-4 text-sm text-muted">Aucune notification pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection

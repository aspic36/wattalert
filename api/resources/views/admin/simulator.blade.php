@extends('layouts.admin')

@section('title', 'Simulateur de compteur')
@section('heading', 'Simulateur de compteur')

@section('content')
    @php
        $credit = (float) ($meter->latestReading()?->credit_kwh ?? $meter->reference_credit_kwh);
        $percent = $meter->reference_credit_kwh > 0 ? round($credit / $meter->reference_credit_kwh * 100) : 0;
    @endphp

    <div class="flex items-center justify-between rounded-2xl bg-night px-6 py-5 text-white">
        <div>
            <p class="text-xs uppercase tracking-wide text-white/50">Compteur simulé</p>
            <p class="mt-1 text-lg font-semibold">{{ $meter->meter_number }} · {{ $meter->label }}</p>
            <p class="text-sm text-white/60">Propriétaire : {{ $meter->user->name }}</p>
        </div>
        <div class="text-right">
            <p class="text-3xl font-bold text-spark">{{ $credit }} kWh</p>
            <p class="text-sm text-white/60">{{ $percent }} % du crédit de référence ({{ $meter->reference_credit_kwh }} kWh)</p>
            <span class="mt-2 inline-block rounded-full bg-spark px-3 py-1 text-xs font-semibold text-night">SIMULATION ACTIVE</span>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold">Profil de consommation</h2>
            <form method="POST" action="{{ route('admin.simulator.action', $meter) }}" class="mt-5 space-y-5">
                @csrf
                <input type="hidden" name="action" value="profile">
                <div>
                    <label class="mb-2 block text-sm font-medium">Profil</label>
                    <select name="profile" class="w-full rounded-xl border border-black/10 bg-canvas px-4 py-3 text-sm">
                        @foreach (\App\Enums\SimulationLevel::cases() as $level)
                            <option value="{{ $level->value }}" @selected($profile?->profile === $level)>{{ $level->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="evening_peak" value="1" @checked($profile?->evening_peak ?? true)> Pic du soir
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked($profile?->is_active ?? true)> Simulation active
                </label>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Variation (+/- %)</label>
                        <input type="number" name="noise_pct" min="0" max="50" value="{{ $profile?->noise_pct ?? 10 }}"
                               class="w-full rounded-xl border border-black/10 bg-canvas px-4 py-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Vitesse (1 jour = N min)</label>
                        <input type="number" name="speed_factor" min="1" max="1440" value="{{ $profile?->speed_factor ?? 1 }}"
                               class="w-full rounded-xl border border-black/10 bg-canvas px-4 py-3 text-sm">
                    </div>
                </div>
                <button type="submit" class="rounded-xl bg-electric px-5 py-3 text-sm font-semibold text-white hover:bg-deep">Enregistrer le profil</button>
            </form>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold">Actions de démonstration</h2>
            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach ([['recharge', 'Simuler une recharge (+70 kWh)', 'bg-electric'], ['advance-day', 'Avancer le temps d’un jour', 'bg-deep']] as [$action, $label, $color])
                    <form method="POST" action="{{ route('admin.simulator.action', $meter) }}">
                        @csrf
                        <input type="hidden" name="action" value="{{ $action }}">
                        <button type="submit" class="w-full rounded-xl {{ $color }} px-4 py-3 text-left text-sm font-semibold text-white hover:opacity-90">{{ $label }}</button>
                    </form>
                @endforeach
                @foreach ([25, 10] as $forced)
                    <form method="POST" action="{{ route('admin.simulator.action', $meter) }}">
                        @csrf
                        <input type="hidden" name="action" value="force">
                        <input type="hidden" name="percent" value="{{ $forced }}">
                        <button type="submit" class="w-full rounded-xl bg-warn px-4 py-3 text-left text-sm font-semibold text-night hover:opacity-90">Forcer le crédit à {{ $forced }} %</button>
                    </form>
                @endforeach
            </div>
            <form method="POST" action="{{ route('admin.simulator.action', $meter) }}" class="mt-4" onsubmit="return confirm('Réinitialiser le compteur ?')">
                @csrf
                <input type="hidden" name="action" value="reset">
                <button type="submit" class="w-full rounded-xl border border-danger/30 px-4 py-3 text-sm font-semibold text-danger hover:bg-danger/10">Réinitialiser le compteur</button>
            </form>
            <p class="mt-5 text-xs text-muted">Les données sont générées par le serveur, jamais par le téléphone. Chaque action déclenche une synchronisation.</p>
        </section>
    </div>

    <section class="rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold">Derniers relevés</h2>
        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-muted">
                <tr><th class="pb-3">Date</th><th class="pb-3">Crédit (kWh)</th><th class="pb-3">Consommation (kWh)</th></tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                @forelse ($readings->reverse() as $reading)
                    <tr>
                        <td class="py-2 text-muted">{{ $reading->reading_at->translatedFormat('d/m/Y H:i') }}</td>
                        <td class="py-2 font-medium">{{ $reading->credit_kwh }}</td>
                        <td class="py-2">{{ $reading->consumption_kwh }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-muted">Aucun relevé.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

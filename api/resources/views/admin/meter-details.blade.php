@extends('layouts.admin')

@section('title', 'Fiche compteur')
@section('heading', 'Fiche compteur')

@section('content')
    @php
        $credit = (float) ($meter->latestReading()?->credit_kwh ?? $meter->reference_credit_kwh);
        $label = $forecast->level->label();
        $color = $forecast->level->color();
    @endphp

    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-muted">{{ $meter->meter_number }} · {{ $meter->usage_type }}</p>
            <h2 class="mt-1 text-2xl font-bold">{{ $meter->label }}</h2>
            <p class="text-sm text-muted">Propriétaire : {{ $meter->user->name }}</p>

            <div class="mt-8 flex items-end gap-8">
                <div>
                    <p class="text-5xl font-bold" style="color: {{ $color }}">{{ $credit }} <span class="text-2xl">kWh</span></p>
                    <p class="mt-1 text-sm text-muted">{{ $forecast->percent }} % du crédit de référence ({{ $meter->reference_credit_kwh }} kWh)</p>
                </div>
                <div>
                    <p class="text-3xl font-bold text-night">{{ $forecast->daysLeft === null ? '—' : (int) floor($forecast->daysLeft).' j' }}</p>
                    <p class="text-xs text-muted">autonomie estimée</p>
                </div>
            </div>

            <div class="mt-6 h-3 overflow-hidden rounded-full bg-canvas">
                <div class="h-full rounded-full" style="width: {{ $forecast->percent }}%; background: {{ $color }}"></div>
            </div>
            <div class="mt-3 flex items-center justify-between text-sm">
                <span class="font-semibold" style="color: {{ $color }}">{{ $label }}</span>
                <span class="text-muted">
                    Épuisement estimé : {{ $forecast->depletionDate?->translatedFormat('d/m/Y') ?? 'indéterminé' }}
                    · {{ $forecast->reliability->label() }}
                </span>
            </div>

            <div class="mt-6 flex gap-3">
                <a href="{{ route('admin.simulator', $meter) }}" class="rounded-xl bg-electric px-5 py-3 text-sm font-semibold text-white hover:bg-deep">Piloter le simulateur</a>
                <a href="{{ route('admin.meters') }}" class="rounded-xl border border-black/10 px-5 py-3 text-sm font-medium hover:bg-canvas">Retour à la liste</a>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-base font-semibold">Consommation (30 jours)</h3>
            @php $max = max(1, $readings->max('consumption_kwh')); @endphp
            <div class="mt-6 flex h-40 items-end gap-0.5">
                @foreach ($readings as $reading)
                    <div class="h-full flex-1" title="{{ $reading->reading_at->translatedFormat('d/m') }} : {{ $reading->consumption_kwh }} kWh">
                        <div class="h-full w-full rounded-t bg-electric/80" style="height: {{ max(3, (float) $reading->consumption_kwh / $max * 100) }}%"></div>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-muted">Moyenne : {{ $forecast->avgDailyKwh }} kWh/jour · pic : {{ $readings->max('consumption_kwh') }} kWh</p>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-base font-semibold">Recharges</h3>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-muted"><tr><th class="pb-2">Date</th><th class="pb-2">Quantité</th><th class="pb-2">Crédit après</th><th class="pb-2">Source</th></tr></thead>
                    <tbody class="divide-y divide-black/5">
                    @forelse ($recharges as $recharge)
                        <tr>
                            <td class="py-2 text-muted">{{ $recharge->recharged_at->translatedFormat('d/m/Y H:i') }}</td>
                            <td class="py-2 font-medium">+{{ $recharge->amount_kwh }} kWh</td>
                            <td class="py-2">{{ $recharge->credit_after_kwh }} kWh</td>
                            <td class="py-2 text-muted">{{ $recharge->source->label() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-muted">Aucune recharge.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h3 class="text-base font-semibold">Alertes du compteur</h3>
            <div class="mt-4 space-y-2">
                @forelse ($alerts as $alert)
                    <div class="flex items-center justify-between rounded-xl bg-canvas px-4 py-3">
                        <div>
                            <p class="text-sm font-medium">{{ $alert->threshold->label() }}</p>
                            <p class="text-xs text-muted">{{ $alert->body }}</p>
                        </div>
                        <span class="text-xs text-muted">{{ $alert->created_at->translatedFormat('d/m H:i') }}</span>
                    </div>
                @empty
                    <p class="py-4 text-sm text-muted">Aucune alerte.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection

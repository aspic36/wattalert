@extends('layouts.admin')

@section('title', 'Compteurs')
@section('heading', 'Compteurs')

@section('content')
    @php
        $colors = [
            'comfortable' => 'bg-good/10 text-good',
            'info' => 'bg-info/10 text-info',
            'warning' => 'bg-warn/15 text-warn',
            'urgent' => 'bg-urgent/10 text-urgent',
            'critical' => 'bg-danger/10 text-danger',
        ];
    @endphp

    <section class="rounded-2xl bg-white p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="pb-3">N° compteur</th><th class="pb-3">Propriétaire</th><th class="pb-3">Crédit restant</th>
                    <th class="pb-3">Autonomie</th><th class="pb-3">État</th><th class="pb-3 text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                @forelse ($meters as $meter)
                    @php $forecast = $meter->currentForecast; @endphp
                    <tr>
                        <td class="py-3 font-medium">{{ $meter->meter_number }}</td>
                        <td class="py-3 text-muted">{{ $meter->user->name }}</td>
                        <td class="py-3">
                            <div class="flex items-center gap-3">
                                <div class="h-2 w-20 overflow-hidden rounded-full bg-canvas">
                                    <div class="h-full rounded-full {{ $colors[$forecast->level->value] }}" style="width: {{ $forecast->percent }}%"></div>
                                </div>
                                <span class="font-semibold">{{ $forecast->percent }} %</span>
                            </div>
                        </td>
                        <td class="py-3">{{ $forecast->daysLeft === null ? '—' : (int) floor($forecast->daysLeft).' j' }}</td>
                        <td class="py-3">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $colors[$forecast->level->value] }}">
                                {{ $forecast->level->label() }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <div class="flex justify-end gap-3">
                                <a href="{{ route('admin.meters.show', $meter) }}" class="text-sm font-medium text-electric hover:underline">Détail</a>
                                <a href="{{ route('admin.simulator', $meter) }}" class="text-sm font-medium text-deep hover:underline">Piloter</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-muted">Aucun compteur.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

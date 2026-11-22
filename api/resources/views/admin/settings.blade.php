@extends('layouts.admin')

@section('title', 'Paramètres du système')
@section('heading', 'Paramètres du système')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-6 xl:grid-cols-2">
        @csrf
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold">Seuils d'alerte par défaut</h2>
            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-danger/10 px-3 py-2 text-xs text-danger">{{ $errors->first() }}</div>
            @endif
            <div class="mt-5 space-y-4">
                @foreach ([['info_pct', 'Information'], ['warning_pct', 'Avertissement'], ['urgent_pct', 'Urgent'], ['critical_pct', 'Presque épuisé']] as [$key, $label])
                    <div class="flex items-center justify-between">
                        <label class="text-sm" for="{{ $key }}">{{ $label }}</label>
                        <div class="flex items-center gap-2">
                            <input id="{{ $key }}" name="{{ $key }}" type="number" value="{{ $settings->get($key) }}"
                                   class="w-24 rounded-xl border border-black/10 bg-canvas px-3 py-2 text-sm text-right">
                            <span class="text-sm text-muted">%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="space-y-6">
            <section class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold">Calcul et synchronisation</h2>
                <div class="mt-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <label class="text-sm" for="forecast_window_days">Fenêtre de moyenne</label>
                        <select id="forecast_window_days" name="forecast_window_days" class="rounded-xl border border-black/10 bg-canvas px-3 py-2 text-sm">
                            @foreach ([7, 14, 30] as $days)
                                <option value="{{ $days }}" @selected((int) $settings->get('forecast_window_days') === $days)>{{ $days }} jours</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="text-sm" for="sync_frequency_minutes">Fréquence de synchro</label>
                        <div class="flex items-center gap-2">
                            <input id="sync_frequency_minutes" name="sync_frequency_minutes" type="number" min="1" value="{{ $settings->get('sync_frequency_minutes') }}"
                                   class="w-24 rounded-xl border border-black/10 bg-canvas px-3 py-2 text-sm text-right">
                            <span class="text-sm text-muted">min</span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="text-sm" for="daily_reminder_time">Rappel quotidien (urgent)</label>
                        <input id="daily_reminder_time" name="daily_reminder_time" type="time" value="{{ $settings->get('daily_reminder_time') }}"
                               class="rounded-xl border border-black/10 bg-canvas px-3 py-2 text-sm">
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="text-sm" for="simulation_profile">Profil de simulation</label>
                        <select id="simulation_profile" name="simulation_profile" class="rounded-xl border border-black/10 bg-canvas px-3 py-2 text-sm">
                            @foreach (\App\Enums\SimulationLevel::cases() as $level)
                                <option value="{{ $level->value }}" @selected($settings->get('simulation_profile') === $level->value)>{{ $level->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold">Notifications push (Firebase Cloud Messaging)</h2>
                <div class="mt-5 space-y-4">
                    <div>
                        <label class="mb-1 block text-sm" for="firebase_project_id">Identifiant du projet Firebase</label>
                        <input id="firebase_project_id" name="firebase_project_id" value="{{ $settings->get('firebase_project_id') }}"
                               class="w-full rounded-xl border border-black/10 bg-canvas px-3 py-2 text-sm">
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="notifications_enabled" value="0">
                        <input type="checkbox" name="notifications_enabled" value="1" @checked($settings->get('notifications_enabled'))> Activer les notifications
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="show_simulation_badge" value="0">
                        <input type="checkbox" name="show_simulation_badge" value="1" @checked($settings->get('show_simulation_badge'))> Afficher le badge SIMULATION dans l'application
                    </label>
                </div>
            </section>
        </div>

        <div class="xl:col-span-2">
            <button type="submit" class="rounded-xl bg-electric px-6 py-3 text-sm font-semibold text-white hover:bg-deep">Enregistrer les paramètres</button>
        </div>
    </form>
@endsection

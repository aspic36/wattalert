@extends('layouts.admin')

@section('title', 'Journal des notifications')
@section('heading', 'Journal des notifications')

@section('content')
    <section class="rounded-2xl bg-white p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="pb-3">Date / heure</th><th class="pb-3">Utilisateur</th><th class="pb-3">Compteur</th>
                    <th class="pb-3">Seuil</th><th class="pb-3">Envoi FCM</th><th class="pb-3">Lecture</th><th class="pb-3 text-right">Action</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                @forelse ($notifications as $notification)
                    <tr>
                        <td class="py-3 text-muted">{{ $notification->created_at->translatedFormat('d/m H:i') }}</td>
                        <td class="py-3 font-medium">{{ $notification->user->name }}</td>
                        <td class="py-3 text-muted">{{ $notification->meter->label }}</td>
                        <td class="py-3">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $notification->threshold === \App\Enums\AlertLevel::Critical ? 'bg-danger/10 text-danger' : 'bg-warn/15 text-warn' }}">
                                {{ $notification->threshold->label() }}
                            </span>
                        </td>
                        <td class="py-3">
                            <span class="text-xs font-medium {{ $notification->fcm_status === \App\Enums\FcmStatus::Sent ? 'text-good' : 'text-danger' }}">
                                {{ $notification->fcm_status->label() }}
                            </span>
                        </td>
                        <td class="py-3 text-muted">{{ $notification->read_at ? 'Lue' : 'Non lue' }}</td>
                        <td class="py-3 text-right">
                            @if ($notification->fcm_status === \App\Enums\FcmStatus::Failed)
                                <form method="POST" action="{{ route('admin.notifications.retry', $notification) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-electric px-3 py-1.5 text-xs font-semibold text-white hover:bg-deep">Relancer</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-muted">Aucune notification.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-5 text-xs text-muted">Un échec d'envoi est relancé automatiquement (3 tentatives maximum).</p>
    </section>
@endsection

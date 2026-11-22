@extends('layouts.admin')

@section('title', 'Utilisateurs')
@section('heading', 'Utilisateurs')

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <form method="GET" action="{{ route('admin.users') }}" class="flex gap-3">
                <input name="search" value="{{ $search }}" placeholder="Rechercher un nom, un téléphone..."
                       class="flex-1 rounded-xl border border-black/10 bg-canvas px-4 py-3 text-sm outline-none focus:border-electric">
                <button type="submit" class="rounded-xl bg-night px-5 py-3 text-sm font-semibold text-white">Rechercher</button>
            </form>

            <div class="mt-6 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="pb-3">Nom</th><th class="pb-3">Téléphone</th><th class="pb-3">Compteurs</th>
                        <th class="pb-3">Inscrit le</th><th class="pb-3">Statut</th><th class="pb-3 text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-black/5">
                    @forelse ($users as $user)
                        <tr>
                            <td class="py-3 font-medium">{{ $user->name }}</td>
                            <td class="py-3 text-muted">{{ $user->phone }}</td>
                            <td class="py-3">{{ $user->meters_count }}</td>
                            <td class="py-3 text-muted">{{ $user->created_at->translatedFormat('d/m/Y') }}</td>
                            <td class="py-3">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $user->isActive() ? 'bg-good/10 text-good' : 'bg-danger/10 text-danger' }}">
                                    {{ $user->status->label() }}
                                </span>
                            </td>
                            <td class="py-3">
                                <div class="flex justify-end gap-2">
                                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                        @csrf
                                        <button class="rounded-lg border border-black/10 px-3 py-1.5 text-xs hover:bg-canvas">
                                            {{ $user->isActive() ? 'Suspendre' : 'Activer' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.password', $user) }}">
                                        @csrf
                                        <button class="rounded-lg border border-black/10 px-3 py-1.5 text-xs hover:bg-canvas">Mot de passe</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-muted">Aucun utilisateur trouvé.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold">Nouvel utilisateur</h2>
            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-danger/10 px-3 py-2 text-xs text-danger">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-5 space-y-4">
                @csrf
                @foreach ([['name', 'Nom complet', 'text'], ['phone', 'Téléphone', 'tel'], ['email', 'E-mail (facultatif)', 'email']] as [$field, $label, $type])
                    <div>
                        <label class="mb-1 block text-xs font-medium" for="new_{{ $field }}">{{ $label }}</label>
                        <input id="new_{{ $field }}" name="{{ $field }}" type="{{ $type }}"
                               class="w-full rounded-xl border border-black/10 bg-canvas px-3 py-2.5 text-sm outline-none focus:border-electric">
                    </div>
                @endforeach
                <div>
                    <label class="mb-1 block text-xs font-medium" for="new_password">Mot de passe</label>
                    <input id="new_password" name="password" type="password" required
                           class="w-full rounded-xl border border-black/10 bg-canvas px-3 py-2.5 text-sm outline-none focus:border-electric">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium" for="new_role">Rôle</label>
                        <select id="new_role" name="role" class="w-full rounded-xl border border-black/10 bg-canvas px-3 py-2.5 text-sm">
                            <option value="user">Utilisateur</option>
                            <option value="admin">Administrateur</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium" for="new_status">Statut</label>
                        <select id="new_status" name="status" class="w-full rounded-xl border border-black/10 bg-canvas px-3 py-2.5 text-sm">
                            <option value="active">Actif</option>
                            <option value="suspended">Suspendu</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="w-full rounded-xl bg-electric px-4 py-3 text-sm font-semibold text-white hover:bg-deep">
                    Créer l'utilisateur
                </button>
            </form>
        </aside>
    </div>
@endsection

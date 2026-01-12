@extends('layouts.app')

@section('title', 'Profil Utilisateur - ' . $utilisateur->name)

@php
    $breadcrumbs = [
        ['label' => 'Utilisateurs', 'url' => route('utilisateurs.index')],
        ['label' => $utilisateur->name, 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-full bg-[#135bec] flex items-center justify-center text-white text-2xl font-bold">
                @if($utilisateur->avatar)
                    <img src="{{ Storage::url($utilisateur->avatar) }}" alt="{{ $utilisateur->name }}" class="w-full h-full rounded-full object-cover">
                @else
                    {{ strtoupper(substr($utilisateur->name, 0, 2)) }}
                @endif
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $utilisateur->name }}</h2>
                <p class="text-gray-600 dark:text-gray-400">{{ $utilisateur->email }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('utilisateurs.edit', $utilisateur) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">edit</span>
                Modifier
            </a>
            <a href="{{ route('utilisateurs.roles', $utilisateur) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">admin_panel_settings</span>
                Rôles
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Main Info --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Profile Card --}}
            <x-card title="Informations" icon="person">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Nom complet</label>
                        <p class="text-gray-900 dark:text-white font-medium">{{ $utilisateur->name }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Email</label>
                        <p class="text-gray-900 dark:text-white font-medium">{{ $utilisateur->email }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Statut</label>
                        @if($utilisateur->est_actif ?? true)
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                Actif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                <span class="material-symbols-outlined text-sm">cancel</span>
                                Inactif
                            </span>
                        @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Email vérifié</label>
                        @if($utilisateur->email_verified_at)
                            <span class="text-green-600 dark:text-green-400 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">verified</span>
                                {{ $utilisateur->email_verified_at->format('d/m/Y H:i') }}
                            </span>
                        @else
                            <span class="text-orange-600 dark:text-orange-400">Non vérifié</span>
                        @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Créé le</label>
                        <p class="text-gray-900 dark:text-white">{{ $utilisateur->created_at?->format('d/m/Y H:i') ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Dernière connexion</label>
                        <p class="text-gray-900 dark:text-white">{{ $utilisateur->last_login_at?->format('d/m/Y H:i') ?? 'Jamais' }}</p>
                    </div>
                </div>
            </x-card>

            {{-- Roles & Permissions --}}
            <x-card title="Rôles & Permissions" icon="security">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Rôles</label>
                        <div class="flex flex-wrap gap-2">
                            @forelse($utilisateur->roles as $role)
                                <span class="px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400">
                                    {{ ucfirst(str_replace('-', ' ', $role->name)) }}
                                </span>
                            @empty
                                <span class="text-gray-500 dark:text-gray-400">Aucun rôle assigné</span>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Permissions directes</label>
                        <div class="flex flex-wrap gap-2">
                            @forelse($utilisateur->getDirectPermissions() as $permission)
                                <span class="px-2 py-1 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ $permission->name }}
                                </span>
                            @empty
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Permissions héritées des rôles uniquement</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </x-card>

            {{-- Activity --}}
            <x-card title="Activité Récente" icon="history">
                @if(!empty($activites) && $activites->count() > 0)
                    <div class="space-y-3">
                        @foreach($activites->take(5) as $activite)
                        <div class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                            <span class="material-symbols-outlined text-gray-400">schedule</span>
                            <div class="flex-1">
                                <p class="text-gray-900 dark:text-white">{{ $activite->description }}</p>
                                <p class="text-xs text-gray-500">{{ $activite->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-center text-gray-500 dark:text-gray-400 py-8">Aucune activité récente</p>
                @endif
            </x-card>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            {{-- Quick Actions --}}
            <x-card title="Actions Rapides" icon="bolt">
                <div class="space-y-2">
                    @if($utilisateur->est_actif ?? true)
                        <form action="{{ route('utilisateurs.desactiver', $utilisateur) }}" method="POST">
                            @csrf
                            <button type="submit" 
                                    class="w-full flex items-center gap-2 px-4 py-2 text-left text-orange-600 hover:bg-orange-50 dark:hover:bg-orange-900/20 rounded-lg transition-colors"
                                    onclick="return confirm('Désactiver cet utilisateur ?')">
                                <span class="material-symbols-outlined">person_off</span>
                                Désactiver le compte
                            </button>
                        </form>
                    @else
                        <form action="{{ route('utilisateurs.activer', $utilisateur) }}" method="POST">
                            @csrf
                            <button type="submit" 
                                    class="w-full flex items-center gap-2 px-4 py-2 text-left text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20 rounded-lg transition-colors">
                                <span class="material-symbols-outlined">person</span>
                                Activer le compte
                            </button>
                        </form>
                    @endif
                    
                    <form action="{{ route('utilisateurs.reset-password', $utilisateur) }}" method="POST">
                        @csrf
                        <button type="submit" 
                                class="w-full flex items-center gap-2 px-4 py-2 text-left text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors"
                                onclick="return confirm('Réinitialiser le mot de passe ?')">
                            <span class="material-symbols-outlined">lock_reset</span>
                            Réinitialiser mot de passe
                        </button>
                    </form>
                    
                    <form action="{{ route('utilisateurs.destroy', $utilisateur) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                class="w-full flex items-center gap-2 px-4 py-2 text-left text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors"
                                onclick="return confirm('Supprimer définitivement cet utilisateur ?')">
                            <span class="material-symbols-outlined">delete_forever</span>
                            Supprimer le compte
                        </button>
                    </form>
                </div>
            </x-card>

            {{-- Stats --}}
            <x-card title="Statistiques" icon="bar_chart">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Feuilles créées</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $stats['feuilles_creees'] ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Validations</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $stats['validations'] ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Exports</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $stats['exports'] ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Connexions (30j)</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $stats['connexions'] ?? 0 }}</span>
                    </div>
                </div>
            </x-card>

            {{-- Département / Filière --}}
            @if($utilisateur->departement || $utilisateur->filiere)
            <x-card title="Affectation" icon="apartment">
                @if($utilisateur->departement)
                    <div class="mb-3">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Département</label>
                        <p class="text-gray-900 dark:text-white font-medium">{{ $utilisateur->departement->nom }}</p>
                    </div>
                @endif
                @if($utilisateur->filiere)
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Filière</label>
                        <p class="text-gray-900 dark:text-white font-medium">{{ $utilisateur->filiere->nom }}</p>
                    </div>
                @endif
            </x-card>
            @endif
        </div>
    </div>
</div>
@endsection

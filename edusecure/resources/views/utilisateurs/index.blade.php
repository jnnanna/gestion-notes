@extends('layouts.app')

@section('title', 'Gestion des Utilisateurs')
@section('page-title', 'Gestion des Utilisateurs')

@section('content')
@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Utilisateurs', 'url' => route('utilisateurs.index')],
    ];
@endphp

{{-- Page Header --}}
<div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-3 mb-3">
                <div class="size-12 rounded-xl bg-gradient-to-br from-pink-500 to-pink-600 flex items-center justify-center text-white shadow-lg shadow-pink-500/20">
                    <span class="material-symbols-outlined text-2xl icon-filled">group</span>
                </div>
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-[#0d121b] dark:text-white">
                        Gestion des Utilisateurs
                    </h1>
                </div>
            </div>
            <p class="text-[#4c669a] dark:text-gray-400 text-lg leading-relaxed">
                Gérez les comptes et les permissions des utilisateurs
            </p>
        </div>
        <div class="flex gap-3">
            <div x-data="{ showImportModal: false }">
                <x-button variant="secondary" icon="upload" size="md" @click="showImportModal = true">
                    Importer
                </x-button>
                
                <!-- Modal Import -->
                <div x-show="showImportModal" 
                     x-transition
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" 
                     style="display: none;">
                    <div class="bg-white dark:bg-[#1a2234] rounded-xl shadow-xl max-w-md w-full mx-4 p-6">
                        <h3 class="text-lg font-bold text-[#0d121b] dark:text-white mb-4">Importer des utilisateurs</h3>
                        <form action="{{ route('utilisateurs.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-2">
                                    Fichier CSV
                                </label>
                                <input type="file" name="file" accept=".csv,.txt" required
                                       class="w-full rounded-lg border border-[#e7ebf3] dark:border-gray-700 p-2 text-sm" />
                                <p class="text-xs text-[#4c669a] dark:text-gray-400 mt-1">
                                    Format: nom; email; role
                                </p>
                            </div>
                            <div class="flex justify-end gap-3">
                                <x-button type="button" variant="secondary" size="sm" @click="showImportModal = false">
                                    Annuler
                                </x-button>
                                <x-button type="submit" variant="primary" size="sm" icon="upload">
                                    Importer
                                </x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <a href="{{ route('utilisateurs.export') }}">
                <x-button variant="secondary" icon="download" size="md">
                    Exporter
                </x-button>
            </a>
            <a href="{{ route('utilisateurs.create') }}">
                <x-button variant="primary" icon="add" size="md">
                    Nouvel Utilisateur
                </x-button>
            </a>
        </div>
    </div>
</div>

{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <x-stat-card 
        title="Total Utilisateurs" 
        value="{{ $stats['total'] }}" 
        icon="people" 
        iconBg="pink"
        subtitle="Tous rôles"
    />
    
    <x-stat-card 
        title="Actifs" 
        value="{{ $stats['actifs'] }}" 
        icon="check_circle" 
        iconBg="green"
        trend="up"
        trendValue="{{ $stats['total'] > 0 ? round(($stats['actifs'] / $stats['total']) * 100) : 0 }}%"
        subtitle="Compte actif"
    />
    
    <x-stat-card 
        title="Enseignants" 
        value="{{ $stats['enseignants'] }}" 
        icon="school" 
        iconBg="blue"
        subtitle="Personnel académique"
    />
    
    <x-stat-card 
        title="Administrateurs" 
        value="{{ $stats['admins'] }}" 
        icon="admin_panel_settings" 
        iconBg="purple"
        subtitle="Super admins"
    />
</div>

{{-- Filters Bar --}}
<div class="bg-white dark:bg-[#1a2234] border border-[#e7ebf3] dark:border-gray-800 rounded-xl p-5 shadow-sm mb-6">
    <form method="GET" action="{{ route('utilisateurs.index') }}">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <x-input 
                type="search"
                name="search"
                placeholder="Rechercher (nom, email...)"
                icon="search"
                value="{{ request('search') }}"
            />
            
            <x-select 
                name="role" 
                label="Rôle"
                :options="[
                    '' => 'Tous les rôles',
                    'super-admin' => 'Super Admin',
                    'admin' => 'Administrateur',
                    'enseignant' => 'Enseignant',
                    'secretaire' => 'Secrétaire',
                    'consultant' => 'Consultant',
                ]"
                value="{{ request('role') }}"
            />
            
            <x-select 
                name="statut" 
                label="Statut"
                :options="[
                    '' => 'Tous',
                    'actif' => 'Actif',
                    'inactif' => 'Inactif',
                ]"
                value="{{ request('statut') }}"
            />
            
            <div class="flex items-end gap-2">
                <x-button type="submit" variant="secondary" size="md" icon="search" class="flex-1">
                    Rechercher
                </x-button>
                <a href="{{ route('utilisateurs.index') }}" class="px-3 py-2 text-sm text-[#4c669a] hover:text-[#0d121b] dark:hover:text-white transition">
                    <span class="material-symbols-outlined">refresh</span>
                </a>
            </div>
        </div>
    </form>
</div>

{{-- Users Table --}}
<x-card :padding="false">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-[#f8f9fc] dark:bg-gray-800/50 border-b border-[#e7ebf3] dark:border-gray-800">
                <tr>
                    <th class="px-4 py-3 text-left w-12">
                        <input type="checkbox" class="rounded border-gray-300 text-[#135bec] focus:ring-[#135bec]">
                    </th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Photo</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Nom</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Email</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Rôle</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Département</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Statut</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Dernière connexion</th>
                    <th class="px-4 py-3 text-right font-semibold text-[#4c669a] dark:text-gray-400">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e7ebf3] dark:divide-gray-800">
                @forelse($utilisateurs as $user)
                    <tr class="hover:bg-[#f8f9fc] dark:hover:bg-gray-800/50 transition">
                        <td class="px-4 py-3">
                            <input type="checkbox" class="rounded border-gray-300 text-[#135bec] focus:ring-[#135bec]">
                        </td>
                        <td class="px-4 py-3">
                            <div class="size-10 rounded-full bg-cover bg-center" style="background-image: url('{{ $user->avatar_url ?? 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=135bec&color=fff' }}');"></div>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-[#0d121b] dark:text-white">{{ $user->name }}</p>
                            <p class="text-xs text-[#4c669a] dark:text-gray-400">{{ $user->telephone ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-[#4c669a] dark:text-gray-400">{{ $user->email }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @if($user->roles->first())
                                <x-badge :variant="$user->roles->first()->name === 'super-admin' ? 'danger' : ($user->roles->first()->name === 'admin' ? 'warning' : 'info')">
                                    {{ $user->roles->first()->name }}
                                </x-badge>
                            @else
                                <x-badge variant="secondary">Aucun rôle</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-[#4c669a] dark:text-gray-400">{{ $user->departement->nom ?? '-' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$user->actif ? 'success' : 'danger'" dot>
                                {{ $user->actif ? 'Actif' : 'Inactif' }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs text-[#4c669a] dark:text-gray-400">{{ $user->last_login_at?->diffForHumans() ?? 'Jamais' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('utilisateurs.edit', $user) }}" class="p-1.5 rounded hover:bg-blue-50 dark:hover:bg-blue-900/20 text-[#135bec] transition" title="Modifier">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </a>
                                <a href="{{ route('utilisateurs.roles', $user) }}" class="p-1.5 rounded hover:bg-purple-50 dark:hover:bg-purple-900/20 text-purple-600 transition" title="Rôles">
                                    <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
                                </a>
                                @if($user->actif)
                                    <form action="{{ route('utilisateurs.desactiver', $user) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="p-1.5 rounded hover:bg-orange-50 dark:hover:bg-orange-900/20 text-orange-600 transition" title="Désactiver" onclick="return confirm('Désactiver cet utilisateur ?')">
                                            <span class="material-symbols-outlined text-[18px]">block</span>
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('utilisateurs.activer', $user) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="p-1.5 rounded hover:bg-green-50 dark:hover:bg-green-900/20 text-green-600 transition" title="Activer">
                                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('utilisateurs.destroy', $user) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded hover:bg-red-50 dark:hover:bg-red-900/20 text-red-600 transition" title="Supprimer" onclick="return confirm('Supprimer définitivement cet utilisateur ?')">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600 mb-4">group_off</span>
                                <p class="text-[#4c669a] dark:text-gray-400 text-lg mb-2">Aucun utilisateur trouvé</p>
                                <p class="text-sm text-[#4c669a] dark:text-gray-500 mb-4">Ajoutez votre premier utilisateur pour commencer.</p>
                                <a href="{{ route('utilisateurs.create') }}">
                                    <x-button variant="primary" icon="add">Nouvel Utilisateur</x-button>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Table Footer --}}
    <div class="p-4 bg-[#f8f9fc] dark:bg-gray-800/50 border-t border-[#e7ebf3] dark:border-gray-800">
        {{ $utilisateurs->withQueryString()->links() }}
    </div>
</x-card>
@endsection
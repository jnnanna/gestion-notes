@extends('layouts.app')

@section('title', 'Gestion des Étudiants')
@section('page-title', 'Gestion des Étudiants')

@section('content')
@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Étudiants', 'url' => route('etudiants.index')],
    ];
    
    // Construire les options dynamiques
    $filiereOptions = ['' => 'Toutes les filières'];
    foreach($filieres ?? [] as $filiere) {
        $filiereOptions[$filiere->id] = $filiere->nom;
    }
    
    $niveauOptions = ['' => 'Tous les niveaux'];
    foreach($niveaux ?? [] as $niveau) {
        $niveauOptions[$niveau] = $niveau;
    }
    
    // Calculer le taux d'activité
    $tauxActifs = $stats['total'] > 0 ? round(($stats['actifs'] / $stats['total']) * 100) : 0;
@endphp

{{-- Page Header --}}
<div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-3 mb-3">
                <div class="size-12 rounded-xl bg-gradient-to-br from-teal-500 to-teal-600 flex items-center justify-center text-white shadow-lg shadow-teal-500/20">
                    <span class="material-symbols-outlined text-2xl icon-filled">school</span>
                </div>
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-[#0d121b] dark:text-white">
                        Gestion des Étudiants
                    </h1>
                </div>
            </div>
            <p class="text-[#4c669a] dark:text-gray-400 text-lg leading-relaxed">
                Consultez et gérez les dossiers de vos étudiants
            </p>
        </div>
        <div class="flex gap-3">
            <div x-data="{ showImportModal: false }">
                <x-button variant="secondary" icon="upload" size="md" @click="showImportModal = true">
                    Importer (CSV/Excel)
                </x-button>
                
                <!-- Modal Import -->
                <div x-show="showImportModal" 
                     x-transition
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" 
                     style="display: none;">
                    <div class="bg-white dark:bg-[#1a2234] rounded-xl shadow-xl max-w-md w-full mx-4 p-6">
                        <h3 class="text-lg font-bold text-[#0d121b] dark:text-white mb-4">Importer des étudiants</h3>
                        <form action="{{ route('etudiants.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-2">
                                    Fichier CSV ou Excel
                                </label>
                                <input type="file" name="file" accept=".csv,.xlsx,.xls" required
                                       class="w-full rounded-lg border border-[#e7ebf3] dark:border-gray-700 p-2 text-sm" />
                                <p class="text-xs text-[#4c669a] dark:text-gray-400 mt-1">
                                    Format: matricule; nom; prenom; email; filiere_code; niveau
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
            <a href="{{ route('etudiants.export') }}">
                <x-button variant="secondary" icon="download" size="md">
                    Exporter
                </x-button>
            </a>
            <a href="{{ route('etudiants.create') }}">
                <x-button variant="primary" icon="add" size="md">
                    Ajouter un Étudiant
                </x-button>
            </a>
        </div>
    </div>
</div>

{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <x-stat-card 
        title="Total Étudiants" 
        value="{{ $stats['total'] }}" 
        icon="groups" 
        iconBg="teal"
        subtitle="Tous niveaux"
    />
    
    <x-stat-card 
        title="Actifs" 
        value="{{ $stats['actifs'] }}" 
        icon="person_check" 
        iconBg="green"
        trend="{{ $tauxActifs >= 50 ? 'up' : 'down' }}"
        trendValue="{{ $tauxActifs }}%"
        subtitle="Inscrits cette année"
    />
    
    <x-stat-card 
        title="Nouveaux" 
        value="{{ $stats['nouveaux'] }}" 
        icon="person_add" 
        iconBg="blue"
        subtitle="Cette année"
    />
    
    <x-stat-card 
        title="Moyenne Générale" 
        value="{{ $stats['moyenne'] }}/20" 
        icon="trending_up" 
        iconBg="purple"
        subtitle="Tous étudiants"
    />
</div>

{{-- Filters Bar --}}
<div class="bg-white dark:bg-[#1a2234] border border-[#e7ebf3] dark:border-gray-800 rounded-xl p-5 shadow-sm mb-6">
    <form method="GET" action="{{ route('etudiants.index') }}">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <x-input 
                type="search"
                name="search"
                placeholder="Rechercher (nom, matricule...)"
                icon="search"
                value="{{ request('search') }}"
                class="md:col-span-2"
            />
            
            <x-select 
                name="filiere_id" 
                label="Filière"
                :options="$filiereOptions"
                value="{{ request('filiere_id') }}"
            />
            
            <x-select 
                name="niveau" 
                label="Niveau"
                :options="$niveauOptions"
                value="{{ request('niveau') }}"
            />
            
            <div class="flex items-end gap-2">
                <x-button type="submit" variant="secondary" size="md" icon="search" class="flex-1">
                    Rechercher
                </x-button>
                <a href="{{ route('etudiants.index') }}" class="px-3 py-2 text-sm text-[#4c669a] hover:text-[#0d121b] dark:hover:text-white transition">
                    <span class="material-symbols-outlined">refresh</span>
                </a>
            </div>
        </div>
    </form>
</div>

{{-- Quick Actions --}}
<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <span class="text-sm text-[#4c669a] dark:text-gray-400">
            <span class="font-bold text-[#135bec]">{{ $etudiants->total() }}</span> étudiant(s)
        </span>
    </div>
    
    <div class="flex items-center gap-2">
        <button class="px-3 py-2 text-sm font-medium text-[#4c669a] hover:text-[#135bec] border border-[#e7ebf3] dark:border-gray-700 rounded-lg hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition flex items-center gap-1">
            <span class="material-symbols-outlined text-[18px]">download</span>
            Exporter
        </button>
        <button class="px-3 py-2 text-sm font-medium text-[#4c669a] hover:text-[#135bec] border border-[#e7ebf3] dark:border-gray-700 rounded-lg hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition flex items-center gap-1">
            <span class="material-symbols-outlined text-[18px]">print</span>
            Imprimer
        </button>
    </div>
</div>

{{-- Table --}}
<x-card :padding="false">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-[#f8f9fc] dark:bg-gray-800/50 border-b border-[#e7ebf3] dark:border-gray-800">
                <tr>
                    <th class="px-4 py-3 text-left w-12">
                        <input type="checkbox" class="rounded border-gray-300 text-[#135bec] focus:ring-[#135bec]">
                    </th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Photo</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Matricule</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Nom & Prénom</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Filière</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Niveau</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Groupe</th>
                    <th class="px-4 py-3 text-left font-semibold text-[#4c669a] dark:text-gray-400">Contact</th>
                    <th class="px-4 py-3 text-right font-semibold text-[#4c669a] dark:text-gray-400">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e7ebf3] dark:divide-gray-800">
                @forelse($etudiants as $etudiant)
                    <tr class="hover:bg-[#f8f9fc] dark:hover:bg-gray-800/50 transition">
                        <td class="px-4 py-3">
                            <input type="checkbox" class="rounded border-gray-300 text-[#135bec] focus:ring-[#135bec]">
                        </td>
                        <td class="px-4 py-3">
                            <div class="size-10 rounded-full bg-cover bg-center" style="background-image: url('{{ $etudiant->photo_url ?? 'https://ui-avatars.com/api/?name='.urlencode($etudiant->nom_complet ?? $etudiant->prenom.' '.$etudiant->nom).'&background=135bec&color=fff' }}');"></div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-mono text-[#135bec] font-medium">{{ $etudiant->matricule }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-[#0d121b] dark:text-white">{{ $etudiant->nom_complet ?? $etudiant->nom.' '.$etudiant->prenom }}</p>
                            <p class="text-xs text-[#4c669a] dark:text-gray-400">{{ $etudiant->email ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-[#4c669a] dark:text-gray-400">{{ $etudiant->filiere?->nom ?? 'N/A' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <x-badge variant="default">{{ $etudiant->niveau ?? '-' }}</x-badge>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-[#4c669a] dark:text-gray-400">{{ $etudiant->groupe ?? '-' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-[#4c669a] dark:text-gray-400">{{ $etudiant->telephone ?? '-' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('etudiants.show', $etudiant) }}" class="p-1.5 rounded hover:bg-blue-50 dark:hover:bg-blue-900/20 text-[#135bec] transition" title="Voir">
                                    <span class="material-symbols-outlined text-[18px]">visibility</span>
                                </a>
                                <a href="{{ route('etudiants.edit', $etudiant) }}" class="p-1.5 rounded hover:bg-purple-50 dark:hover:bg-purple-900/20 text-purple-600 transition" title="Modifier">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </a>
                                <a href="{{ route('etudiants.notes', $etudiant) }}" class="p-1.5 rounded hover:bg-green-50 dark:hover:bg-green-900/20 text-green-600 transition" title="Notes">
                                    <span class="material-symbols-outlined text-[18px]">description</span>
                                </a>
                                <form action="{{ route('etudiants.destroy', $etudiant) }}" method="POST" class="inline" onsubmit="return confirm('Supprimer cet étudiant ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded hover:bg-red-50 dark:hover:bg-red-900/20 text-red-600 transition" title="Supprimer">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-12 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="size-16 rounded-full bg-[#f8f9fc] dark:bg-gray-800 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-3xl text-[#4c669a]">school</span>
                                </div>
                                <div>
                                    <p class="text-[#0d121b] dark:text-white font-medium">Aucun étudiant trouvé</p>
                                    <p class="text-sm text-[#4c669a] dark:text-gray-400">Ajoutez des étudiants ou modifiez vos filtres</p>
                                </div>
                                <a href="{{ route('etudiants.create') }}">
                                    <x-button variant="primary" icon="add" size="sm">
                                        Ajouter un étudiant
                                    </x-button>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Table Footer with Pagination --}}
    @if($etudiants->hasPages() || $etudiants->count() > 0)
    <div class="p-4 bg-[#f8f9fc] dark:bg-gray-800/50 border-t border-[#e7ebf3] dark:border-gray-800">
        <div class="flex items-center justify-between">
            <span class="text-sm text-[#4c669a] dark:text-gray-400">
                Affichage de {{ $etudiants->firstItem() ?? 0 }} à {{ $etudiants->lastItem() ?? 0 }} sur {{ $etudiants->total() }} résultats
            </span>
            <div class="flex items-center gap-2">
                {{ $etudiants->withQueryString()->links() }}
            </div>
        </div>
    </div>
    @endif
</x-card>
@endsection
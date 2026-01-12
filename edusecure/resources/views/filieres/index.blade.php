@extends('layouts.app')

@section('title', 'Gestion des Filières')
@section('page-title', 'Gestion des Filières')

@section('content')
@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Filières', 'url' => route('filieres.index')],
    ];
@endphp

{{-- Page Heading & Actions --}}
<div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
    <div class="max-w-2xl">
        <h1 class="text-3xl md:text-4xl font-black tracking-tight text-[#0d121b] dark:text-white mb-2">
            Gestion des Filières
        </h1>
        <p class="text-[#4c669a] dark:text-gray-400 text-lg leading-relaxed">
            Organisez les filières par département et niveau académique. 
        </p>
    </div>
    <div class="flex gap-3">
        <div x-data="{ showImportModal: false }">
            <x-button variant="secondary" icon="upload_file" size="md" @click="showImportModal = true">
                Importer CSV
            </x-button>
            
            <!-- Modal Import -->
            <div x-show="showImportModal" 
                 x-transition
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" 
                 style="display: none;">
                <div class="bg-white dark:bg-[#1a2234] rounded-xl shadow-xl max-w-md w-full mx-4 p-6">
                    <h3 class="text-lg font-bold text-[#0d121b] dark:text-white mb-4">Importer des filières</h3>
                    <form action="{{ route('filieres.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-2">
                                Fichier CSV
                            </label>
                            <input type="file" name="file" accept=".csv,.txt" required
                                   class="w-full rounded-lg border border-[#e7ebf3] dark:border-gray-700 p-2 text-sm" />
                            <p class="text-xs text-[#4c669a] dark:text-gray-400 mt-1">
                                Format: code; nom; departement_code; niveau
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
        <a href="{{ route('filieres.export') }}">
            <x-button variant="secondary" icon="download" size="md">
                Exporter CSV
            </x-button>
        </a>
        <a href="{{ route('filieres.create') }}">
            <x-button variant="primary" icon="add" size="md">
                Nouvelle Filière
            </x-button>
        </a>
    </div>
</div>

{{-- Tabs Navigation --}}
<div class="mb-6 border-b border-[#e7ebf3] dark:border-gray-800">
    <div class="flex gap-8">
        <a href="{{ route('modules.index') }}" class="group flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] dark:text-gray-400 hover:text-[#135bec] transition-colors">
            <span class="material-symbols-outlined group-hover:text-[#135bec]">view_module</span>
            Modules
        </a>
        <a href="{{ route('filieres.index') }}" class="relative flex items-center gap-2 pb-4 text-sm font-bold text-[#135bec]">
            <span class="material-symbols-outlined">schema</span>
            Filières
            <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
        </a>
        <a href="{{ route('departements.index') }}" class="group flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] dark:text-gray-400 hover:text-[#135bec] transition-colors">
            <span class="material-symbols-outlined group-hover:text-[#135bec]">corporate_fare</span>
            Départements
        </a>
        <a href="{{ route('semestres.index') }}" class="group flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] dark:text-gray-400 hover:text-[#135bec] transition-colors">
            <span class="material-symbols-outlined group-hover:text-[#135bec]">calendar_month</span>
            Semestres
        </a>
    </div>
</div>

{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <x-stat-card 
        title="Total Filières" 
        value="{{ $stats['total'] }}" 
        icon="schema" 
        iconBg="purple"
        subtitle="Actives"
    />
    <x-stat-card 
        title="Départements" 
        value="{{ $stats['departements'] }}" 
        icon="corporate_fare" 
        iconBg="blue"
        subtitle="Tous"
    />
    <x-stat-card 
        title="Modules Rattachés" 
        value="{{ $stats['modules'] }}" 
        icon="view_module" 
        iconBg="green"
        subtitle="Total"
    />
    <x-stat-card 
        title="Étudiants Inscrits" 
        value="{{ number_format($stats['etudiants']) }}" 
        icon="groups" 
        iconBg="orange"
        subtitle="Tous niveaux"
    />
</div>

{{-- Filters --}}
<div class="bg-white dark:bg-[#1a2234] border border-[#e7ebf3] dark:border-gray-800 rounded-xl p-5 shadow-sm mb-6">
    <form method="GET" action="{{ route('filieres.index') }}">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @php
                $deptOptions = ['' => 'Tous les départements'];
                foreach($departements as $dept) {
                    $deptOptions[$dept->id] = $dept->nom;
                }
            @endphp
            <x-select 
                name="departement_id" 
                label="Filtrer par Département"
                :options="$deptOptions"
                value="{{ request('departement_id') }}"
            />
            
            <x-select 
                name="niveau" 
                label="Filtrer par Niveau"
                :options="[
                    '' => 'Tous les niveaux',
                    'L1' => 'Licence 1',
                    'L2' => 'Licence 2',
                    'L3' => 'Licence 3',
                    'M1' => 'Master 1',
                    'M2' => 'Master 2',
                ]"
                value="{{ request('niveau') }}"
            />
            
            <x-input 
                name="search" 
                label="Recherche" 
                icon="search"
                placeholder="Nom de filière..."
                value="{{ request('search') }}"
            />
        </div>
    </form>
</div>

{{-- Filières Grid --}}
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
    @forelse($filieres as $filiere)
        <x-card :padding="false">
            <div class="p-6 space-y-4">
                {{-- Header --}}
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="size-12 rounded-lg bg-gradient-to-br from-[#135bec] to-blue-600 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-blue-500/20">
                            {{ strtoupper(substr($filiere->code, 0, 2)) }}
                        </div>
                        <div>
                            <h3 class="font-bold text-[#0d121b] dark:text-white">
                                {{ $filiere->nom }}
                            </h3>
                            <p class="text-xs text-[#4c669a] dark:text-gray-400">
                                {{ $filiere->departement?->nom ?? 'Non rattachée' }}
                            </p>
                        </div>
                    </div>
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="p-1.5 rounded-lg hover:bg-[#f8f9fc] dark:hover:bg-gray-800 text-[#4c669a]">
                            <span class="material-symbols-outlined text-[20px]">more_vert</span>
                        </button>
                        <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 mt-2 w-48 bg-white dark:bg-[#1a2234] rounded-lg shadow-xl border border-[#e7ebf3] dark:border-gray-800 py-2 z-10" style="display: none;">
                            <a href="{{ route('filieres.edit', $filiere) }}" class="flex items-center gap-2 px-4 py-2 text-sm text-[#0d121b] dark:text-white hover:bg-[#f8f9fc] dark:hover:bg-gray-800">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                                Modifier
                            </a>
                            <form action="{{ route('filieres.destroy', $filiere) }}" method="POST" onsubmit="return confirm('Supprimer cette filière ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/10">
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                    Supprimer
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Info Badges --}}
                <div class="flex flex-wrap gap-2">
                    <x-badge variant="info">
                        {{ $filiere->niveau }}
                    </x-badge>
                    <x-badge variant="default">
                        {{ $filiere->modules_count }} modules
                    </x-badge>
                </div>

                {{-- Stats --}}
                <div class="grid grid-cols-2 gap-4 pt-4 border-t border-[#e7ebf3] dark:border-gray-800">
                    <div>
                        <p class="text-xs text-[#4c669a] dark:text-gray-400 uppercase tracking-wider mb-1">Étudiants</p>
                        <p class="text-2xl font-bold text-[#0d121b] dark:text-white">
                            {{ $filiere->etudiants_count }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-[#4c669a] dark:text-gray-400 uppercase tracking-wider mb-1">Chef Filière</p>
                        @if($filiere->chef)
                        <div class="flex items-center gap-2">
                            <div class="size-6 rounded-full bg-cover bg-center" style="background-image: url('https://ui-avatars.com/api/?name={{ urlencode($filiere->chef->name) }}&background=135bec&color=fff');"></div>
                            <p class="text-xs font-medium text-[#0d121b] dark:text-white truncate">
                                {{ $filiere->chef->name }}
                            </p>
                        </div>
                        @else
                        <p class="text-xs text-gray-500 italic">Non assigné</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-3 bg-[#f8f9fc] dark:bg-gray-800/50 border-t border-[#e7ebf3] dark:border-gray-800 flex items-center justify-between">
                <x-badge :variant="$filiere->actif ? 'success' : 'danger'" dot>{{ $filiere->actif ? 'Active' : 'Inactive' }}</x-badge>
                <a href="{{ route('filieres.show', $filiere) }}" class="text-sm font-medium text-[#135bec] hover:text-[#0f4bc4] flex items-center gap-1">
                    Voir détails
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>
        </x-card>
    @empty
        <div class="md:col-span-2 xl:col-span-3">
            <x-card>
                <div class="flex flex-col items-center justify-center py-12">
                    <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600 mb-4">schema</span>
                    <p class="text-[#4c669a] dark:text-gray-400 text-lg mb-2">Aucune filière trouvée</p>
                    <p class="text-sm text-[#4c669a] dark:text-gray-500 mb-4">Créez votre première filière pour commencer.</p>
                    <a href="{{ route('filieres.create') }}">
                        <x-button variant="primary" icon="add">Nouvelle Filière</x-button>
                    </a>
                </div>
            </x-card>
        </div>
    @endforelse
</div>
@endsection
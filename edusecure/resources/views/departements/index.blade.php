@extends('layouts.app')

@section('title', 'Gestion des Départements')
@section('page-title', 'Gestion des Départements')

@section('content')
@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Départements', 'url' => route('departements.index')],
    ];
@endphp

{{-- Page Heading & Actions --}}
<div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
    <div class="max-w-2xl">
        <h1 class="text-3xl md:text-4xl font-black tracking-tight text-[#0d121b] dark:text-white mb-2">
            Gestion des Départements
        </h1>
        <p class="text-[#4c669a] dark:text-gray-400 text-lg leading-relaxed">
            Structure organisationnelle de l'établissement et responsables académiques. 
        </p>
    </div>
    <div class="flex gap-3">
        <a href="{{ route('departements.export') }}">
            <x-button variant="secondary" icon="download" size="md">
                Exporter CSV
            </x-button>
        </a>
        <a href="{{ route('departements.create') }}">
            <x-button variant="primary" icon="add" size="md">
                Nouveau Département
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
        <a href="{{ route('filieres.index') }}" class="group flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] dark:text-gray-400 hover:text-[#135bec] transition-colors">
            <span class="material-symbols-outlined group-hover:text-[#135bec]">schema</span>
            Filières
        </a>
        <a href="{{ route('departements.index') }}" class="relative flex items-center gap-2 pb-4 text-sm font-bold text-[#135bec]">
            <span class="material-symbols-outlined">corporate_fare</span>
            Départements
            <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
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
        title="Total Départements" 
        value="{{ $stats['total'] }}" 
        icon="corporate_fare" 
        iconBg="blue"
        subtitle="Actifs"
    />
    <x-stat-card 
        title="Filières Totales" 
        value="{{ $stats['filieres'] }}" 
        icon="schema" 
        iconBg="purple"
        subtitle="Réparties"
    />
    <x-stat-card 
        title="Enseignants" 
        value="{{ $stats['enseignants'] }}" 
        icon="person" 
        iconBg="green"
        subtitle="Tous départements"
    />
    <x-stat-card 
        title="Étudiants" 
        value="{{ number_format($stats['etudiants']) }}" 
        icon="groups" 
        iconBg="orange"
        subtitle="Inscrits"
    />
</div>

{{-- Départements List --}}
<div class="space-y-6">
    @forelse($departements as $departement)
        <x-card :padding="false">
            <div class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    {{-- Left:  Department Info --}}
                    <div class="flex items-start gap-4 flex-1">
                        <div class="size-16 rounded-xl bg-gradient-to-br from-[#135bec] to-blue-600 flex items-center justify-center text-white shadow-lg shadow-blue-500/20 flex-shrink-0">
                            <span class="material-symbols-outlined text-3xl icon-filled">corporate_fare</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="text-xl font-bold text-[#0d121b] dark:text-white">
                                    {{ $departement->nom }}
                                </h3>
                                <x-badge :variant="$departement->actif ? 'success' : 'danger'" dot>{{ $departement->actif ? 'Actif' : 'Inactif' }}</x-badge>
                            </div>
                            <p class="text-sm text-[#4c669a] dark:text-gray-400 mb-3">
                                {{ $departement->description ?? 'Aucune description' }}
                            </p>
                            <div class="flex flex-wrap gap-4 text-sm">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] text-[#4c669a]">schema</span>
                                    <span class="text-[#4c669a] dark:text-gray-400">
                                        <span class="font-bold text-[#0d121b] dark:text-white">{{ $departement->filieres_count }}</span> filières
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] text-[#4c669a]">person</span>
                                    <span class="text-[#4c669a] dark:text-gray-400">
                                        <span class="font-bold text-[#0d121b] dark:text-white">{{ $departement->enseignants_count }}</span> enseignants
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[18px] text-[#4c669a]">groups</span>
                                    <span class="text-[#4c669a] dark:text-gray-400">
                                        <span class="font-bold text-[#0d121b] dark:text-white">{{ $departement->etudiants_count }}</span> étudiants
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right: Chef & Actions --}}
                    <div class="flex flex-col items-end gap-4 flex-shrink-0">
                        {{-- Chef de Département --}}
                        @if($departement->chef)
                        <div class="bg-[#f8f9fc] dark:bg-gray-800/50 rounded-lg p-3 border border-[#e7ebf3] dark:border-gray-700">
                            <p class="text-xs text-[#4c669a] dark:text-gray-400 uppercase tracking-wider mb-2">Chef de Département</p>
                            <div class="flex items-center gap-3">
                                <div class="size-10 rounded-full bg-cover bg-center" style="background-image: url('https://ui-avatars.com/api/?name={{ urlencode($departement->chef->name) }}&background=135bec&color=fff');"></div>
                                <div>
                                    <p class="font-bold text-[#0d121b] dark:text-white">{{ $departement->chef->name }}</p>
                                    <p class="text-xs text-[#4c669a] dark:text-gray-400">{{ $departement->chef->email }}</p>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="bg-[#f8f9fc] dark:bg-gray-800/50 rounded-lg p-3 border border-[#e7ebf3] dark:border-gray-700">
                            <p class="text-xs text-[#4c669a] dark:text-gray-400 uppercase tracking-wider mb-2">Chef de Département</p>
                            <p class="text-sm text-gray-500 italic">Non assigné</p>
                        </div>
                        @endif

                        {{-- Actions --}}
                        <div class="flex gap-2">
                            <a href="{{ route('departements.show', $departement) }}" class="px-4 py-2 rounded-lg border border-[#e7ebf3] dark:border-gray-700 text-sm font-medium text-[#0d121b] dark:text-white hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition-colors flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">visibility</span>
                                Voir détails
                            </a>
                            <a href="{{ route('departements.edit', $departement) }}" class="px-4 py-2 rounded-lg border border-[#e7ebf3] dark:border-gray-700 text-sm font-medium text-[#0d121b] dark:text-white hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition-colors flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                                Modifier
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </x-card>
    @empty
        <x-card>
            <div class="flex flex-col items-center justify-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600 mb-4">corporate_fare</span>
                <p class="text-[#4c669a] dark:text-gray-400 text-lg mb-2">Aucun département trouvé</p>
                <p class="text-sm text-[#4c669a] dark:text-gray-500 mb-4">Créez votre premier département pour commencer.</p>
                <a href="{{ route('departements.create') }}">
                    <x-button variant="primary" icon="add">Nouveau Département</x-button>
                </a>
            </div>
        </x-card>
    @endforelse
</div>
@endsection
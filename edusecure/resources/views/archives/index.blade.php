@extends('layouts.app')

@section('title', 'Archives')
@section('page-title', 'Archives')

@section('content')
@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Archives', 'url' => route('archives.index')],
    ];
@endphp

{{-- Page Header --}}
<div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-3 mb-3">
                <div class="size-12 rounded-xl bg-gradient-to-br from-slate-500 to-slate-600 flex items-center justify-center text-white shadow-lg shadow-slate-500/20">
                    <span class="material-symbols-outlined text-2xl icon-filled">archive</span>
                </div>
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-[#0d121b] dark:text-white">
                        Archives
                    </h1>
                </div>
            </div>
            <p class="text-[#4c669a] dark:text-gray-400 text-lg leading-relaxed">
                Consultez les données archivées des années précédentes
            </p>
        </div>
    </div>
</div>

{{-- Stats --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <x-stat-card 
        title="Total Archives" 
        value="{{ $stats['total'] }}" 
        icon="archive" 
        iconBg="slate"
        subtitle="Tous documents"
    />
    
    <x-stat-card 
        title="Feuilles de Notes" 
        value="{{ $stats['feuilles'] }}" 
        icon="description" 
        iconBg="blue"
        subtitle="Archivées"
    />
    
    <x-stat-card 
        title="Exports" 
        value="{{ $stats['exports'] }}" 
        icon="download" 
        iconBg="purple"
        subtitle="Disponibles"
    />
    
    <x-stat-card 
        title="Espace Utilisé" 
        value="{{ $stats['taille_totale'] }}" 
        icon="storage" 
        iconBg="orange"
        subtitle="Stockage"
    />
</div>

{{-- Filters --}}
<div class="bg-white dark:bg-[#1a2234] border border-[#e7ebf3] dark:border-gray-800 rounded-xl p-5 shadow-sm mb-6">
    <form method="GET" action="{{ route('archives.index') }}">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <x-input 
                type="search"
                name="search"
                placeholder="Rechercher..."
                icon="search"
                value="{{ request('search') }}"
            />
            
            @php
                $anneeOptions = ['' => 'Toutes'];
                foreach($anneesAcademiques as $annee) {
                    $anneeOptions[$annee->id] = $annee->libelle ?? $annee->annee;
                }
            @endphp
            <x-select 
                name="annee_academique_id" 
                label="Année Académique"
                :options="$anneeOptions"
                value="{{ request('annee_academique_id') }}"
            />
            
            <x-select 
                name="type" 
                label="Type"
                :options="[
                    '' => 'Tous types',
                    'feuille_note' => 'Feuille de Notes',
                    'export' => 'Export',
                    'releve' => 'Relevé',
                    'pv' => 'PV',
                ]"
                value="{{ request('type') }}"
            />
            
            <div class="flex items-end">
                <x-button type="submit" variant="secondary" size="md" icon="search" class="w-full">
                    Rechercher
                </x-button>
            </div>
        </div>
    </form>
</div>

{{-- Archives List --}}
<div class="space-y-4">
    @forelse($archives as $archive)
        <x-card :padding="false">
            <div class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="flex items-start gap-4 flex-1">
                        <div class="size-14 rounded-xl bg-gradient-to-br from-slate-100 to-slate-50 dark:from-slate-900/30 dark:to-slate-900/10 flex items-center justify-center border border-slate-200 dark:border-slate-800 flex-shrink-0">
                            <span class="material-symbols-outlined text-slate-600 text-2xl">folder</span>
                        </div>
                        
                        <div class="flex-1">
                            <h3 class="text-xl font-black text-[#0d121b] dark:text-white mb-2">
                                {{ $archive->nom }}
                            </h3>
                            
                            <div class="flex flex-wrap items-center gap-4 text-sm text-[#4c669a] dark:text-gray-400">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                                    {{ $archive->anneeAcademique?->libelle ?? 'N/A' }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">category</span>
                                    {{ ucfirst($archive->type) }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">schedule</span>
                                    Archivé {{ $archive->created_at->diffForHumans() }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('archives.show', $archive) }}" class="px-4 py-2 rounded-lg bg-[#135bec] text-white text-sm font-medium hover:bg-[#0f4bc4] transition">
                            Consulter
                        </a>
                        <a href="{{ route('archives.telecharger', $archive) }}" class="p-2 rounded-lg border border-[#e7ebf3] dark:border-gray-700 text-[#4c669a] hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition">
                            <span class="material-symbols-outlined text-[20px]">download</span>
                        </a>
                    </div>
                </div>
            </div>
        </x-card>
    @empty
        <x-card>
            <div class="flex flex-col items-center justify-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600 mb-4">archive</span>
                <p class="text-[#4c669a] dark:text-gray-400 text-lg mb-2">Aucune archive trouvée</p>
                <p class="text-sm text-[#4c669a] dark:text-gray-500">Les données archivées des années précédentes apparaîtront ici.</p>
            </div>
        </x-card>
    @endforelse
</div>

{{-- Pagination --}}
@if($archives->hasPages())
<div class="mt-6">
    {{ $archives->withQueryString()->links() }}
</div>
@endif
@endsection
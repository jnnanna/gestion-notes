@extends('layouts.app')

@section('title', $anneeAcademique->libelle ?? $anneeAcademique->code)

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Années Académiques', 'url' => route('annees-academiques.index')],
        ['label' => $anneeAcademique->code, 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('annees-academiques.index') }}" class="size-10 rounded-lg border border-[#e7ebf3] dark:border-gray-700 flex items-center justify-center text-[#4c669a] hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <div>
                <div class="flex items-center gap-3 mb-1">
                    <h1 class="text-2xl font-black text-[#0d121b] dark:text-white">
                        {{ $anneeAcademique->libelle ?? $anneeAcademique->code }}
                    </h1>
                    @if($anneeAcademique->actif)
                        <x-badge variant="success" dot>Active</x-badge>
                    @else
                        <x-badge variant="default">Inactive</x-badge>
                    @endif
                </div>
                <p class="text-sm text-[#4c669a] dark:text-gray-400">
                    Du {{ $anneeAcademique->date_debut?->format('d/m/Y') }} au {{ $anneeAcademique->date_fin?->format('d/m/Y') }}
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('annees-academiques.edit', $anneeAcademique) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 border border-[#e7ebf3] dark:border-gray-700 text-[#4c669a] hover:bg-[#f8f9fc] dark:hover:bg-gray-800 rounded-lg transition">
                <span class="material-symbols-outlined text-[20px]">edit</span>
                Modifier
            </a>
            @if(!$anneeAcademique->actif)
                <form action="{{ route('annees-academiques.activer', $anneeAcademique) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">
                        <span class="material-symbols-outlined text-[20px]">play_circle</span>
                        Activer
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card 
            title="Durée" 
            value="{{ $anneeAcademique->date_debut?->diffInMonths($anneeAcademique->date_fin) ?? 0 }} mois" 
            icon="schedule" 
            iconBg="amber"
        />
        
        <x-stat-card 
            title="Feuilles de Notes" 
            value="{{ $anneeAcademique->feuilles_notes_count ?? 0 }}" 
            icon="description" 
            iconBg="blue"
        />
        
        <x-stat-card 
            title="Progression" 
            value="{{ $anneeAcademique->actif && $anneeAcademique->date_debut && $anneeAcademique->date_fin 
                     ? round(now()->diffInDays($anneeAcademique->date_debut) / max($anneeAcademique->date_debut->diffInDays($anneeAcademique->date_fin), 1) * 100) 
                     : 0 }}%" 
            icon="trending_up" 
            iconBg="green"
        />
        
        <x-stat-card 
            title="Statut" 
            value="{{ $anneeAcademique->actif ? 'En cours' : 'Terminée' }}" 
            icon="info" 
            iconBg="{{ $anneeAcademique->actif ? 'green' : 'gray' }}"
        />
    </div>

    {{-- Détails --}}
    <x-card title="Détails de l'année académique" icon="info">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-1">Code</h4>
                <p class="text-lg font-semibold text-[#0d121b] dark:text-white">{{ $anneeAcademique->code }}</p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-1">Libellé</h4>
                <p class="text-lg font-semibold text-[#0d121b] dark:text-white">{{ $anneeAcademique->libelle ?? '-' }}</p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-1">Date de début</h4>
                <p class="text-lg font-semibold text-[#0d121b] dark:text-white">{{ $anneeAcademique->date_debut?->format('d F Y') }}</p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-1">Date de fin</h4>
                <p class="text-lg font-semibold text-[#0d121b] dark:text-white">{{ $anneeAcademique->date_fin?->format('d F Y') }}</p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-1">Créée le</h4>
                <p class="text-lg font-semibold text-[#0d121b] dark:text-white">{{ $anneeAcademique->created_at?->format('d/m/Y à H:i') }}</p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-1">Dernière modification</h4>
                <p class="text-lg font-semibold text-[#0d121b] dark:text-white">{{ $anneeAcademique->updated_at?->format('d/m/Y à H:i') }}</p>
            </div>
        </div>
    </x-card>

    {{-- Actions dangereuses --}}
    @if(!$anneeAcademique->actif)
    <div class="bg-red-50 dark:bg-red-900/10 border border-red-200 dark:border-red-800 rounded-xl p-6">
        <div class="flex items-start gap-4">
            <span class="material-symbols-outlined text-red-600 text-2xl">warning</span>
            <div class="flex-1">
                <h3 class="font-bold text-red-900 dark:text-red-300 mb-1">Zone dangereuse</h3>
                <p class="text-sm text-red-700 dark:text-red-400 mb-4">
                    La suppression de cette année académique est irréversible et supprimera toutes les données associées.
                </p>
                <form action="{{ route('annees-academiques.destroy', $anneeAcademique) }}" method="POST" 
                      onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette année académique ? Cette action est irréversible.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition">
                        <span class="material-symbols-outlined text-[18px]">delete</span>
                        Supprimer cette année académique
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

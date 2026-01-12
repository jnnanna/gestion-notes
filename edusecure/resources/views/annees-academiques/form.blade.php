@extends('layouts.app')

@section('title', isset($anneeAcademique) ? 'Modifier l\'Année Académique' : 'Nouvelle Année Académique')

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Années Académiques', 'url' => route('annees-academiques.index')],
        ['label' => isset($anneeAcademique) ? 'Modifier' : 'Nouvelle', 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-card title="{{ isset($anneeAcademique) ? 'Modifier l\'Année Académique' : 'Nouvelle Année Académique' }}" icon="event">
        <form action="{{ isset($anneeAcademique) ? route('annees-academiques.update', $anneeAcademique) : route('annees-academiques.store') }}" method="POST" class="space-y-6">
            @csrf
            @if(isset($anneeAcademique))
                @method('PUT')
            @endif
            
            {{-- Code et Libellé --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="code" required
                           value="{{ old('code', $anneeAcademique->code ?? '') }}"
                           placeholder="Ex: 2024-2025"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('code') border-red-500 @enderror">
                    @error('code')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="libelle" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Libellé <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="libelle" id="libelle" required
                           value="{{ old('libelle', $anneeAcademique->libelle ?? '') }}"
                           placeholder="Ex: Année Universitaire 2024-2025"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('libelle') border-red-500 @enderror">
                    @error('libelle')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Dates --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="date_debut" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Date de début <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="date_debut" id="date_debut" required
                           value="{{ old('date_debut', isset($anneeAcademique) ? $anneeAcademique->date_debut?->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('date_debut') border-red-500 @enderror">
                    @error('date_debut')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="date_fin" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Date de fin <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="date_fin" id="date_fin" required
                           value="{{ old('date_fin', isset($anneeAcademique) ? $anneeAcademique->date_fin?->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('date_fin') border-red-500 @enderror">
                    @error('date_fin')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Statut Actif --}}
            <div class="flex items-center gap-3">
                <input type="checkbox" name="actif" id="actif" value="1"
                       {{ old('actif', $anneeAcademique->actif ?? false) ? 'checked' : '' }}
                       class="w-5 h-5 text-[#135bec] bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded focus:ring-[#135bec]">
                <label for="actif" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Définir comme année active
                </label>
            </div>

            {{-- Info Box --}}
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-amber-600 dark:text-amber-400">info</span>
                    <div class="text-sm text-amber-700 dark:text-amber-300">
                        <p class="font-medium">Important</p>
                        <ul class="mt-2 list-disc list-inside space-y-1">
                            <li>Si vous activez cette année, toutes les autres années seront désactivées</li>
                            <li>L'année active est utilisée par défaut pour les nouvelles inscriptions</li>
                            <li>Les statistiques du tableau de bord se basent sur l'année active</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('annees-academiques.index') }}" 
                   class="px-6 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                    Annuler
                </a>
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                    <span class="material-symbols-outlined">{{ isset($anneeAcademique) ? 'save' : 'add' }}</span>
                    {{ isset($anneeAcademique) ? 'Enregistrer' : 'Créer' }}
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
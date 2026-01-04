@extends('layouts.app')

@section('title', isset($semestre) ? 'Modifier Semestre' : 'Nouveau Semestre')

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Semestres', 'url' => route('semestres.index')],
        ['label' => isset($semestre) ? 'Modifier' : 'Nouveau', 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-card title="{{ isset($semestre) ? 'Modifier : ' . $semestre->nom : 'Nouveau Semestre' }}" icon="{{ isset($semestre) ? 'edit' : 'date_range' }}">
        <form action="{{ isset($semestre) ? route('semestres.update', $semestre) : route('semestres.store') }}" method="POST" class="space-y-6">
            @csrf
            @if(isset($semestre))
                @method('PUT')
            @endif
            
            {{-- Code et Nom --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="code" required
                           value="{{ old('code', $semestre->code ?? '') }}"
                           placeholder="Ex: S1"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('code') border-red-500 @enderror">
                    @error('code')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="nom" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Nom <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nom" id="nom" required
                           value="{{ old('nom', $semestre->nom ?? '') }}"
                           placeholder="Ex: Semestre 1"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('nom') border-red-500 @enderror">
                    @error('nom')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Année académique et Ordre --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="annee_academique_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Année Académique <span class="text-red-500">*</span>
                    </label>
                    <select name="annee_academique_id" id="annee_academique_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('annee_academique_id') border-red-500 @enderror">
                        <option value="">Sélectionner une année...</option>
                        @foreach($anneesAcademiques ?? [] as $annee)
                            <option value="{{ $annee->id }}" {{ old('annee_academique_id', $semestre->annee_academique_id ?? '') == $annee->id ? 'selected' : '' }}>
                                {{ $annee->libelle }}
                            </option>
                        @endforeach
                    </select>
                    @error('annee_academique_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="ordre" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Ordre <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="ordre" id="ordre" required min="1" max="6"
                           value="{{ old('ordre', $semestre->ordre ?? 1) }}"
                           placeholder="Ex: 1"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('ordre') border-red-500 @enderror">
                    @error('ordre')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">L'ordre détermine la position du semestre dans l'année</p>
                </div>
            </div>

            {{-- Dates --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="date_debut" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Date de début
                    </label>
                    <input type="date" name="date_debut" id="date_debut"
                           value="{{ old('date_debut', isset($semestre) && $semestre->date_debut ? $semestre->date_debut->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('date_debut') border-red-500 @enderror">
                    @error('date_debut')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="date_fin" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Date de fin
                    </label>
                    <input type="date" name="date_fin" id="date_fin"
                           value="{{ old('date_fin', isset($semestre) && $semestre->date_fin ? $semestre->date_fin->format('Y-m-d') : '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('date_fin') border-red-500 @enderror">
                    @error('date_fin')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Statut --}}
            <div class="flex items-center gap-3">
                <input type="checkbox" name="actif" id="actif" value="1" {{ old('actif', $semestre->actif ?? true) ? 'checked' : '' }}
                       class="w-5 h-5 text-[#135bec] bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded focus:ring-[#135bec]">
                <label for="actif" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Semestre actif
                </label>
            </div>

            {{-- Info --}}
            <div class="p-4 bg-blue-50 dark:bg-blue-900/30 rounded-lg border border-blue-200 dark:border-blue-800">
                <div class="flex gap-3">
                    <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">info</span>
                    <div class="text-sm text-blue-700 dark:text-blue-300">
                        <p class="font-medium mb-1">Information</p>
                        <p>Les semestres sont associés à une année académique et permettent d'organiser les modules et les évaluations.</p>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('semestres.index') }}" 
                   class="px-6 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                    Annuler
                </a>
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                    <span class="material-symbols-outlined">{{ isset($semestre) ? 'save' : 'add' }}</span>
                    {{ isset($semestre) ? 'Enregistrer les modifications' : 'Créer le Semestre' }}
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
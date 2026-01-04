@extends('layouts.app')

@section('title', 'Modifier Module')

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Modules', 'url' => route('modules.index')],
        ['label' => $module->nom, 'url' => route('modules.show', $module)],
        ['label' => 'Modifier', 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-card title="Modifier : {{ $module->nom }}" icon="edit">
        <form action="{{ route('modules.update', $module) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            
            {{-- Code et Nom --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="code" required
                           value="{{ old('code', $module->code) }}"
                           placeholder="Ex: INF301"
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
                           value="{{ old('nom', $module->nom) }}"
                           placeholder="Ex: Algorithmique Avancée"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('nom') border-red-500 @enderror">
                    @error('nom')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Filière et Semestre --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="filiere_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Filière <span class="text-red-500">*</span>
                    </label>
                    <select name="filiere_id" id="filiere_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('filiere_id') border-red-500 @enderror">
                        <option value="">Sélectionner une filière...</option>
                        @foreach($filieres ?? [] as $filiere)
                            <option value="{{ $filiere->id }}" {{ old('filiere_id', $module->filiere_id) == $filiere->id ? 'selected' : '' }}>
                                {{ $filiere->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('filiere_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="semestre_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Semestre <span class="text-red-500">*</span>
                    </label>
                    <select name="semestre_id" id="semestre_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('semestre_id') border-red-500 @enderror">
                        <option value="">Sélectionner un semestre...</option>
                        @foreach($semestres ?? [] as $semestre)
                            <option value="{{ $semestre->id }}" {{ old('semestre_id', $module->semestre_id) == $semestre->id ? 'selected' : '' }}>
                                {{ $semestre->nom }} ({{ $semestre->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('semestre_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Responsable et Coefficient --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="responsable_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Responsable
                    </label>
                    <select name="responsable_id" id="responsable_id"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('responsable_id') border-red-500 @enderror">
                        <option value="">Aucun responsable</option>
                        @foreach($enseignants ?? [] as $enseignant)
                            <option value="{{ $enseignant->id }}" {{ old('responsable_id', $module->responsable_id) == $enseignant->id ? 'selected' : '' }}>
                                {{ $enseignant->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('responsable_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="coefficient" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Coefficient
                    </label>
                    <input type="number" name="coefficient" id="coefficient" step="0.5" min="0.5" max="10"
                           value="{{ old('coefficient', $module->coefficient ?? 1) }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('coefficient') border-red-500 @enderror">
                    @error('coefficient')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Volume Horaire --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="volume_horaire" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Volume Horaire (heures)
                    </label>
                    <input type="number" name="volume_horaire" id="volume_horaire" min="1"
                           value="{{ old('volume_horaire', $module->volume_horaire) }}"
                           placeholder="Ex: 48"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('volume_horaire') border-red-500 @enderror">
                    @error('volume_horaire')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center">
                    <div class="flex items-center gap-3 mt-6">
                        <input type="checkbox" name="actif" id="actif" value="1" {{ old('actif', $module->actif ?? true) ? 'checked' : '' }}
                               class="w-5 h-5 text-[#135bec] bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded focus:ring-[#135bec]">
                        <label for="actif" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Module actif
                        </label>
                    </div>
                </div>
            </div>

            {{-- Description --}}
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Description
                </label>
                <textarea name="description" id="description" rows="3"
                          class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('description') border-red-500 @enderror"
                          placeholder="Description du module...">{{ old('description', $module->description) }}</textarea>
                @error('description')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('modules.index') }}" 
                   class="px-6 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                    Annuler
                </a>
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                    <span class="material-symbols-outlined">save</span>
                    Enregistrer les modifications
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
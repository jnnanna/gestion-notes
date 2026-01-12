@extends('layouts.app')

@section('title', 'Nouvelle Feuille de Notes')

@php
    $breadcrumbs = [
        ['label' => 'Feuilles de Notes', 'url' => route('feuilles-notes.index')],
        ['label' => 'Nouvelle', 'url' => null],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-card title="Créer une Feuille de Notes" icon="add_notes">
        <form action="{{ route('feuilles-notes.store') }}" method="POST" class="space-y-6">
            @csrf
            
            {{-- Module Selection --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="module_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Module <span class="text-red-500">*</span>
                    </label>
                    <select name="module_id" id="module_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('module_id') border-red-500 @enderror">
                        <option value="">Sélectionner un module...</option>
                        @foreach($modules ?? [] as $module)
                            <option value="{{ $module->id }}" {{ old('module_id') == $module->id ? 'selected' : '' }}>
                                {{ $module->code }} - {{ $module->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('module_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="annee_academique_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Année Académique <span class="text-red-500">*</span>
                    </label>
                    <select name="annee_academique_id" id="annee_academique_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('annee_academique_id') border-red-500 @enderror">
                        @foreach($annees ?? [] as $annee)
                            <option value="{{ $annee->id }}" {{ old('annee_academique_id', $anneeActive?->id) == $annee->id ? 'selected' : '' }}>
                                {{ $annee->libelle ?? $annee->code }} {{ $annee->actif ? '(Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('annee_academique_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Session & Semester --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="session" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Session <span class="text-red-500">*</span>
                    </label>
                    <select name="session" id="session" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('session') border-red-500 @enderror">
                        <option value="normale" {{ old('session') == 'normale' ? 'selected' : '' }}>Session Normale</option>
                        <option value="rattrapage" {{ old('session') == 'rattrapage' ? 'selected' : '' }}>Session de Rattrapage</option>
                        <option value="speciale" {{ old('session') == 'speciale' ? 'selected' : '' }}>Session Spéciale</option>
                    </select>
                    @error('session')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="semestre" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Semestre
                    </label>
                    <select name="semestre" id="semestre"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('semestre') border-red-500 @enderror">
                        <option value="">Auto (depuis le module)</option>
                        <option value="1" {{ old('semestre') == '1' ? 'selected' : '' }}>Semestre 1</option>
                        <option value="2" {{ old('semestre') == '2' ? 'selected' : '' }}>Semestre 2</option>
                    </select>
                    @error('semestre')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Description --}}
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Description (optionnel)
                </label>
                <textarea name="description" id="description" rows="3"
                          class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('description') border-red-500 @enderror"
                          placeholder="Notes complémentaires sur cette feuille de notes...">{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Info Box --}}
            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">info</span>
                    <div class="text-sm text-blue-700 dark:text-blue-300">
                        <p class="font-medium">À propos de la création d'une feuille de notes</p>
                        <ul class="mt-2 list-disc list-inside space-y-1">
                            <li>Les étudiants de la filière du module seront automatiquement ajoutés</li>
                            <li>Vous pourrez ensuite saisir les notes individuellement</li>
                            <li>La feuille devra être soumise pour validation avant publication</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('feuilles-notes.index') }}" 
                   class="px-6 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                    Annuler
                </a>
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                    <span class="material-symbols-outlined">add</span>
                    Créer la Feuille
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection

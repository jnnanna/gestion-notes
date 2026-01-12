@extends('layouts.app')

@section('title', 'Modifier Filière')

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Filières', 'url' => route('filieres.index')],
        ['label' => $filiere->nom, 'url' => route('filieres.show', $filiere)],
        ['label' => 'Modifier', 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-card title="Modifier : {{ $filiere->nom }}" icon="edit">
        <form action="{{ route('filieres.update', $filiere) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            
            {{-- Code et Nom --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="code" id="code" required
                           value="{{ old('code', $filiere->code) }}"
                           placeholder="Ex: INFO-L3"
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
                           value="{{ old('nom', $filiere->nom) }}"
                           placeholder="Ex: Licence Informatique 3ème année"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('nom') border-red-500 @enderror">
                    @error('nom')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Département et Responsable --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="departement_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Département <span class="text-red-500">*</span>
                    </label>
                    <select name="departement_id" id="departement_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('departement_id') border-red-500 @enderror">
                        <option value="">Sélectionner un département...</option>
                        @foreach($departements ?? [] as $departement)
                            <option value="{{ $departement->id }}" {{ old('departement_id', $filiere->departement_id) == $departement->id ? 'selected' : '' }}>
                                {{ $departement->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('departement_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="chef_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Responsable
                    </label>
                    <select name="chef_id" id="chef_id"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('chef_id') border-red-500 @enderror">
                        <option value="">Aucun responsable</option>
                        @foreach($chefs ?? [] as $chef)
                            <option value="{{ $chef->id }}" {{ old('chef_id', $filiere->chef_id) == $chef->id ? 'selected' : '' }}>
                                {{ $chef->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('chef_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Niveau et Statut --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="niveau" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Niveau
                    </label>
                    <select name="niveau" id="niveau"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('niveau') border-red-500 @enderror">
                        <option value="">Sélectionner un niveau...</option>
                        <option value="L1" {{ old('niveau', $filiere->niveau) == 'L1' ? 'selected' : '' }}>Licence 1 (L1)</option>
                        <option value="L2" {{ old('niveau', $filiere->niveau) == 'L2' ? 'selected' : '' }}>Licence 2 (L2)</option>
                        <option value="L3" {{ old('niveau', $filiere->niveau) == 'L3' ? 'selected' : '' }}>Licence 3 (L3)</option>
                        <option value="M1" {{ old('niveau', $filiere->niveau) == 'M1' ? 'selected' : '' }}>Master 1 (M1)</option>
                        <option value="M2" {{ old('niveau', $filiere->niveau) == 'M2' ? 'selected' : '' }}>Master 2 (M2)</option>
                    </select>
                    @error('niveau')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center">
                    <div class="flex items-center gap-3 mt-6">
                        <input type="checkbox" name="actif" id="actif" value="1" {{ old('actif', $filiere->actif ?? true) ? 'checked' : '' }}
                               class="w-5 h-5 text-[#135bec] bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded focus:ring-[#135bec]">
                        <label for="actif" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Filière active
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
                          placeholder="Description de la filière...">{{ old('description', $filiere->description) }}</textarea>
                @error('description')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('filieres.index') }}" 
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
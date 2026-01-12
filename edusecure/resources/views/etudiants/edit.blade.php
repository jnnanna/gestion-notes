@extends('layouts.app')

@section('title', 'Modifier Étudiant')

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Étudiants', 'url' => route('etudiants.index')],
        ['label' => $etudiant->nom . ' ' . $etudiant->prenom, 'url' => route('etudiants.show', $etudiant)],
        ['label' => 'Modifier', 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-card title="Modifier : {{ $etudiant->nom }} {{ $etudiant->prenom }}" icon="edit">
        <form action="{{ route('etudiants.update', $etudiant) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            
            {{-- Matricule et Filière --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="matricule" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Matricule <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="matricule" id="matricule" required
                           value="{{ old('matricule', $etudiant->matricule) }}"
                           placeholder="Ex: 2024ETU001"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('matricule') border-red-500 @enderror">
                    @error('matricule')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="filiere_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Filière <span class="text-red-500">*</span>
                    </label>
                    <select name="filiere_id" id="filiere_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('filiere_id') border-red-500 @enderror">
                        <option value="">Sélectionner une filière...</option>
                        @foreach($filieres ?? [] as $filiere)
                            <option value="{{ $filiere->id }}" {{ old('filiere_id', $etudiant->filiere_id) == $filiere->id ? 'selected' : '' }}>
                                {{ $filiere->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('filiere_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Nom et Prénom --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="nom" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Nom <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="nom" id="nom" required
                           value="{{ old('nom', $etudiant->nom) }}"
                           placeholder="Ex: DUPONT"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('nom') border-red-500 @enderror">
                    @error('nom')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="prenom" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Prénom <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="prenom" id="prenom" required
                           value="{{ old('prenom', $etudiant->prenom) }}"
                           placeholder="Ex: Jean"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('prenom') border-red-500 @enderror">
                    @error('prenom')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Email et Téléphone --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Email
                    </label>
                    <input type="email" name="email" id="email"
                           value="{{ old('email', $etudiant->email) }}"
                           placeholder="Ex: jean.dupont@univ.edu"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('email') border-red-500 @enderror">
                    @error('email')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="telephone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Téléphone
                    </label>
                    <input type="tel" name="telephone" id="telephone"
                           value="{{ old('telephone', $etudiant->telephone) }}"
                           placeholder="Ex: +242 06 xxx xxxx"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('telephone') border-red-500 @enderror">
                    @error('telephone')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Date de naissance et Sexe --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="date_naissance" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Date de naissance
                    </label>
                    <input type="date" name="date_naissance" id="date_naissance"
                           value="{{ old('date_naissance', $etudiant->date_naissance?->format('Y-m-d')) }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('date_naissance') border-red-500 @enderror">
                    @error('date_naissance')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="sexe" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Sexe
                    </label>
                    <select name="sexe" id="sexe"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('sexe') border-red-500 @enderror">
                        <option value="">Sélectionner...</option>
                        <option value="M" {{ old('sexe', $etudiant->sexe) == 'M' ? 'selected' : '' }}>Masculin</option>
                        <option value="F" {{ old('sexe', $etudiant->sexe) == 'F' ? 'selected' : '' }}>Féminin</option>
                    </select>
                    @error('sexe')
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
                        <option value="L1" {{ old('niveau', $etudiant->niveau) == 'L1' ? 'selected' : '' }}>Licence 1 (L1)</option>
                        <option value="L2" {{ old('niveau', $etudiant->niveau) == 'L2' ? 'selected' : '' }}>Licence 2 (L2)</option>
                        <option value="L3" {{ old('niveau', $etudiant->niveau) == 'L3' ? 'selected' : '' }}>Licence 3 (L3)</option>
                        <option value="M1" {{ old('niveau', $etudiant->niveau) == 'M1' ? 'selected' : '' }}>Master 1 (M1)</option>
                        <option value="M2" {{ old('niveau', $etudiant->niveau) == 'M2' ? 'selected' : '' }}>Master 2 (M2)</option>
                    </select>
                    @error('niveau')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center">
                    <div class="flex items-center gap-3 mt-6">
                        <input type="checkbox" name="actif" id="actif" value="1" {{ old('actif', $etudiant->actif ?? true) ? 'checked' : '' }}
                               class="w-5 h-5 text-[#135bec] bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded focus:ring-[#135bec]">
                        <label for="actif" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Étudiant actif
                        </label>
                    </div>
                </div>
            </div>

            {{-- Adresse --}}
            <div>
                <label for="adresse" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Adresse
                </label>
                <textarea name="adresse" id="adresse" rows="2"
                          class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('adresse') border-red-500 @enderror"
                          placeholder="Adresse de l'étudiant...">{{ old('adresse', $etudiant->adresse) }}</textarea>
                @error('adresse')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('etudiants.index') }}" 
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
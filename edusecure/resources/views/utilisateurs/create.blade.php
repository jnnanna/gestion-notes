@extends('layouts.app')

@section('title', 'Nouvel Utilisateur')

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Utilisateurs', 'url' => route('utilisateurs.index')],
        ['label' => 'Nouveau', 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <x-card title="Nouvel Utilisateur" icon="person_add">
        <form action="{{ route('utilisateurs.store') }}" method="POST" class="space-y-6">
            @csrf
            
            {{-- Nom et Email --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Nom complet <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" required
                           value="{{ old('name') }}"
                           placeholder="Ex: Jean Dupont"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('name') border-red-500 @enderror">
                    @error('name')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Email <span class="text-red-500">*</span>
                    </label>
                    <input type="email" name="email" id="email" required
                           value="{{ old('email') }}"
                           placeholder="Ex: jean.dupont@univ.edu"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('email') border-red-500 @enderror">
                    @error('email')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Mot de passe --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Mot de passe <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password" id="password" required minlength="8"
                           placeholder="Minimum 8 caractères"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('password') border-red-500 @enderror">
                    @error('password')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Confirmer le mot de passe <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8"
                           placeholder="Répétez le mot de passe"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                </div>
            </div>

            {{-- Rôle --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Rôle <span class="text-red-500">*</span>
                    </label>
                    <select name="role" id="role" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent @error('role') border-red-500 @enderror">
                        <option value="">Sélectionner un rôle...</option>
                        @foreach($roles ?? [] as $role)
                            <option value="{{ $role->name }}" {{ old('role') == $role->name ? 'selected' : '' }}>
                                {{ ucfirst($role->name) }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center">
                    <div class="flex items-center gap-3 mt-6">
                        <input type="checkbox" name="email_verified" id="email_verified" value="1" checked
                               class="w-5 h-5 text-[#135bec] bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded focus:ring-[#135bec]">
                        <label for="email_verified" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Email vérifié
                        </label>
                    </div>
                </div>
            </div>

            {{-- Info --}}
            <div class="p-4 bg-blue-50 dark:bg-blue-900/30 rounded-lg border border-blue-200 dark:border-blue-800">
                <div class="flex gap-3">
                    <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">info</span>
                    <div class="text-sm text-blue-700 dark:text-blue-300">
                        <p class="font-medium mb-1">Information</p>
                        <p>L'utilisateur recevra un email de bienvenue avec ses identifiants de connexion s'il a un email valide.</p>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('utilisateurs.index') }}" 
                   class="px-6 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                    Annuler
                </a>
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                    <span class="material-symbols-outlined">person_add</span>
                    Créer l'Utilisateur
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
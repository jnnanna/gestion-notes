@extends('layouts.app')

@section('title', 'Semestre : ' . $semestre->nom)

@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Semestres', 'url' => route('semestres.index')],
        ['label' => $semestre->nom, 'url' => ''],
    ];
@endphp

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    {{-- Header avec actions --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('semestres.index') }}" 
               class="size-10 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-center text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-800 transition">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-3">
                    {{ $semestre->nom }}
                    @if($semestre->actif)
                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                            Actif
                        </span>
                    @else
                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                            Inactif
                        </span>
                    @endif
                </h1>
                <p class="text-gray-500 dark:text-gray-400">Code : {{ $semestre->code }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('semestres.edit', $semestre) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <span class="material-symbols-outlined text-lg">edit</span>
                Modifier
            </a>
            @if(!$semestre->actif)
                <form action="{{ route('semestres.activer', $semestre) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" 
                            class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                        <span class="material-symbols-outlined text-lg">check_circle</span>
                        Activer
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Statistiques --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <x-card class="!p-4">
            <div class="flex items-center gap-3">
                <div class="size-12 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl text-blue-600 dark:text-blue-400">view_module</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $semestre->modules_count ?? $semestre->modules->count() }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Modules</p>
                </div>
            </div>
        </x-card>

        <x-card class="!p-4">
            <div class="flex items-center gap-3">
                <div class="size-12 rounded-xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl text-green-600 dark:text-green-400">description</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $semestre->feuilles_notes_count ?? 0 }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Feuilles de notes</p>
                </div>
            </div>
        </x-card>

        <x-card class="!p-4">
            <div class="flex items-center gap-3">
                <div class="size-12 rounded-xl bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl text-purple-600 dark:text-purple-400">calendar_month</span>
                </div>
                <div>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $semestre->date_debut?->format('d/m/Y') ?? '-' }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Date début</p>
                </div>
            </div>
        </x-card>

        <x-card class="!p-4">
            <div class="flex items-center gap-3">
                <div class="size-12 rounded-xl bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl text-orange-600 dark:text-orange-400">event</span>
                </div>
                <div>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $semestre->date_fin?->format('d/m/Y') ?? '-' }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Date fin</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Informations détaillées --}}
    <x-card title="Informations" icon="info">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-4">
                <div class="flex justify-between py-3 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-500 dark:text-gray-400">Code</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $semestre->code }}</span>
                </div>
                <div class="flex justify-between py-3 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-500 dark:text-gray-400">Nom</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $semestre->nom }}</span>
                </div>
                <div class="flex justify-between py-3 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-500 dark:text-gray-400">Ordre</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $semestre->ordre }}</span>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex justify-between py-3 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-500 dark:text-gray-400">Année académique</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $semestre->anneeAcademique?->libelle ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-3 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-500 dark:text-gray-400">Statut</span>
                    @if($semestre->actif)
                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Actif</span>
                    @else
                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">Inactif</span>
                    @endif
                </div>
                <div class="flex justify-between py-3 border-b border-gray-100 dark:border-gray-700">
                    <span class="text-gray-500 dark:text-gray-400">Créé le</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $semestre->created_at->format('d/m/Y à H:i') }}</span>
                </div>
            </div>
        </div>
    </x-card>

    {{-- Liste des modules --}}
    <x-card title="Modules du semestre" icon="view_module">
        @if($semestre->modules->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 text-sm font-medium text-gray-500 dark:text-gray-400">Code</th>
                            <th class="text-left py-3 px-4 text-sm font-medium text-gray-500 dark:text-gray-400">Nom</th>
                            <th class="text-left py-3 px-4 text-sm font-medium text-gray-500 dark:text-gray-400">Filière</th>
                            <th class="text-left py-3 px-4 text-sm font-medium text-gray-500 dark:text-gray-400">Coefficient</th>
                            <th class="text-left py-3 px-4 text-sm font-medium text-gray-500 dark:text-gray-400">Statut</th>
                            <th class="text-right py-3 px-4 text-sm font-medium text-gray-500 dark:text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($semestre->modules as $module)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="py-3 px-4">
                                    <span class="font-mono text-sm text-gray-600 dark:text-gray-400">{{ $module->code }}</span>
                                </td>
                                <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">{{ $module->nom }}</td>
                                <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ $module->filiere?->nom ?? '-' }}</td>
                                <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ $module->coefficient ?? 1 }}</td>
                                <td class="py-3 px-4">
                                    @if($module->actif)
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Actif</span>
                                    @else
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">Inactif</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('modules.show', $module) }}" class="text-[#135bec] hover:underline text-sm">
                                        Voir
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600">view_module</span>
                <p class="mt-4 text-gray-500 dark:text-gray-400">Aucun module dans ce semestre</p>
                <a href="{{ route('modules.create') }}" class="inline-flex items-center gap-2 mt-4 text-[#135bec] hover:underline">
                    <span class="material-symbols-outlined text-lg">add</span>
                    Ajouter un module
                </a>
            </div>
        @endif
    </x-card>

    {{-- Zone de danger --}}
    <x-card title="Zone de danger" icon="warning" class="border-red-200 dark:border-red-800">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <p class="font-medium text-gray-900 dark:text-white">Supprimer ce semestre</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">Cette action est irréversible et supprimera toutes les données associées.</p>
            </div>
            <form action="{{ route('semestres.destroy', $semestre) }}" method="POST" 
                  onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce semestre ?')">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors"
                        {{ $semestre->modules->count() > 0 ? 'disabled' : '' }}>
                    <span class="material-symbols-outlined text-lg">delete</span>
                    Supprimer
                </button>
            </form>
        </div>
        @if($semestre->modules->count() > 0)
            <p class="mt-4 text-sm text-red-600 dark:text-red-400">
                <span class="material-symbols-outlined text-sm align-middle">info</span>
                Ce semestre ne peut pas être supprimé car il contient des modules.
            </p>
        @endif
    </x-card>
</div>
@endsection

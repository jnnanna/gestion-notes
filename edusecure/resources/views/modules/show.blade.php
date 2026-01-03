@extends('layouts.app')

@section('title', 'Module - ' . $module->nom)

@php
    $breadcrumbs = [
        ['label' => 'Modules', 'url' => route('modules.index')],
        ['label' => $module->code, 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $module->nom }}</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $module->code }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('modules.notes', $module) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">assignment</span>
                Notes
            </a>
            <a href="{{ route('modules.statistiques', $module) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">bar_chart</span>
                Statistiques
            </a>
            <a href="{{ route('modules.edit', $module) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">edit</span>
                Modifier
            </a>
        </div>
    </div>

    {{-- Info Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl text-blue-500">school</span>
                <span class="text-3xl font-bold text-gray-900 dark:text-white">{{ $module->credits ?? 0 }}</span>
            </div>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Crédits</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl text-green-500">groups</span>
                <span class="text-3xl font-bold text-gray-900 dark:text-white">{{ $module->etudiants_count ?? $module->etudiants()->count() }}</span>
            </div>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Étudiants</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl text-purple-500">schedule</span>
                <span class="text-3xl font-bold text-gray-900 dark:text-white">{{ $module->volume_horaire ?? 0 }}h</span>
            </div>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Volume Horaire</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 border border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl text-yellow-500">description</span>
                <span class="text-3xl font-bold text-gray-900 dark:text-white">{{ $module->feuilles_notes_count ?? $module->feuillesNotes()->count() }}</span>
            </div>
            <p class="mt-2 text-gray-600 dark:text-gray-400">Feuilles Notes</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Module Details --}}
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Informations du Module" icon="info">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Code</label>
                        <p class="text-gray-900 dark:text-white font-medium">{{ $module->code }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Nom</label>
                        <p class="text-gray-900 dark:text-white font-medium">{{ $module->nom }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Filière</label>
                        <a href="{{ route('filieres.show', $module->filiere) }}" class="text-[#135bec] hover:underline">
                            {{ $module->filiere?->nom ?? 'N/A' }}
                        </a>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Semestre</label>
                        <p class="text-gray-900 dark:text-white">{{ $module->semestre?->nom ?? 'N/A' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Enseignant Responsable</label>
                        <p class="text-gray-900 dark:text-white">{{ $module->enseignantResponsable?->name ?? 'Non assigné' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Type</label>
                        <span class="px-3 py-1 rounded-full text-sm font-medium {{ $module->est_obligatoire ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                            {{ $module->est_obligatoire ? 'Obligatoire' : 'Optionnel' }}
                        </span>
                    </div>
                </div>
                @if($module->description)
                    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Description</label>
                        <p class="text-gray-700 dark:text-gray-300">{{ $module->description }}</p>
                    </div>
                @endif
            </x-card>

            {{-- Feuilles de Notes Récentes --}}
            <x-card title="Feuilles de Notes Récentes" icon="assignment">
                @if($feuillesNotes && $feuillesNotes->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Session</th>
                                    <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Enseignant</th>
                                    <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Statut</th>
                                    <th class="text-right py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($feuillesNotes as $feuille)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="py-3 px-4">
                                        <span class="font-medium text-gray-900 dark:text-white">{{ $feuille->session ?? 'Normale' }}</span>
                                        <p class="text-xs text-gray-500">{{ $feuille->anneeAcademique?->libelle ?? 'N/A' }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                        {{ $feuille->enseignant?->name ?? 'N/A' }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @php
                                            $statutColors = [
                                                'brouillon' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                                'soumis' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                                'valide' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                                'rejete' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                                'verrouille' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
                                            ];
                                            $colorClass = $statutColors[$feuille->statut?->value ?? 'brouillon'] ?? $statutColors['brouillon'];
                                        @endphp
                                        <span class="px-3 py-1 rounded-full text-xs font-medium {{ $colorClass }}">
                                            {{ ucfirst($feuille->statut?->value ?? 'brouillon') }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <a href="{{ route('feuilles-notes.show', $feuille) }}" class="text-[#135bec] hover:underline text-sm">
                                            Voir
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-gray-500 py-8">Aucune feuille de notes</p>
                @endif
            </x-card>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            {{-- Coefficients --}}
            <x-card title="Coefficients" icon="calculate">
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                        <span class="text-gray-600 dark:text-gray-400">Examen</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $module->coefficient_examen ?? 0.6 }}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                        <span class="text-gray-600 dark:text-gray-400">CC</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $module->coefficient_cc ?? 0.2 }}</span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                        <span class="text-gray-600 dark:text-gray-400">TP</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $module->coefficient_tp ?? 0.2 }}</span>
                    </div>
                </div>
            </x-card>

            {{-- Statistiques Rapides --}}
            @if(!empty($stats))
            <x-card title="Statistiques" icon="bar_chart">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Moyenne générale</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ number_format($stats['moyenne'] ?? 0, 2) }}/20</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Taux de réussite</span>
                        <span class="font-bold {{ ($stats['taux_reussite'] ?? 0) >= 50 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format($stats['taux_reussite'] ?? 0, 1) }}%
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Note la plus haute</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $stats['max'] ?? 'N/A' }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Note la plus basse</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $stats['min'] ?? 'N/A' }}</span>
                    </div>
                </div>
            </x-card>
            @endif

            {{-- Actions --}}
            <x-card title="Actions" icon="bolt">
                <div class="space-y-2">
                    <a href="{{ route('feuilles-notes.create', ['module_id' => $module->id]) }}" 
                       class="w-full flex items-center gap-2 px-4 py-2 text-[#135bec] hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                        <span class="material-symbols-outlined">add</span>
                        Nouvelle feuille de notes
                    </a>
                    <a href="{{ route('modules.notes', $module) }}" 
                       class="w-full flex items-center gap-2 px-4 py-2 text-green-600 hover:bg-green-50 dark:hover:bg-green-900/20 rounded-lg transition-colors">
                        <span class="material-symbols-outlined">assignment</span>
                        Consulter toutes les notes
                    </a>
                    <form action="{{ route('modules.destroy', $module) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                class="w-full flex items-center gap-2 px-4 py-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors"
                                onclick="return confirm('Supprimer ce module ?')">
                            <span class="material-symbols-outlined">delete</span>
                            Supprimer le module
                        </button>
                    </form>
                </div>
            </x-card>
        </div>
    </div>
</div>
@endsection

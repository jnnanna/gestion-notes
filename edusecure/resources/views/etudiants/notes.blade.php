@extends('layouts.app')

@section('title', 'Notes de ' . $etudiant->nom . ' ' . $etudiant->prenom)

@php
    $breadcrumbs = [
        ['label' => 'Étudiants', 'url' => route('etudiants.index')],
        ['label' => $etudiant->nom . ' ' . $etudiant->prenom, 'url' => route('etudiants.show', $etudiant)],
        ['label' => 'Notes', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Notes de l'étudiant</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $etudiant->nom }} {{ $etudiant->prenom }} - {{ $etudiant->matricule }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('etudiants.releve', $etudiant) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">description</span>
                Voir le Relevé
            </a>
            <a href="{{ route('etudiants.show', $etudiant) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                Retour
            </a>
        </div>
    </div>

    {{-- Summary Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">calculate</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['moyenne'] ?? '-' }}/20</p>
                    <p class="text-xs text-gray-500">Moyenne Générale</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-green-600 dark:text-green-400">check_circle</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['credits_valides'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500">Crédits Validés</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-purple-600 dark:text-purple-400">menu_book</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['nb_modules'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500">Modules</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center">
                    <span class="material-symbols-outlined text-orange-600 dark:text-orange-400">leaderboard</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['rang'] ?? '-' }}</p>
                    <p class="text-xs text-gray-500">Rang</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Notes Table --}}
    <x-card title="Détail des Notes" icon="grading">
        @if($notes->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Module</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Semestre</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Session</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Note/20</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Statut</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($notes as $note)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-3 px-4">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $note->feuilleNote->module?->nom ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ $note->feuilleNote->module?->code ?? '' }}</div>
                            </td>
                            <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">
                                S{{ $note->feuilleNote->semestre ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $note->feuilleNote->session === 'rattrapage' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-800' }} dark:bg-gray-700 dark:text-gray-300">
                                    {{ ucfirst($note->feuilleNote->session ?? 'Normale') }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="text-lg font-bold {{ $note->note >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ number_format($note->note, 2) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($note->note >= 10)
                                    <span class="inline-flex items-center gap-1 text-green-600">
                                        <span class="material-symbols-outlined text-sm">check_circle</span>
                                        Validé
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-red-600">
                                        <span class="material-symbols-outlined text-sm">cancel</span>
                                        Non validé
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $note->created_at?->format('d/m/Y') ?? 'N/A' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600">edit_note</span>
                <p class="mt-4 text-gray-500 dark:text-gray-400">Aucune note enregistrée</p>
            </div>
        @endif
    </x-card>
</div>
@endsection

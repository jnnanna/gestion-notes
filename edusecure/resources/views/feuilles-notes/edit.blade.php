@extends('layouts.app')

@section('title', 'Modifier la Feuille de Notes')

@php
    $breadcrumbs = [
        ['label' => 'Feuilles de Notes', 'url' => route('feuilles-notes.index')],
        ['label' => $feuilleNote->module?->code ?? 'Feuille', 'url' => route('feuilles-notes.show', $feuilleNote)],
        ['label' => 'Modifier', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Modifier les Notes</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">
                {{ $feuilleNote->module?->nom ?? 'Module inconnu' }} - 
                {{ $feuilleNote->anneeAcademique?->annee ?? 'N/A' }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('feuilles-notes.show', $feuilleNote) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
                <span class="material-symbols-outlined">visibility</span>
                Voir
            </a>
        </div>
    </div>

    {{-- Info Card --}}
    <div class="bg-gradient-to-r from-[#135bec] to-[#0f4bc4] rounded-xl p-6 text-white">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="text-center">
                <p class="text-3xl font-bold">{{ $feuilleNote->notes->count() }}</p>
                <p class="text-sm opacity-80">Étudiants</p>
            </div>
            <div class="text-center border-l border-white/20">
                <p class="text-3xl font-bold">{{ $stats['moyenne'] ?? '-' }}</p>
                <p class="text-sm opacity-80">Moyenne</p>
            </div>
            <div class="text-center border-l border-white/20">
                <p class="text-3xl font-bold">{{ $stats['taux_reussite'] ?? 0 }}%</p>
                <p class="text-sm opacity-80">Réussite</p>
            </div>
            <div class="text-center border-l border-white/20">
                <p class="text-3xl font-bold">{{ ucfirst($feuilleNote->session ?? 'Normale') }}</p>
                <p class="text-sm opacity-80">Session</p>
            </div>
        </div>
    </div>

    {{-- Notes Form --}}
    <x-card title="Saisie des Notes" icon="edit_note">
        <form action="{{ route('feuilles-notes.update', $feuilleNote) }}" method="POST" id="notesForm">
            @csrf
            @method('PUT')

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Matricule</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Nom & Prénom</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm" style="width: 120px;">Note /20</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm" style="width: 80px;">Absent</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Observation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($feuilleNote->notes as $note)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50" 
                            x-data="{ absent: {{ $note->absence ? 'true' : 'false' }} }">
                            <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">
                                {{ $note->etudiant?->matricule ?? 'N/A' }}
                                <input type="hidden" name="notes[{{ $note->id }}][id]" value="{{ $note->id }}">
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $note->etudiant?->nom ?? '' }} {{ $note->etudiant?->prenom ?? '' }}
                            </td>
                            <td class="py-3 px-4">
                                <input type="number" 
                                       name="notes[{{ $note->id }}][note]" 
                                       value="{{ old("notes.{$note->id}.note", $note->note) }}"
                                       min="0" 
                                       max="20" 
                                       step="0.25"
                                       x-bind:disabled="absent"
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-center font-bold text-lg focus:ring-2 focus:ring-[#135bec] focus:border-transparent disabled:bg-gray-100 disabled:text-gray-400 @error("notes.{$note->id}.note") border-red-500 @enderror">
                            </td>
                            <td class="py-3 px-4 text-center">
                                <input type="checkbox" 
                                       name="notes[{{ $note->id }}][absence]" 
                                       value="1"
                                       x-model="absent"
                                       {{ old("notes.{$note->id}.absence", $note->absence) ? 'checked' : '' }}
                                       class="w-5 h-5 rounded border-gray-300 text-[#135bec] focus:ring-[#135bec]">
                            </td>
                            <td class="py-3 px-4">
                                <input type="text" 
                                       name="notes[{{ $note->id }}][observation]" 
                                       value="{{ old("notes.{$note->id}.observation", $note->observation) }}"
                                       placeholder="Observation..."
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-sm focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-between mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    <span class="font-medium">{{ $feuilleNote->notes->count() }}</span> étudiant(s)
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('feuilles-notes.show', $feuilleNote) }}" 
                       class="px-6 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                        Annuler
                    </a>
                    <button type="submit" 
                            class="inline-flex items-center gap-2 px-6 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                        <span class="material-symbols-outlined">save</span>
                        Enregistrer
                    </button>
                </div>
            </div>
        </form>
    </x-card>

    {{-- Quick Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <span class="material-symbols-outlined text-3xl text-green-600">arrow_upward</span>
            <p class="text-xl font-bold text-gray-900 dark:text-white mt-2">{{ $stats['note_max'] ?? '-' }}</p>
            <p class="text-xs text-gray-500">Note Max</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <span class="material-symbols-outlined text-3xl text-red-600">arrow_downward</span>
            <p class="text-xl font-bold text-gray-900 dark:text-white mt-2">{{ $stats['note_min'] ?? '-' }}</p>
            <p class="text-xs text-gray-500">Note Min</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <span class="material-symbols-outlined text-3xl text-blue-600">functions</span>
            <p class="text-xl font-bold text-gray-900 dark:text-white mt-2">{{ $stats['mediane'] ?? '-' }}</p>
            <p class="text-xs text-gray-500">Médiane</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 text-center">
            <span class="material-symbols-outlined text-3xl text-purple-600">straighten</span>
            <p class="text-xl font-bold text-gray-900 dark:text-white mt-2">{{ $stats['ecart_type'] ?? '-' }}</p>
            <p class="text-xs text-gray-500">Écart-type</p>
        </div>
    </div>
</div>
@endsection

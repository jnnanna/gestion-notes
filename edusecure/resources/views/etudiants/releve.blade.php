@extends('layouts.app')

@section('title', 'Relevé de Notes - ' . $etudiant->nom . ' ' . $etudiant->prenom)

@php
    $breadcrumbs = [
        ['label' => 'Étudiants', 'url' => route('etudiants.index')],
        ['label' => $etudiant->nom . ' ' . $etudiant->prenom, 'url' => route('etudiants.show', $etudiant)],
        ['label' => 'Relevé de Notes', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Relevé de Notes</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $etudiant->nom }} {{ $etudiant->prenom }} - {{ $etudiant->matricule }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('exportation.generer') }}?type=releve&etudiant={{ $etudiant->id }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">download</span>
                Télécharger PDF
            </a>
            <a href="{{ route('etudiants.show', $etudiant) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                Retour
            </a>
        </div>
    </div>

    {{-- Student Info Card --}}
    <div class="bg-gradient-to-r from-[#135bec] to-[#0f4bc4] rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-full bg-white/20 flex items-center justify-center">
                    @if($etudiant->photo)
                        <img src="{{ Storage::url($etudiant->photo) }}" alt="{{ $etudiant->nom }}" class="w-full h-full rounded-full object-cover">
                    @else
                        <span class="text-2xl font-bold">{{ substr($etudiant->prenom, 0, 1) }}{{ substr($etudiant->nom, 0, 1) }}</span>
                    @endif
                </div>
                <div>
                    <h3 class="text-xl font-bold">{{ $etudiant->nom }} {{ $etudiant->prenom }}</h3>
                    <p class="opacity-80">{{ $etudiant->matricule }}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center px-4">
                    <p class="text-3xl font-bold">{{ $moyenne_generale }}</p>
                    <p class="text-sm opacity-80">Moyenne</p>
                </div>
                <div class="text-center px-4 border-l border-white/20">
                    <p class="text-3xl font-bold">{{ $credits_valides }}</p>
                    <p class="text-sm opacity-80">Crédits</p>
                </div>
                <div class="text-center px-4 border-l border-white/20">
                    <p class="text-3xl font-bold">{{ $rang['position'] ?? '-' }}/{{ $rang['total'] ?? '-' }}</p>
                    <p class="text-sm opacity-80">Rang</p>
                </div>
                <div class="text-center px-4 border-l border-white/20">
                    <p class="text-xl font-bold">{{ $mention }}</p>
                    <p class="text-sm opacity-80">Mention</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Notes by Semester --}}
    @foreach($notes_par_semestre as $semestre => $notes)
    <x-card title="Semestre {{ $semestre }}" icon="calendar_month">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Code</th>
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Module</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Coefficient</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Crédits</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Note/20</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($notes as $note)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">
                            {{ $note->feuilleNote->module?->code ?? 'N/A' }}
                        </td>
                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                            {{ $note->feuilleNote->module?->nom ?? 'N/A' }}
                        </td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">
                            {{ $note->feuilleNote->module?->coefficient ?? 1 }}
                        </td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">
                            {{ $note->feuilleNote->module?->credits ?? 0 }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="text-lg font-bold {{ $note->note >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($note->note, 2) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($note->note >= 10)
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                    <span class="material-symbols-outlined text-sm">check_circle</span>
                                    Validé
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                    <span class="material-symbols-outlined text-sm">cancel</span>
                                    Non validé
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @php
                        $moyenneSemestre = $notes->avg('note');
                        $creditsSemestre = $notes->filter(fn($n) => $n->note >= 10)->sum(fn($n) => $n->feuilleNote->module?->credits ?? 0);
                    @endphp
                    <tr class="bg-gray-50 dark:bg-gray-800/50 font-medium">
                        <td colspan="4" class="py-3 px-4 text-right text-gray-700 dark:text-gray-300">
                            Moyenne du Semestre :
                        </td>
                        <td class="py-3 px-4 text-center {{ $moyenneSemestre >= 10 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format($moyenneSemestre, 2) }}
                        </td>
                        <td class="py-3 px-4 text-center text-gray-700 dark:text-gray-300">
                            {{ $creditsSemestre }} crédits
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>
    @endforeach

    @if(empty($notes_par_semestre) || count($notes_par_semestre) === 0)
        <x-card>
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600">school</span>
                <p class="mt-4 text-gray-500 dark:text-gray-400">Aucune note enregistrée pour cet étudiant</p>
            </div>
        </x-card>
    @endif
</div>
@endsection

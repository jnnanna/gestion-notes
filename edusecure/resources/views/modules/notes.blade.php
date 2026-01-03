@extends('layouts.app')

@section('title', 'Notes - ' . $module->code)

@php
    $breadcrumbs = [
        ['label' => 'Modules', 'url' => route('modules.index')],
        ['label' => $module->code, 'url' => route('modules.show', $module)],
        ['label' => 'Notes', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Notes - {{ $module->nom }}</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $module->code }} | {{ $module->filiere?->nom ?? 'N/A' }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('modules.statistiques', $module) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">bar_chart</span>
                Statistiques
            </a>
            <a href="{{ route('modules.show', $module) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                Retour
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <x-card>
        <form method="GET" action="{{ route('modules.notes', $module) }}" class="flex flex-wrap gap-4">
            <div class="flex-1 min-w-[200px]">
                <x-input 
                    type="text" 
                    name="search" 
                    placeholder="Rechercher un étudiant..." 
                    value="{{ request('search') }}"
                    icon="search"
                />
            </div>
            <div class="w-48">
                <x-select name="session" id="session">
                    <option value="">Toutes les sessions</option>
                    <option value="normale" {{ request('session') === 'normale' ? 'selected' : '' }}>Session Normale</option>
                    <option value="rattrapage" {{ request('session') === 'rattrapage' ? 'selected' : '' }}>Rattrapage</option>
                </x-select>
            </div>
            <div class="w-48">
                <x-select name="annee" id="annee">
                    <option value="">Toutes les années</option>
                    @foreach($annees ?? [] as $annee)
                        <option value="{{ $annee->id }}" {{ request('annee') == $annee->id ? 'selected' : '' }}>
                            {{ $annee->libelle }}
                        </option>
                    @endforeach
                </x-select>
            </div>
            <button type="submit" class="px-6 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                Filtrer
            </button>
        </form>
    </x-card>

    {{-- Notes Table --}}
    <x-card title="Liste des Notes" icon="assignment">
        @if($notes && $notes->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Étudiant</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Matricule</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">CC</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">TP</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Examen</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Moyenne</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Décision</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Session</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($notes as $note)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-[#135bec] flex items-center justify-center text-white text-sm font-bold">
                                        {{ strtoupper(substr($note->etudiant?->nom ?? 'E', 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $note->etudiant?->nom_complet ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">
                                {{ $note->etudiant?->matricule ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-4 text-center font-medium {{ ($note->note_cc ?? 0) >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $note->note_cc !== null ? number_format($note->note_cc, 2) : '-' }}
                            </td>
                            <td class="py-3 px-4 text-center font-medium {{ ($note->note_tp ?? 0) >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $note->note_tp !== null ? number_format($note->note_tp, 2) : '-' }}
                            </td>
                            <td class="py-3 px-4 text-center font-medium {{ ($note->note_examen ?? 0) >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $note->note_examen !== null ? number_format($note->note_examen, 2) : '-' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-bold {{ ($note->moyenne ?? 0) >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $note->moyenne !== null ? number_format($note->moyenne, 2) : '-' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($note->moyenne !== null)
                                    @if($note->moyenne >= 10)
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                            Validé
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                            Non Validé
                                        </span>
                                    @endif
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $note->feuilleNote?->session ?? 'Normale' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-6">
                {{ $notes->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600">assignment</span>
                <p class="mt-4 text-gray-500 dark:text-gray-400">Aucune note trouvée pour ce module</p>
            </div>
        @endif
    </x-card>

    {{-- Summary Stats --}}
    @if($notes && $notes->count() > 0)
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-200 dark:border-gray-700 text-center">
            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total'] ?? $notes->count() }}</p>
            <p class="text-sm text-gray-500">Total Notes</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-200 dark:border-gray-700 text-center">
            <p class="text-2xl font-bold text-green-600">{{ $stats['valides'] ?? $notes->where('moyenne', '>=', 10)->count() }}</p>
            <p class="text-sm text-gray-500">Validés</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-200 dark:border-gray-700 text-center">
            <p class="text-2xl font-bold text-red-600">{{ $stats['non_valides'] ?? $notes->where('moyenne', '<', 10)->count() }}</p>
            <p class="text-sm text-gray-500">Non Validés</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-200 dark:border-gray-700 text-center">
            <p class="text-2xl font-bold text-[#135bec]">{{ number_format($stats['moyenne_generale'] ?? $notes->avg('moyenne') ?? 0, 2) }}</p>
            <p class="text-sm text-gray-500">Moyenne Générale</p>
        </div>
    </div>
    @endif
</div>
@endsection

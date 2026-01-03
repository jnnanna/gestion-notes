@extends('layouts.app')

@section('title', 'Rapport des Moyennes')

@php
    $breadcrumbs = [
        ['label' => 'Rapports', 'url' => route('rapports.index')],
        ['label' => 'Moyennes', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6" x-data="{ filterOpen: false }">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Rapport des Moyennes</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Analyse détaillée des moyennes par filière et module</p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="filterOpen = !filterOpen" 
                    class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
                <span class="material-symbols-outlined">filter_list</span>
                Filtres
            </button>
            <a href="{{ route('exportation.generer') }}?type=moyennes" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">download</span>
                Exporter
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <div x-show="filterOpen" x-collapse class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <form action="{{ route('rapports.moyennes') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Année</label>
                <select name="annee" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800">
                    <option value="">Toutes</option>
                    @foreach($annees ?? [] as $annee)
                        <option value="{{ $annee->id }}">{{ $annee->annee }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Département</label>
                <select name="departement" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800">
                    <option value="">Tous</option>
                    @foreach($departements ?? [] as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Filière</label>
                <select name="filiere" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800">
                    <option value="">Toutes</option>
                    @foreach($filieres ?? [] as $filiere)
                        <option value="{{ $filiere->id }}">{{ $filiere->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg">
                    Appliquer
                </button>
            </div>
        </form>
    </div>

    {{-- Global Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">analytics</span>
                <span class="text-3xl font-bold">{{ $stats['moyenne_generale'] ?? '13.5' }}</span>
            </div>
            <p class="mt-2 opacity-80">Moyenne Générale</p>
        </div>
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">arrow_upward</span>
                <span class="text-3xl font-bold">{{ $stats['note_max'] ?? '19.5' }}</span>
            </div>
            <p class="mt-2 opacity-80">Note Maximale</p>
        </div>
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">arrow_downward</span>
                <span class="text-3xl font-bold">{{ $stats['note_min'] ?? '2.0' }}</span>
            </div>
            <p class="mt-2 opacity-80">Note Minimale</p>
        </div>
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">calculate</span>
                <span class="text-3xl font-bold">{{ $stats['mediane'] ?? '12.8' }}</span>
            </div>
            <p class="mt-2 opacity-80">Médiane</p>
        </div>
    </div>

    {{-- Moyennes par Filière --}}
    <x-card title="Moyennes par Filière" icon="school">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Filière</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Étudiants</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Moyenne</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Min</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Max</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Réussite</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($moyennes_filieres ?? [] as $data)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="py-3 px-4">
                            <div class="font-medium text-gray-900 dark:text-white">{{ $data['filiere']->nom }}</div>
                            <div class="text-xs text-gray-500">{{ $data['filiere']->code }}</div>
                        </td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ $data['nb_etudiants'] }}</td>
                        <td class="py-3 px-4 text-center">
                            <span class="font-bold {{ $data['moyenne'] >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($data['moyenne'], 2) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ number_format($data['min'], 2) }}</td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ number_format($data['max'], 2) }}</td>
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <div class="w-20 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                    <div class="h-2 rounded-full {{ $data['taux_reussite'] >= 70 ? 'bg-green-500' : ($data['taux_reussite'] >= 50 ? 'bg-yellow-500' : 'bg-red-500') }}" 
                                         style="width: {{ $data['taux_reussite'] }}%"></div>
                                </div>
                                <span class="text-sm font-medium">{{ $data['taux_reussite'] }}%</span>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-500">Aucune donnée disponible</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Moyennes par Module --}}
    <x-card title="Moyennes par Module" icon="menu_book">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Module</th>
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Filière</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Notes</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Moyenne</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Écart-type</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($moyennes_modules ?? [] as $data)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="py-3 px-4">
                            <div class="font-medium text-gray-900 dark:text-white">{{ $data['module']->nom }}</div>
                            <div class="text-xs text-gray-500">{{ $data['module']->code }}</div>
                        </td>
                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ $data['module']->filiere?->nom ?? 'N/A' }}</td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ $data['nb_notes'] }}</td>
                        <td class="py-3 px-4 text-center">
                            <span class="font-bold {{ $data['moyenne'] >= 10 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($data['moyenne'], 2) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ number_format($data['ecart_type'], 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-gray-500">Aucune donnée disponible</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Statistiques - ' . $module->code)

@php
    $breadcrumbs = [
        ['label' => 'Modules', 'url' => route('modules.index')],
        ['label' => $module->code, 'url' => route('modules.show', $module)],
        ['label' => 'Statistiques', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Statistiques - {{ $module->nom }}</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $module->code }} | {{ $module->filiere?->nom ?? 'N/A' }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('modules.notes', $module) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">assignment</span>
                Voir Notes
            </a>
            <a href="{{ route('modules.show', $module) }}" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                Retour
            </a>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">groups</span>
                <span class="text-3xl font-bold">{{ $stats['total_etudiants'] ?? 0 }}</span>
            </div>
            <p class="mt-2 opacity-80">Total Étudiants</p>
        </div>
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">check_circle</span>
                <span class="text-3xl font-bold">{{ $stats['nb_valides'] ?? 0 }}</span>
            </div>
            <p class="mt-2 opacity-80">Validés</p>
        </div>
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">cancel</span>
                <span class="text-3xl font-bold">{{ $stats['nb_non_valides'] ?? 0 }}</span>
            </div>
            <p class="mt-2 opacity-80">Non Validés</p>
        </div>
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">percent</span>
                <span class="text-3xl font-bold">{{ number_format($stats['taux_reussite'] ?? 0, 1) }}%</span>
            </div>
            <p class="mt-2 opacity-80">Taux Réussite</p>
        </div>
        <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">calculate</span>
                <span class="text-3xl font-bold">{{ number_format($stats['moyenne_generale'] ?? 0, 2) }}</span>
            </div>
            <p class="mt-2 opacity-80">Moyenne</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Distribution des Notes --}}
        <x-card title="Distribution des Notes" icon="bar_chart">
            <div class="space-y-4">
                @php
                    $tranches = $stats['distribution'] ?? [
                        '0-5' => 0,
                        '5-8' => 0,
                        '8-10' => 0,
                        '10-12' => 0,
                        '12-14' => 0,
                        '14-16' => 0,
                        '16-20' => 0,
                    ];
                    $max = max(array_values($tranches)) ?: 1;
                @endphp
                @foreach($tranches as $tranche => $count)
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm text-gray-600 dark:text-gray-400">{{ $tranche }}</span>
                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $count }} étudiants</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                        @php
                            $color = match(true) {
                                str_starts_with($tranche, '0') => 'bg-red-500',
                                str_starts_with($tranche, '5') => 'bg-orange-500',
                                str_starts_with($tranche, '8') => 'bg-yellow-500',
                                str_starts_with($tranche, '10') => 'bg-lime-500',
                                str_starts_with($tranche, '12') => 'bg-green-500',
                                str_starts_with($tranche, '14') => 'bg-emerald-500',
                                default => 'bg-teal-500',
                            };
                        @endphp
                        <div class="{{ $color }} h-3 rounded-full transition-all duration-500" 
                             style="width: {{ ($count / $max) * 100 }}%"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </x-card>

        {{-- Indicateurs Clés --}}
        <x-card title="Indicateurs Clés" icon="analytics">
            <div class="grid grid-cols-2 gap-4">
                <div class="text-center p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl">
                    <p class="text-4xl font-bold text-green-600">{{ number_format($stats['note_max'] ?? 0, 2) }}</p>
                    <p class="text-sm text-gray-500 mt-2">Meilleure Note</p>
                </div>
                <div class="text-center p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl">
                    <p class="text-4xl font-bold text-red-600">{{ number_format($stats['note_min'] ?? 0, 2) }}</p>
                    <p class="text-sm text-gray-500 mt-2">Plus Basse Note</p>
                </div>
                <div class="text-center p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl">
                    <p class="text-4xl font-bold text-blue-600">{{ number_format($stats['mediane'] ?? 0, 2) }}</p>
                    <p class="text-sm text-gray-500 mt-2">Médiane</p>
                </div>
                <div class="text-center p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl">
                    <p class="text-4xl font-bold text-purple-600">{{ number_format($stats['ecart_type'] ?? 0, 2) }}</p>
                    <p class="text-sm text-gray-500 mt-2">Écart-type</p>
                </div>
            </div>
        </x-card>
    </div>

    {{-- Comparaison Sessions --}}
    @if(!empty($comparaison_sessions))
    <x-card title="Comparaison par Session" icon="compare">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Session</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Étudiants</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Moyenne</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Taux Réussite</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Min</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Max</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($comparaison_sessions as $session)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">{{ $session['nom'] }}</td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ $session['nb_etudiants'] }}</td>
                        <td class="py-3 px-4 text-center font-medium {{ ($session['moyenne'] ?? 0) >= 10 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format($session['moyenne'] ?? 0, 2) }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-medium {{ ($session['taux_reussite'] ?? 0) >= 50 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ number_format($session['taux_reussite'] ?? 0, 1) }}%
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ number_format($session['min'] ?? 0, 2) }}</td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ number_format($session['max'] ?? 0, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
    @endif

    {{-- Top Students --}}
    @if(!empty($top_etudiants))
    <x-card title="Top 10 Étudiants" icon="emoji_events">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm w-16">Rang</th>
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Étudiant</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Matricule</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Moyenne</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($top_etudiants as $index => $etudiant)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="py-3 px-4 text-center">
                            @if($index < 3)
                                <span class="material-symbols-outlined text-2xl {{ $index === 0 ? 'text-yellow-500' : ($index === 1 ? 'text-gray-400' : 'text-amber-600') }}">
                                    emoji_events
                                </span>
                            @else
                                <span class="font-bold text-gray-500">{{ $index + 1 }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-[#135bec] flex items-center justify-center text-white text-sm font-bold">
                                    {{ strtoupper(substr($etudiant['nom'] ?? 'E', 0, 1)) }}
                                </div>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $etudiant['nom_complet'] ?? $etudiant['nom'] ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ $etudiant['matricule'] ?? 'N/A' }}</td>
                        <td class="py-3 px-4 text-center">
                            <span class="font-bold text-green-600 text-lg">{{ number_format($etudiant['moyenne'] ?? 0, 2) }}</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
    @endif
</div>
@endsection

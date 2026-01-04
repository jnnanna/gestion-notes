@extends('layouts.app')

@section('title', 'Comparaison')

@php
    $breadcrumbs = [
        ['label' => 'Rapports', 'url' => route('rapports.index')],
        ['label' => 'Comparaison', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6" x-data="{ mode: 'filieres' }">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Comparaison</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Comparez les performances entre filières ou années académiques</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('exportation.generer') }}?type=comparaison" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">download</span>
                Exporter
            </a>
        </div>
    </div>

    {{-- Mode Toggle --}}
    <div class="flex items-center gap-2 p-1 bg-gray-100 dark:bg-gray-800 rounded-lg w-fit">
        <button @click="mode = 'filieres'" 
                :class="mode === 'filieres' ? 'bg-white dark:bg-gray-700 shadow-sm' : ''"
                class="px-4 py-2 rounded-lg font-medium text-gray-700 dark:text-gray-200 transition-all">
            Par Filière
        </button>
        <button @click="mode = 'annees'" 
                :class="mode === 'annees' ? 'bg-white dark:bg-gray-700 shadow-sm' : ''"
                class="px-4 py-2 rounded-lg font-medium text-gray-700 dark:text-gray-200 transition-all">
            Par Année
        </button>
    </div>

    {{-- Comparaison par Filière --}}
    <div x-show="mode === 'filieres'" x-transition>
        {{-- Selection --}}
        <x-card title="Sélection des Filières" icon="checklist">
            <form action="{{ route('rapports.comparaison') }}" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Filière 1</label>
                        <select name="filiere1" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                            <option value="">Sélectionner...</option>
                            @foreach($filieres as $filiere)
                                <option value="{{ $filiere->id }}" {{ request('filiere1') == $filiere->id ? 'selected' : '' }}>{{ $filiere->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Filière 2</label>
                        <select name="filiere2" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                            <option value="">Sélectionner...</option>
                            @foreach($filieres as $filiere)
                                <option value="{{ $filiere->id }}" {{ request('filiere2') == $filiere->id ? 'selected' : '' }}>{{ $filiere->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg">
                            Comparer
                        </button>
                    </div>
                </div>
            </form>
        </x-card>

        {{-- Résultats Comparaison Filières --}}
        @if(!empty($comparaison_filieres))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            @foreach($comparaison_filieres as $index => $data)
            <div class="bg-white dark:bg-gray-800 rounded-xl border-2 {{ $index === 0 ? 'border-blue-500' : 'border-purple-500' }} p-6">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-12 h-12 rounded-xl {{ $index === 0 ? 'bg-blue-100 dark:bg-blue-900/30' : 'bg-purple-100 dark:bg-purple-900/30' }} flex items-center justify-center">
                        <span class="material-symbols-outlined {{ $index === 0 ? 'text-blue-600' : 'text-purple-600' }}">school</span>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ $data['filiere']->nom }}</h3>
                        <p class="text-sm text-gray-500">{{ $data['filiere']->code }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="text-center p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <p class="text-3xl font-bold {{ $index === 0 ? 'text-blue-600' : 'text-purple-600' }}">{{ $data['moyenne'] }}</p>
                        <p class="text-sm text-gray-500">Moyenne</p>
                    </div>
                    <div class="text-center p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <p class="text-3xl font-bold {{ $index === 0 ? 'text-blue-600' : 'text-purple-600' }}">{{ $data['taux_reussite'] }}%</p>
                        <p class="text-sm text-gray-500">Réussite</p>
                    </div>
                    <div class="text-center p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $data['nb_etudiants'] }}</p>
                        <p class="text-sm text-gray-500">Étudiants</p>
                    </div>
                    <div class="text-center p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $data['nb_modules'] }}</p>
                        <p class="text-sm text-gray-500">Modules</p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>

    {{-- Comparaison par Année --}}
    <div x-show="mode === 'annees'" x-transition>
        {{-- Selection --}}
        <x-card title="Sélection des Années" icon="calendar_month">
            <form action="{{ route('rapports.comparaison') }}" method="GET" class="space-y-4">
                <input type="hidden" name="mode" value="annees">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Année 1</label>
                        <select name="annee1" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                            <option value="">Sélectionner...</option>
                            @foreach($annees as $annee)
                                <option value="{{ $annee->id }}" {{ request('annee1') == $annee->id ? 'selected' : '' }}>{{ $annee->libelle ?? $annee->annee }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Année 2</label>
                        <select name="annee2" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                            <option value="">Sélectionner...</option>
                            @foreach($annees as $annee)
                                <option value="{{ $annee->id }}" {{ request('annee2') == $annee->id ? 'selected' : '' }}>{{ $annee->libelle ?? $annee->annee }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg">
                            Comparer
                        </button>
                    </div>
                </div>
            </form>
        </x-card>

        {{-- Résultats Comparaison Années --}}
        @if(!empty($comparaison_annees))
        <x-card title="Résultats de la Comparaison" icon="compare" class="mt-6">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Indicateur</th>
                            @foreach($comparaison_annees as $data)
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">{{ $data['annee']->annee }}</th>
                            @endforeach
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Évolution</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr>
                            <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">Nombre d'étudiants</td>
                            @foreach($comparaison_annees as $data)
                            <td class="py-3 px-4 text-center">{{ $data['nb_etudiants'] }}</td>
                            @endforeach
                            <td class="py-3 px-4 text-center">
                                @php $diff = ($comparaison_annees[1]['nb_etudiants'] ?? 0) - ($comparaison_annees[0]['nb_etudiants'] ?? 0); @endphp
                                <span class="{{ $diff >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $diff > 0 ? '+' : '' }}{{ $diff }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">Moyenne Générale</td>
                            @foreach($comparaison_annees as $data)
                            <td class="py-3 px-4 text-center font-bold {{ $data['moyenne'] >= 10 ? 'text-green-600' : 'text-red-600' }}">{{ $data['moyenne'] }}</td>
                            @endforeach
                            <td class="py-3 px-4 text-center">
                                @php $diff = ($comparaison_annees[1]['moyenne'] ?? 0) - ($comparaison_annees[0]['moyenne'] ?? 0); @endphp
                                <span class="{{ $diff >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 2) }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">Taux de Réussite</td>
                            @foreach($comparaison_annees as $data)
                            <td class="py-3 px-4 text-center font-bold {{ $data['taux_reussite'] >= 50 ? 'text-green-600' : 'text-red-600' }}">{{ $data['taux_reussite'] }}%</td>
                            @endforeach
                            <td class="py-3 px-4 text-center">
                                @php $diff = ($comparaison_annees[1]['taux_reussite'] ?? 0) - ($comparaison_annees[0]['taux_reussite'] ?? 0); @endphp
                                <span class="{{ $diff >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $diff > 0 ? '+' : '' }}{{ $diff }}%</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">Admis</td>
                            @foreach($comparaison_annees as $data)
                            <td class="py-3 px-4 text-center text-green-600">{{ $data['nb_admis'] }}</td>
                            @endforeach
                            <td class="py-3 px-4 text-center">
                                @php $diff = ($comparaison_annees[1]['nb_admis'] ?? 0) - ($comparaison_annees[0]['nb_admis'] ?? 0); @endphp
                                <span class="{{ $diff >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $diff > 0 ? '+' : '' }}{{ $diff }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">Ajournés</td>
                            @foreach($comparaison_annees as $data)
                            <td class="py-3 px-4 text-center text-red-600">{{ $data['nb_ajournes'] }}</td>
                            @endforeach
                            <td class="py-3 px-4 text-center">
                                @php $diff = ($comparaison_annees[1]['nb_ajournes'] ?? 0) - ($comparaison_annees[0]['nb_ajournes'] ?? 0); @endphp
                                <span class="{{ $diff <= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $diff > 0 ? '+' : '' }}{{ $diff }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-card>
        @endif
    </div>

    {{-- Instructions --}}
    @if(empty($comparaison_filieres) && empty($comparaison_annees))
    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-6 text-center">
        <span class="material-symbols-outlined text-4xl text-blue-500 mb-4">compare_arrows</span>
        <h3 class="text-lg font-medium text-blue-800 dark:text-blue-200">Sélectionnez les éléments à comparer</h3>
        <p class="text-blue-700 dark:text-blue-300 mt-2">Choisissez deux filières ou deux années académiques pour voir une comparaison détaillée.</p>
    </div>
    @endif
</div>
@endsection

@extends('layouts.app')

@section('title', 'Taux de Réussite')

@php
    $breadcrumbs = [
        ['label' => 'Rapports', 'url' => route('rapports.index')],
        ['label' => 'Taux de Réussite', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Taux de Réussite</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Évolution et analyse des taux de réussite</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('exportation.generer') }}?type=reussite" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                <span class="material-symbols-outlined">download</span>
                Exporter
            </a>
        </div>
    </div>

    {{-- Global Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between mb-4">
                <span class="material-symbols-outlined text-4xl opacity-80">trending_up</span>
                <div class="text-right">
                    <span class="text-4xl font-bold">{{ $stats['taux_global'] ?? '78' }}%</span>
                    <span class="text-sm opacity-80 block">Taux Global</span>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-white/20">
                <div class="flex items-center justify-between text-sm">
                    <span class="opacity-80">vs année précédente</span>
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">arrow_upward</span>
                        +{{ $stats['evolution'] ?? '3.2' }}%
                    </span>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                    <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">groups</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['nb_admis'] ?? '982' }}</p>
                    <p class="text-sm text-gray-500">Étudiants Admis</p>
                </div>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="h-2 rounded-full bg-green-500" style="width: {{ $stats['taux_global'] ?? 78 }}%"></div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-xl flex items-center justify-center">
                    <span class="material-symbols-outlined text-red-600 dark:text-red-400">person_off</span>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['nb_ajournes'] ?? '278' }}</p>
                    <p class="text-sm text-gray-500">Étudiants Ajournés</p>
                </div>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                <div class="h-2 rounded-full bg-red-500" style="width: {{ 100 - ($stats['taux_global'] ?? 78) }}%"></div>
            </div>
        </div>
    </div>

    {{-- Taux par Filière --}}
    <x-card title="Taux de Réussite par Filière" icon="school">
        <div class="space-y-4">
            @forelse($taux_filieres ?? [] as $data)
            <div class="flex items-center gap-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                <div class="flex-1">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <span class="font-medium text-gray-900 dark:text-white">{{ $data['filiere']->nom }}</span>
                            <span class="text-sm text-gray-500 ml-2">({{ $data['nb_etudiants'] }} étudiants)</span>
                        </div>
                        <span class="font-bold {{ $data['taux'] >= 70 ? 'text-green-600' : ($data['taux'] >= 50 ? 'text-yellow-600' : 'text-red-600') }}">
                            {{ $data['taux'] }}%
                        </span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3">
                        <div class="h-3 rounded-full transition-all duration-500 {{ $data['taux'] >= 70 ? 'bg-green-500' : ($data['taux'] >= 50 ? 'bg-yellow-500' : 'bg-red-500') }}" 
                             style="width: {{ $data['taux'] }}%"></div>
                    </div>
                </div>
                <div class="flex items-center gap-2 text-sm {{ $data['evolution'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    <span class="material-symbols-outlined text-sm">{{ $data['evolution'] >= 0 ? 'arrow_upward' : 'arrow_downward' }}</span>
                    {{ abs($data['evolution']) }}%
                </div>
            </div>
            @empty
            <div class="text-center py-8 text-gray-500">Aucune donnée disponible</div>
            @endforelse
        </div>
    </x-card>

    {{-- Évolution Historique --}}
    <x-card title="Évolution Historique" icon="show_chart">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Année</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Inscrits</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Admis</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Ajournés</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Taux Réussite</th>
                        <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Évolution</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($historique ?? [] as $data)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">{{ $data['annee'] }}</td>
                        <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">{{ $data['inscrits'] }}</td>
                        <td class="py-3 px-4 text-center text-green-600 font-medium">{{ $data['admis'] }}</td>
                        <td class="py-3 px-4 text-center text-red-600 font-medium">{{ $data['ajournes'] }}</td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-3 py-1 rounded-full text-sm font-medium {{ $data['taux'] >= 70 ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : ($data['taux'] >= 50 ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400') }}">
                                {{ $data['taux'] }}%
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="flex items-center justify-center gap-1 {{ $data['evolution'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                <span class="material-symbols-outlined text-sm">{{ $data['evolution'] >= 0 ? 'trending_up' : 'trending_down' }}</span>
                                {{ $data['evolution'] > 0 ? '+' : '' }}{{ $data['evolution'] }}%
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-500">Aucune donnée historique</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Répartition par Mention --}}
    <x-card title="Répartition par Mention" icon="emoji_events">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            @php
                $mentions = [
                    ['label' => 'Très Bien', 'color' => 'green', 'icon' => 'star', 'count' => $stats['mention_tb'] ?? 45],
                    ['label' => 'Bien', 'color' => 'blue', 'icon' => 'thumb_up', 'count' => $stats['mention_b'] ?? 128],
                    ['label' => 'Assez Bien', 'color' => 'purple', 'icon' => 'sentiment_satisfied', 'count' => $stats['mention_ab'] ?? 312],
                    ['label' => 'Passable', 'color' => 'yellow', 'icon' => 'check_circle', 'count' => $stats['mention_p'] ?? 497],
                    ['label' => 'Insuffisant', 'color' => 'red', 'icon' => 'cancel', 'count' => $stats['mention_i'] ?? 278],
                ];
            @endphp
            @foreach($mentions as $mention)
            <div class="text-center p-4 bg-{{ $mention['color'] }}-50 dark:bg-{{ $mention['color'] }}-900/20 rounded-xl">
                <span class="material-symbols-outlined text-3xl text-{{ $mention['color'] }}-600 dark:text-{{ $mention['color'] }}-400">{{ $mention['icon'] }}</span>
                <p class="text-2xl font-bold text-gray-900 dark:text-white mt-2">{{ $mention['count'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $mention['label'] }}</p>
            </div>
            @endforeach
        </div>
    </x-card>
</div>
@endsection

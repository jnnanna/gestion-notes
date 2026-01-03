@extends('layouts.app')

@section('title', 'Rapports & Statistiques')

@php
    $breadcrumbs = [
        ['label' => 'Rapports', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Rapports & Statistiques</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Générez des rapports et analysez les performances académiques</p>
        </div>
    </div>

    {{-- Report Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {{-- Moyennes --}}
        <a href="{{ route('rapports.moyennes') }}" 
           class="group bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg hover:border-blue-500 dark:hover:border-blue-500 transition-all duration-200">
            <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-lg shadow-blue-500/30 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl text-white">analytics</span>
                </div>
                <div class="flex-1">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">Moyennes</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Analyse des moyennes par filière, module et semestre</p>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <span class="text-xs text-gray-400">Mis à jour en temps réel</span>
                <span class="material-symbols-outlined text-gray-400 group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </div>
        </a>

        {{-- Taux de Réussite --}}
        <a href="{{ route('rapports.reussite') }}" 
           class="group bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg hover:border-green-500 dark:hover:border-green-500 transition-all duration-200">
            <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-green-500 to-green-600 flex items-center justify-center shadow-lg shadow-green-500/30 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl text-white">trending_up</span>
                </div>
                <div class="flex-1">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white group-hover:text-green-600 dark:group-hover:text-green-400 transition-colors">Taux de Réussite</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Évolution des taux de réussite par période</p>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <span class="text-xs text-gray-400">Données historiques disponibles</span>
                <span class="material-symbols-outlined text-gray-400 group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </div>
        </a>

        {{-- Comparaison --}}
        <a href="{{ route('rapports.comparaison') }}" 
           class="group bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg hover:border-purple-500 dark:hover:border-purple-500 transition-all duration-200">
            <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 flex items-center justify-center shadow-lg shadow-purple-500/30 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl text-white">compare</span>
                </div>
                <div class="flex-1">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors">Comparaison</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Comparez les résultats entre filières ou années</p>
                </div>
            </div>
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <span class="text-xs text-gray-400">Visualisation graphique</span>
                <span class="material-symbols-outlined text-gray-400 group-hover:translate-x-1 transition-transform">arrow_forward</span>
            </div>
        </a>
    </div>

    {{-- Quick Stats --}}
    <x-card title="Aperçu Rapide" icon="dashboard">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div class="text-center">
                <div class="text-3xl font-bold text-blue-600 dark:text-blue-400">{{ $stats['moyenne_globale'] ?? '14.2' }}/20</div>
                <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">Moyenne Globale</div>
            </div>
            <div class="text-center">
                <div class="text-3xl font-bold text-green-600 dark:text-green-400">{{ $stats['taux_reussite'] ?? '78' }}%</div>
                <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">Taux de Réussite</div>
            </div>
            <div class="text-center">
                <div class="text-3xl font-bold text-purple-600 dark:text-purple-400">{{ $stats['nb_filieres'] ?? '12' }}</div>
                <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">Filières Actives</div>
            </div>
            <div class="text-center">
                <div class="text-3xl font-bold text-orange-600 dark:text-orange-400">{{ $stats['nb_etudiants'] ?? '1245' }}</div>
                <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">Étudiants Inscrits</div>
            </div>
        </div>
    </x-card>

    {{-- Export Section --}}
    <x-card title="Exporter un Rapport" icon="download">
        <form action="{{ route('exportation.generer') }}" method="POST" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Type de rapport</label>
                    <select name="type" 
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                        <option value="moyennes">Rapport des Moyennes</option>
                        <option value="reussite">Taux de Réussite</option>
                        <option value="statistiques">Statistiques Générales</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Période</label>
                    <select name="annee" 
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                        <option value="">Toutes les années</option>
                        @foreach($annees ?? [] as $annee)
                            <option value="{{ $annee->id }}">{{ $annee->annee }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Format</label>
                    <select name="format" 
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                        <option value="pdf">PDF</option>
                        <option value="csv">CSV</option>
                        <option value="excel">Excel</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-3 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                    <span class="material-symbols-outlined">download</span>
                    Générer le Rapport
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection

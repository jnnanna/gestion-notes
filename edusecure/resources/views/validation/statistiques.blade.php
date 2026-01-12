@extends('layouts.app')

@section('title', 'Statistiques de Validation')

@php
    $breadcrumbs = [
        ['label' => 'Validation', 'url' => route('validation.index')],
        ['label' => 'Statistiques', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Statistiques de Validation</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Vue d'ensemble des processus de validation</p>
        </div>
        <a href="{{ route('validation.index') }}" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg transition-colors">
            <span class="material-symbols-outlined">arrow_back</span>
            Retour
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">description</span>
                <span class="text-3xl font-bold">{{ $stats['total'] ?? 0 }}</span>
            </div>
            <p class="mt-2 opacity-80">Total Feuilles</p>
        </div>
        <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">pending</span>
                <span class="text-3xl font-bold">{{ $stats['en_attente'] ?? 0 }}</span>
            </div>
            <p class="mt-2 opacity-80">En Attente</p>
        </div>
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">check_circle</span>
                <span class="text-3xl font-bold">{{ $stats['validees'] ?? 0 }}</span>
            </div>
            <p class="mt-2 opacity-80">Validées</p>
        </div>
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="material-symbols-outlined text-3xl opacity-80">cancel</span>
                <span class="text-3xl font-bold">{{ $stats['rejetees'] ?? 0 }}</span>
            </div>
            <p class="mt-2 opacity-80">Rejetées</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Par Département --}}
        <x-card title="Par Département" icon="apartment">
            @if(!empty($par_departement))
                <div class="space-y-4">
                    @foreach($par_departement as $dept)
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-gray-900 dark:text-white font-medium">{{ $dept['nom'] }}</span>
                            <span class="text-sm text-gray-500">{{ $dept['total'] }} feuilles</span>
                        </div>
                        <div class="flex gap-1 h-4">
                            @if($dept['validees'] > 0)
                            <div class="bg-green-500 rounded" style="width: {{ ($dept['validees'] / max($dept['total'], 1)) * 100 }}%" title="Validées: {{ $dept['validees'] }}"></div>
                            @endif
                            @if($dept['en_attente'] > 0)
                            <div class="bg-yellow-500 rounded" style="width: {{ ($dept['en_attente'] / max($dept['total'], 1)) * 100 }}%" title="En attente: {{ $dept['en_attente'] }}"></div>
                            @endif
                            @if($dept['rejetees'] > 0)
                            <div class="bg-red-500 rounded" style="width: {{ ($dept['rejetees'] / max($dept['total'], 1)) * 100 }}%" title="Rejetées: {{ $dept['rejetees'] }}"></div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-center text-gray-500 py-8">Aucune donnée disponible</p>
            @endif
        </x-card>

        {{-- Par Validateur --}}
        <x-card title="Top Validateurs" icon="verified_user">
            @if(!empty($par_validateur))
                <div class="space-y-3">
                    @foreach($par_validateur as $index => $validateur)
                    <div class="flex items-center gap-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                        <div class="w-8 h-8 rounded-full bg-[#135bec] flex items-center justify-center text-white font-bold text-sm">
                            {{ $index + 1 }}
                        </div>
                        <div class="flex-1">
                            <p class="font-medium text-gray-900 dark:text-white">{{ $validateur['nom'] }}</p>
                            <p class="text-xs text-gray-500">{{ $validateur['role'] ?? 'Validateur' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-gray-900 dark:text-white">{{ $validateur['nb_validations'] }}</p>
                            <p class="text-xs text-gray-500">validations</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-center text-gray-500 py-8">Aucune donnée disponible</p>
            @endif
        </x-card>
    </div>

    {{-- Temps de Validation --}}
    <x-card title="Temps Moyen de Validation" icon="schedule">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="text-center p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl">
                <p class="text-4xl font-bold text-[#135bec]">{{ $temps['moyen'] ?? '2.5' }}</p>
                <p class="text-sm text-gray-500 mt-2">Jours en moyenne</p>
            </div>
            <div class="text-center p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl">
                <p class="text-4xl font-bold text-green-600">{{ $temps['min'] ?? '0.5' }}</p>
                <p class="text-sm text-gray-500 mt-2">Minimum (jours)</p>
            </div>
            <div class="text-center p-6 bg-gray-50 dark:bg-gray-800/50 rounded-xl">
                <p class="text-4xl font-bold text-red-600">{{ $temps['max'] ?? '7' }}</p>
                <p class="text-sm text-gray-500 mt-2">Maximum (jours)</p>
            </div>
        </div>
    </x-card>

    {{-- Recent Validations --}}
    <x-card title="Dernières Validations" icon="history">
        @if(!empty($recentes) && count($recentes) > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Feuille</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Validateur</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Décision</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($recentes as $validation)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-3 px-4">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $validation->feuilleNote?->module?->nom ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ $validation->feuilleNote?->module?->code ?? '' }}</div>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $validation->user?->name ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($validation->decision === 'valide')
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                        Validé
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">
                                        Rejeté
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $validation->created_at?->format('d/m/Y H:i') ?? 'N/A' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-center text-gray-500 py-8">Aucune validation récente</p>
        @endif
    </x-card>
</div>
@endsection

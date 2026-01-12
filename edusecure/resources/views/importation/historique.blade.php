@extends('layouts.app')

@section('title', 'Historique des Importations')

@php
    $breadcrumbs = [
        ['label' => 'Importation', 'url' => route('importation.index')],
        ['label' => 'Historique', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Historique des Importations</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Consultez toutes les importations effectuées</p>
        </div>
        <a href="{{ route('importation.index') }}" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
            <span class="material-symbols-outlined">add</span>
            Nouvelle Importation
        </a>
    </div>

    {{-- Filters --}}
    <x-card>
        <form action="{{ route('importation.historique') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Statut</label>
                <select name="statut" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                    <option value="">Tous</option>
                    <option value="termine" {{ request('statut') === 'termine' ? 'selected' : '' }}>Terminé</option>
                    <option value="en_attente" {{ request('statut') === 'en_attente' ? 'selected' : '' }}>En attente</option>
                    <option value="erreur" {{ request('statut') === 'erreur' ? 'selected' : '' }}>Erreur</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Type</label>
                <select name="type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                    <option value="">Tous</option>
                    <option value="csv" {{ request('type') === 'csv' ? 'selected' : '' }}>CSV</option>
                    <option value="excel" {{ request('type') === 'excel' ? 'selected' : '' }}>Excel</option>
                    <option value="image" {{ request('type') === 'image' ? 'selected' : '' }}>Image (OCR)</option>
                    <option value="pdf" {{ request('type') === 'pdf' ? 'selected' : '' }}>PDF</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date</label>
                <input type="date" name="date" value="{{ request('date') }}"
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg">
                    Filtrer
                </button>
                <a href="{{ route('importation.historique') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg">
                    Réinitialiser
                </a>
            </div>
        </form>
    </x-card>

    {{-- Importations List --}}
    <x-card title="Importations" icon="history">
        @if($importations->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Fichier</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Type</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Module</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Notes</th>
                            <th class="text-center py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Statut</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Date</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($importations as $importation)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                                        @php
                                            $icon = match($importation->type_fichier ?? 'autre') {
                                                'csv' => 'table_view',
                                                'excel', 'xlsx', 'xls' => 'table',
                                                'image', 'jpg', 'png' => 'image',
                                                'pdf' => 'picture_as_pdf',
                                                default => 'description',
                                            };
                                        @endphp
                                        <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">{{ $icon }}</span>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $importation->nom_fichier }}</p>
                                        <p class="text-xs text-gray-500">{{ $importation->user?->name ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                    {{ strtoupper($importation->type_fichier ?? 'N/A') }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $importation->feuilleNote?->module?->nom ?? 'Non assigné' }}
                            </td>
                            <td class="py-3 px-4 text-center font-medium text-gray-900 dark:text-white">
                                {{ $importation->nb_notes_importees ?? 0 }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @php
                                    $statusConfig = match($importation->statut?->value ?? 'en_attente') {
                                        'termine' => ['class' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400', 'label' => 'Terminé'],
                                        'en_cours', 'verification' => ['class' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400', 'label' => 'En cours'],
                                        'erreur' => ['class' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400', 'label' => 'Erreur'],
                                        default => ['class' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400', 'label' => 'En attente'],
                                    };
                                @endphp
                                <span class="px-3 py-1 text-xs font-medium rounded-full {{ $statusConfig['class'] }}">
                                    {{ $statusConfig['label'] }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $importation->created_at?->format('d/m/Y H:i') ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center justify-end gap-2">
                                    @if($importation->statut?->value === 'en_attente')
                                        <a href="{{ route('importation.categorisation', $importation) }}" 
                                           class="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
                                           title="Continuer">
                                            <span class="material-symbols-outlined">play_arrow</span>
                                        </a>
                                    @endif
                                    <form action="{{ route('importation.destroy', $importation) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Supprimer cette importation ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300"
                                                title="Supprimer">
                                            <span class="material-symbols-outlined">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                {{ $importations->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600">inbox</span>
                <p class="mt-4 text-gray-500 dark:text-gray-400">Aucune importation trouvée</p>
                <p class="mt-2 text-sm text-gray-400 dark:text-gray-500">Commencez par importer un fichier de notes.</p>
                <a href="{{ route('importation.index') }}" 
                   class="inline-flex items-center gap-2 mt-4 px-4 py-2 bg-[#135bec] hover:bg-[#0f4bc4] text-white rounded-lg transition-colors">
                    <span class="material-symbols-outlined">add</span>
                    Nouvelle Importation
                </a>
            </div>
        @endif
    </x-card>
</div>
@endsection

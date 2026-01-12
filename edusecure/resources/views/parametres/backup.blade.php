@extends('layouts.app')

@section('title', 'Sauvegardes')

@php
    $breadcrumbs = [
        ['label' => 'Paramètres', 'url' => route('parametres.index')],
        ['label' => 'Sauvegardes', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6" x-data="{ creating: false }">
    {{-- Alert Warning --}}
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-amber-600 dark:text-amber-500">warning</span>
            <div>
                <p class="font-medium text-amber-800 dark:text-amber-200">Gestion des Sauvegardes</p>
                <p class="text-sm text-amber-700 dark:text-amber-300">Les sauvegardes incluent la base de données et les fichiers importants. Conservez-les en lieu sûr.</p>
            </div>
        </div>
    </div>

    {{-- Create Backup --}}
    <x-card title="Nouvelle Sauvegarde" icon="backup">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <p class="text-gray-600 dark:text-gray-400">Créez une sauvegarde complète de la base de données et des fichiers du système.</p>
                <p class="text-sm text-gray-500 dark:text-gray-500 mt-2">
                    <span class="font-medium">Dernière sauvegarde:</span> 
                    @if(!empty($backups) && count($backups) > 0)
                        {{ $backups[0]['created_at']->diffForHumans() }}
                    @else
                        Aucune sauvegarde
                    @endif
                </p>
            </div>
            <form action="{{ route('parametres.create-backup') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors"
                        x-bind:disabled="creating"
                        x-on:click="creating = true">
                    <span class="material-symbols-outlined" x-show="!creating">cloud_upload</span>
                    <span class="material-symbols-outlined animate-spin" x-show="creating" style="display: none;">progress_activity</span>
                    <span x-text="creating ? 'Création en cours...' : 'Créer une sauvegarde'">Créer une sauvegarde</span>
                </button>
            </form>
        </div>
    </x-card>

    {{-- Backup List --}}
    <x-card title="Sauvegardes Disponibles" icon="folder_zip">
        @if(!empty($backups) && count($backups) > 0)
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700">
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Fichier</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Taille</th>
                            <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Date de création</th>
                            <th class="text-right py-3 px-4 font-medium text-gray-500 dark:text-gray-400 text-sm">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($backups as $backup)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-blue-500">folder_zip</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $backup['filename'] }}</span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                {{ $backup['size'] }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="text-gray-900 dark:text-white">{{ $backup['created_at']->format('d/m/Y H:i') }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-500">{{ $backup['created_at']->diffForHumans() }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('parametres.download-backup', ['filename' => $backup['filename']]) }}" 
                                       class="inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/30 dark:hover:bg-blue-900/50 rounded-lg transition-colors">
                                        <span class="material-symbols-outlined text-sm">download</span>
                                        Télécharger
                                    </a>
                                    <form action="{{ route('parametres.delete-backup', ['filename' => $backup['filename']]) }}" 
                                          method="POST" 
                                          class="inline"
                                          onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette sauvegarde ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 bg-red-50 hover:bg-red-100 dark:bg-red-900/30 dark:hover:bg-red-900/50 rounded-lg transition-colors">
                                            <span class="material-symbols-outlined text-sm">delete</span>
                                            Supprimer
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600">cloud_off</span>
                <p class="mt-4 text-gray-500 dark:text-gray-400">Aucune sauvegarde disponible</p>
                <p class="mt-2 text-sm text-gray-400 dark:text-gray-500">Créez votre première sauvegarde pour protéger vos données.</p>
            </div>
        @endif
    </x-card>

    {{-- Backup Settings --}}
    <x-card title="Configuration des Sauvegardes Automatiques" icon="schedule">
        <form action="{{ route('parametres.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Fréquence des sauvegardes automatiques
                    </label>
                    <select name="backup_frequency" 
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                        <option value="disabled">Désactivé</option>
                        <option value="daily">Quotidien</option>
                        <option value="weekly">Hebdomadaire</option>
                        <option value="monthly">Mensuel</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Nombre de sauvegardes à conserver
                    </label>
                    <input type="number" 
                           name="backup_retention" 
                           value="5"
                           min="1" 
                           max="30"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                </div>
            </div>

            <div class="flex items-center gap-3 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">info</span>
                <p class="text-sm text-blue-700 dark:text-blue-300">
                    Les sauvegardes automatiques seront effectuées à 02:00 (heure du serveur) selon la fréquence choisie.
                </p>
            </div>

            <div class="flex justify-end">
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-3 bg-[#135bec] hover:bg-[#0f4bc4] text-white font-medium rounded-lg transition-colors">
                    <span class="material-symbols-outlined">save</span>
                    Enregistrer les paramètres
                </button>
            </div>
        </form>
    </x-card>

    {{-- Restore Info --}}
    <x-card title="Restauration" icon="settings_backup_restore">
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-6">
            <div class="flex items-start gap-4">
                <span class="material-symbols-outlined text-2xl text-amber-600 dark:text-amber-500">warning</span>
                <div>
                    <h4 class="font-medium text-amber-800 dark:text-amber-200 mb-2">Comment restaurer une sauvegarde ?</h4>
                    <p class="text-sm text-amber-700 dark:text-amber-300 mb-4">
                        La restauration d'une sauvegarde remplacera toutes les données actuelles. Cette opération est irréversible.
                    </p>
                    <ol class="text-sm text-amber-700 dark:text-amber-300 list-decimal list-inside space-y-2">
                        <li>Téléchargez le fichier de sauvegarde souhaité</li>
                        <li>Décompressez l'archive sur votre serveur</li>
                        <li>Importez le fichier SQL dans votre base de données</li>
                        <li>Remplacez les fichiers du dossier storage si nécessaire</li>
                        <li>Videz le cache de l'application</li>
                    </ol>
                    <p class="text-sm text-amber-700 dark:text-amber-300 mt-4">
                        <strong>Conseil :</strong> Effectuez toujours une sauvegarde des données actuelles avant de restaurer une ancienne version.
                    </p>
                </div>
            </div>
        </div>
    </x-card>
</div>
@endsection

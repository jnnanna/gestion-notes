@extends('layouts.app')

@section('title', 'Paramètres Système')

@php
    $breadcrumbs = [
        ['label' => 'Paramètres', 'url' => route('parametres.index')],
        ['label' => 'Système', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6" x-data="{ clearingCache: false, clearingLogs: false }">
    {{-- Alert Warning --}}
    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-amber-600 dark:text-amber-500">warning</span>
            <div>
                <p class="font-medium text-amber-800 dark:text-amber-200">Zone Administrateur</p>
                <p class="text-sm text-amber-700 dark:text-amber-300">Ces paramètres affectent le fonctionnement global du système. Toute modification est journalisée.</p>
            </div>
        </div>
    </div>

    {{-- System Information --}}
    <x-card title="Informations Système" icon="computer">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="flex items-center gap-3 mb-2">
                    <span class="material-symbols-outlined text-blue-500">dns</span>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Version Laravel</span>
                </div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ app()->version() }}</p>
            </div>

            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="flex items-center gap-3 mb-2">
                    <span class="material-symbols-outlined text-purple-500">code</span>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Version PHP</span>
                </div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ PHP_VERSION }}</p>
            </div>

            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="flex items-center gap-3 mb-2">
                    <span class="material-symbols-outlined text-green-500">database</span>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Base de données</span>
                </div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ config('database.default') }}</p>
            </div>

            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="flex items-center gap-3 mb-2">
                    <span class="material-symbols-outlined text-orange-500">memory</span>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Mémoire PHP</span>
                </div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ ini_get('memory_limit') }}</p>
            </div>
        </div>
    </x-card>

    {{-- Cache Management --}}
    <x-card title="Gestion du Cache" icon="cached">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <p class="text-gray-600 dark:text-gray-400">Le cache améliore les performances du système. Videz-le si vous constatez des problèmes d'affichage ou après une mise à jour.</p>
                <p class="text-sm text-gray-500 dark:text-gray-500 mt-2">
                    <span class="font-medium">Driver de cache:</span> {{ config('cache.default') }}
                </p>
            </div>
            <form action="{{ route('parametres.clear-cache') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors"
                        x-bind:disabled="clearingCache"
                        x-on:click="clearingCache = true">
                    <span class="material-symbols-outlined" x-show="!clearingCache">cached</span>
                    <span class="material-symbols-outlined animate-spin" x-show="clearingCache" style="display: none;">progress_activity</span>
                    <span x-text="clearingCache ? 'Nettoyage...' : 'Vider le cache'">Vider le cache</span>
                </button>
            </form>
        </div>
    </x-card>

    {{-- Logs Management --}}
    <x-card title="Gestion des Logs" icon="article">
        <div class="space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <p class="text-gray-600 dark:text-gray-400">Les fichiers de logs contiennent les erreurs et événements du système. Nettoyez-les périodiquement pour libérer de l'espace.</p>
                    <p class="text-sm text-gray-500 dark:text-gray-500 mt-2">
                        <span class="font-medium">Channel de logs:</span> {{ config('logging.default') }}
                    </p>
                </div>
                <form action="{{ route('parametres.clear-logs') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" 
                            class="inline-flex items-center gap-2 px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition-colors"
                            x-bind:disabled="clearingLogs"
                            x-on:click="clearingLogs = true"
                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer tous les fichiers de logs ?')">
                        <span class="material-symbols-outlined" x-show="!clearingLogs">delete_forever</span>
                        <span class="material-symbols-outlined animate-spin" x-show="clearingLogs" style="display: none;">progress_activity</span>
                        <span x-text="clearingLogs ? 'Suppression...' : 'Supprimer les logs'">Supprimer les logs</span>
                    </button>
                </form>
            </div>

            {{-- Logs Preview --}}
            @if(!empty($recentLogs))
            <div class="mt-6">
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Dernières entrées de log</h4>
                <div class="bg-gray-900 rounded-lg p-4 overflow-x-auto max-h-64 overflow-y-auto">
                    <pre class="text-xs text-green-400 font-mono whitespace-pre-wrap">{{ $recentLogs }}</pre>
                </div>
            </div>
            @endif
        </div>
    </x-card>

    {{-- Environment Info --}}
    <x-card title="Environnement" icon="settings_applications">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-4">
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Configuration Application</h4>
                <div class="space-y-2">
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-600 dark:text-gray-400">Environnement</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ app()->environment() }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-600 dark:text-gray-400">Mode Debug</span>
                        <span class="font-medium {{ config('app.debug') ? 'text-red-600' : 'text-green-600' }}">
                            {{ config('app.debug') ? 'Activé' : 'Désactivé' }}
                        </span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-600 dark:text-gray-400">URL Application</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ config('app.url') }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-600 dark:text-gray-400">Timezone</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ config('app.timezone') }}</span>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">Extensions PHP</h4>
                <div class="flex flex-wrap gap-2">
                    @php
                        $extensions = ['pdo', 'mbstring', 'openssl', 'json', 'curl', 'gd', 'fileinfo', 'zip'];
                    @endphp
                    @foreach($extensions as $ext)
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-medium 
                            {{ extension_loaded($ext) ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
                            <span class="material-symbols-outlined text-sm">{{ extension_loaded($ext) ? 'check_circle' : 'cancel' }}</span>
                            {{ $ext }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </x-card>

    {{-- Disk Usage --}}
    <x-card title="Utilisation du Stockage" icon="storage">
        @php
            $storagePath = storage_path();
            $totalSpace = @disk_total_space($storagePath) ?: 0;
            $freeSpace = @disk_free_space($storagePath) ?: 0;
            $usedSpace = $totalSpace - $freeSpace;
            $usedPercent = $totalSpace > 0 ? round(($usedSpace / $totalSpace) * 100, 1) : 0;
        @endphp
        <div class="space-y-4">
            <div class="flex justify-between text-sm">
                <span class="text-gray-600 dark:text-gray-400">Espace utilisé</span>
                <span class="font-medium text-gray-900 dark:text-white">
                    {{ number_format($usedSpace / 1024 / 1024 / 1024, 2) }} Go / {{ number_format($totalSpace / 1024 / 1024 / 1024, 2) }} Go
                </span>
            </div>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-4">
                <div class="h-4 rounded-full transition-all {{ $usedPercent > 90 ? 'bg-red-600' : ($usedPercent > 70 ? 'bg-amber-500' : 'bg-green-500') }}" 
                     style="width: {{ min($usedPercent, 100) }}%"></div>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-500">{{ $usedPercent }}% utilisé</p>
        </div>
    </x-card>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Historique d\'activités')

@php
    $breadcrumbs = [
        ['label' => 'Profil', 'url' => route('profil.index')],
        ['label' => 'Activités', 'url' => null],
    ];
@endphp

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Historique d'activités</h2>
            <p class="text-gray-600 dark:text-gray-400 mt-1">Consultez toutes vos actions récentes sur la plateforme</p>
        </div>
        
        <div class="flex items-center gap-3">
            {{-- Filter --}}
            <form action="{{ route('profil.activites') }}" method="GET" class="flex items-center gap-2">
                <select name="type" 
                        onchange="this.form.submit()"
                        class="px-4 py-2 border border-gray-200 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-[#135bec] focus:border-transparent">
                    <option value="">Tous les types</option>
                    <option value="login" {{ request('type') === 'login' ? 'selected' : '' }}>Connexions</option>
                    <option value="note" {{ request('type') === 'note' ? 'selected' : '' }}>Notes</option>
                    <option value="validation" {{ request('type') === 'validation' ? 'selected' : '' }}>Validations</option>
                    <option value="export" {{ request('type') === 'export' ? 'selected' : '' }}>Exports</option>
                    <option value="import" {{ request('type') === 'import' ? 'selected' : '' }}>Imports</option>
                    <option value="profile" {{ request('type') === 'profile' ? 'selected' : '' }}>Profil</option>
                </select>
            </form>
        </div>
    </div>

    {{-- Activity Timeline --}}
    <x-card>
        @if($activites->count() > 0)
            <div class="relative">
                {{-- Timeline line --}}
                <div class="absolute left-6 top-0 bottom-0 w-0.5 bg-gray-200 dark:bg-gray-700"></div>

                <div class="space-y-6">
                    @foreach($activites as $activite)
                        @php
                            $iconConfig = match($activite->type ?? 'default') {
                                'login' => ['icon' => 'login', 'color' => 'bg-green-500'],
                                'logout' => ['icon' => 'logout', 'color' => 'bg-gray-500'],
                                'note' => ['icon' => 'edit_note', 'color' => 'bg-blue-500'],
                                'validation' => ['icon' => 'verified', 'color' => 'bg-purple-500'],
                                'export' => ['icon' => 'download', 'color' => 'bg-orange-500'],
                                'import' => ['icon' => 'upload', 'color' => 'bg-teal-500'],
                                'profile' => ['icon' => 'person', 'color' => 'bg-pink-500'],
                                'error' => ['icon' => 'error', 'color' => 'bg-red-500'],
                                default => ['icon' => 'info', 'color' => 'bg-gray-400'],
                            };
                        @endphp
                        <div class="relative flex items-start gap-4 pl-12">
                            {{-- Icon --}}
                            <div class="absolute left-0 w-12 flex justify-center">
                                <div class="w-8 h-8 rounded-full {{ $iconConfig['color'] }} flex items-center justify-center shadow-md z-10">
                                    <span class="material-symbols-outlined text-white text-sm">{{ $iconConfig['icon'] }}</span>
                                </div>
                            </div>

                            {{-- Content --}}
                            <div class="flex-1 bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                                <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">
                                            {{ $activite->description }}
                                        </p>
                                        @if($activite->details)
                                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                                {{ $activite->details }}
                                            </p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-sm text-gray-500 dark:text-gray-500">
                                            {{ $activite->created_at->format('d/m/Y H:i') }}
                                        </p>
                                        <p class="text-xs text-gray-400 dark:text-gray-600">
                                            {{ $activite->created_at->diffForHumans() }}
                                        </p>
                                    </div>
                                </div>

                                @if($activite->ip_address || $activite->user_agent)
                                    <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-700 flex flex-wrap items-center gap-4 text-xs text-gray-500 dark:text-gray-500">
                                        @if($activite->ip_address)
                                            <span class="inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-sm">language</span>
                                                {{ $activite->ip_address }}
                                            </span>
                                        @endif
                                        @if($activite->user_agent)
                                            <span class="inline-flex items-center gap-1 truncate max-w-xs">
                                                <span class="material-symbols-outlined text-sm">devices</span>
                                                {{ Str::limit($activite->user_agent, 50) }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Pagination --}}
            <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                {{ $activites->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600">history</span>
                <p class="mt-4 text-gray-500 dark:text-gray-400">Aucune activité enregistrée</p>
                <p class="mt-2 text-sm text-gray-400 dark:text-gray-500">Vos actions sur la plateforme apparaîtront ici.</p>
            </div>
        @endif
    </x-card>

    {{-- Activity Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @php
            $summaryData = [
                ['label' => 'Connexions', 'count' => $stats['logins'] ?? 0, 'icon' => 'login', 'color' => 'green'],
                ['label' => 'Notes saisies', 'count' => $stats['notes'] ?? 0, 'icon' => 'edit_note', 'color' => 'blue'],
                ['label' => 'Validations', 'count' => $stats['validations'] ?? 0, 'icon' => 'verified', 'color' => 'purple'],
                ['label' => 'Exports', 'count' => $stats['exports'] ?? 0, 'icon' => 'download', 'color' => 'orange'],
            ];
        @endphp

        @foreach($summaryData as $item)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-{{ $item['color'] }}-100 dark:bg-{{ $item['color'] }}-900/30 flex items-center justify-center">
                        <span class="material-symbols-outlined text-{{ $item['color'] }}-600 dark:text-{{ $item['color'] }}-400">{{ $item['icon'] }}</span>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $item['count'] }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item['label'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Security Info --}}
    <x-card title="Sessions actives" icon="devices">
        <div class="space-y-4">
            @forelse($sessions ?? [] as $session)
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                            <span class="material-symbols-outlined text-blue-600 dark:text-blue-400">
                                {{ str_contains(strtolower($session->user_agent ?? ''), 'mobile') ? 'phone_android' : 'computer' }}
                            </span>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900 dark:text-white">
                                {{ $session->ip_address }}
                                @if($session->id === session()->getId())
                                    <span class="ml-2 px-2 py-0.5 text-xs bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400 rounded-full">
                                        Session actuelle
                                    </span>
                                @endif
                            </p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Dernière activité: {{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                    @if($session->id !== session()->getId())
                        <form action="{{ route('profil.deconnecter-sessions') }}" method="POST">
                            @csrf
                            <input type="hidden" name="session_id" value="{{ $session->id }}">
                            <button type="submit" 
                                    class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 text-sm font-medium">
                                Déconnecter
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-center text-gray-500 dark:text-gray-400 py-4">
                    Aucune autre session active
                </p>
            @endforelse
        </div>

        @if(!empty($sessions) && count($sessions) > 1)
            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <form action="{{ route('profil.deconnecter-sessions') }}" method="POST">
                    @csrf
                    <input type="hidden" name="all" value="1">
                    <button type="submit" 
                            class="inline-flex items-center gap-2 text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 font-medium"
                            onclick="return confirm('Déconnecter toutes les autres sessions ?')">
                        <span class="material-symbols-outlined text-sm">logout</span>
                        Déconnecter toutes les autres sessions
                    </button>
                </form>
            </div>
        @endif
    </x-card>
</div>
@endsection

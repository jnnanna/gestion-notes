@extends('layouts.app')

@section('title', 'Notifications')
@section('page-title', 'Notifications')

@section('content')
@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Notifications', 'url' => route('notifications.index')],
    ];
@endphp

{{-- Page Header --}}
<div class="mb-8">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-black text-[#0d121b] dark:text-white mb-2">
                Notifications
            </h1>
            <p class="text-[#4c669a] dark:text-gray-400">
                {{ $stats['non_lues'] }} notification(s) non lue(s)
            </p>
        </div>
        
        @if($stats['non_lues'] > 0)
        <div class="flex gap-3">
            <form action="{{ route('notifications.lire-toutes') }}" method="POST">
                @csrf
                <x-button type="submit" variant="secondary" icon="done_all" size="md">
                    Tout marquer comme lu
                </x-button>
            </form>
        </div>
        @endif
    </div>
</div>

{{-- Tabs --}}
<div class="mb-6 border-b border-[#e7ebf3] dark:border-gray-800">
    <div class="flex gap-8">
        <a href="{{ route('notifications.index') }}" class="relative flex items-center gap-2 pb-4 text-sm font-bold text-[#135bec]">
            Toutes
            <x-badge variant="default">{{ $stats['total'] }}</x-badge>
            <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
        </a>
        <a href="{{ route('notifications.non-lues') }}" class="flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] hover:text-[#135bec]">
            Non lues
            <x-badge variant="warning">{{ $stats['non_lues'] }}</x-badge>
        </a>
    </div>
</div>

{{-- Notifications List --}}
<div class="space-y-3">
    @forelse($notifications as $notification)
        @php
            $data = $notification->data;
            $isUnread = is_null($notification->read_at);
            
            // Déterminer l'icône et la couleur selon le type
            $iconMap = [
                'validation' => ['icon' => 'task_alt', 'color' => 'blue'],
                'import' => ['icon' => 'check_circle', 'color' => 'green'],
                'rejet' => ['icon' => 'error', 'color' => 'red'],
                'export' => ['icon' => 'download', 'color' => 'purple'],
                'default' => ['icon' => 'notifications', 'color' => 'gray'],
            ];
            $type = $data['type'] ?? 'default';
            $iconInfo = $iconMap[$type] ?? $iconMap['default'];
        @endphp
        <div class="bg-white dark:bg-[#1a2234] rounded-xl border border-[#e7ebf3] dark:border-gray-800 p-4 hover:shadow-md transition {{ $isUnread ? 'bg-blue-50/30 dark:bg-blue-900/5' : '' }}">
            <div class="flex gap-4">
                <div class="size-12 rounded-xl bg-{{ $iconInfo['color'] }}-100 dark:bg-{{ $iconInfo['color'] }}-900/30 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-{{ $iconInfo['color'] }}-600">{{ $iconInfo['icon'] }}</span>
                </div>
                
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-4 mb-1">
                        <h3 class="font-bold text-[#0d121b] dark:text-white">{{ $data['titre'] ?? 'Notification' }}</h3>
                        @if($isUnread)
                            <span class="size-2 rounded-full bg-blue-600 flex-shrink-0 mt-2"></span>
                        @endif
                    </div>
                    <p class="text-sm text-[#4c669a] dark:text-gray-400 mb-2">{{ $data['message'] ?? '' }}</p>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-[#4c669a] dark:text-gray-500">{{ $notification->created_at->diffForHumans() }}</span>
                        <div class="flex gap-2">
                            @if($isUnread)
                                <form action="{{ route('notifications.lire', $notification->id) }}" method="POST">
                                    @csrf
                                    <button class="text-xs font-medium text-[#135bec] hover:underline">Marquer comme lu</button>
                                </form>
                            @endif
                            <form action="{{ route('notifications.destroy', $notification->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs font-medium text-red-600 hover:underline">Supprimer</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="bg-white dark:bg-[#1a2234] rounded-xl border border-[#e7ebf3] dark:border-gray-800 p-12">
            <div class="flex flex-col items-center justify-center">
                <span class="material-symbols-outlined text-6xl text-gray-300 dark:text-gray-600 mb-4">notifications_off</span>
                <p class="text-[#4c669a] dark:text-gray-400 text-lg mb-2">Aucune notification</p>
                <p class="text-sm text-[#4c669a] dark:text-gray-500">Vous n'avez pas de notifications pour le moment.</p>
            </div>
        </div>
    @endforelse
</div>

{{-- Pagination --}}
@if($notifications->hasPages())
<div class="mt-6">
    {{ $notifications->withQueryString()->links() }}
</div>
@endif
@endsection
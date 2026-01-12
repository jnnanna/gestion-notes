@extends('layouts.app')

@section('title', 'Tableau de Bord')
@section('page-title', 'Tableau de Bord')

@section('content')
{{-- Welcome Message --}}
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-bold text-[#0d121b] dark:text-white tracking-tight">
        Bonjour, {{ auth()->user()->name }}
    </h1>
    <p class="text-[#4c669a] dark:text-gray-400 mt-1">
        Voici l'aperçu de votre espace de gestion des notes.
    </p>
</div>

{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <x-stat-card 
        title="Feuilles Scannées" 
        :value="$stats['feuilles_scannees']" 
        icon="description" 
        iconBg="blue"
        subtitle="Total importations terminées"
    />
    
    <x-stat-card 
        title="Modules Actifs" 
        :value="$stats['modules_actifs']" 
        icon="view_module" 
        iconBg="purple"
        subtitle="En cours"
    />
    
    <x-stat-card 
        title="Validations Requises" 
        :value="$stats['validations_requises']" 
        icon="pending_actions" 
        iconBg="orange"
        subtitle="En attente de traitement"
    />
    
    <x-stat-card 
        title="Alertes Système" 
        :value="$stats['alertes_systeme']" 
        icon="warning" 
        iconBg="red"
        subtitle="Nécessite votre attention"
    />
</div>

{{-- Two Column Layout --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
    {{-- Left Column (2/3) --}}
    <div class="xl:col-span-2 space-y-8">
        {{-- Recent Activities Table --}}
        <x-card title="Activités Récentes" :padding="false">
            <x-slot name="title">
                <div class="flex items-center justify-between w-full">
                    <h3 class="text-lg font-bold text-[#0d121b] dark:text-white">Activités Récentes</h3>
                    <a href="{{ route('feuilles-notes.index') }}" class="text-sm font-medium text-[#135bec] hover:text-[#0f4bc4] transition">
                        Tout voir
                    </a>
                </div>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#f8f9fc] dark:bg-gray-800/50 text-[#4c669a] dark:text-gray-400 text-xs uppercase tracking-wider">
                            <th class="px-6 py-4 font-medium">Module</th>
                            <th class="px-6 py-4 font-medium">Professeur</th>
                            <th class="px-6 py-4 font-medium">Date</th>
                            <th class="px-6 py-4 font-medium">Statut</th>
                            <th class="px-6 py-4 font-medium text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7ebf3] dark:divide-gray-800">
                        @forelse($activites as $activite)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="size-8 rounded bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-[#135bec] font-bold text-xs">
                                            {{ strtoupper($activite['code']) }}
                                        </div>
                                        <span class="text-sm font-medium text-[#0d121b] dark:text-white">
                                            {{ $activite['module'] }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-[#4c669a] dark:text-gray-400">
                                    {{ $activite['professeur'] }}
                                </td>
                                <td class="px-6 py-4 text-sm text-[#4c669a] dark:text-gray-400">
                                    {{ $activite['date'] }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $variants = [
                                            'valide' => 'success',
                                            'en_attente' => 'warning',
                                            'erreur' => 'danger',
                                        ];
                                        $labels = [
                                            'valide' => 'Validé',
                                            'en_attente' => 'En attente',
                                            'erreur' => 'Erreur',
                                        ];
                                    @endphp
                                    <x-badge :variant="$variants[$activite['statut']] ?? 'info'" dot>
                                        {{ $labels[$activite['statut']] ?? 'Inconnu' }}
                                    </x-badge>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('feuilles-notes.show', $activite['id']) }}" class="text-[#4c669a] hover:text-[#135bec] transition">
                                        <span class="material-symbols-outlined text-[20px]">visibility</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-[#4c669a] dark:text-gray-400">
                                    <span class="material-symbols-outlined text-5xl mb-2 block opacity-30">inbox</span>
                                    <p>Aucune activité récente</p>
                                    <a href="{{ route('feuilles-notes.create') }}" class="text-sm text-[#135bec] hover:underline mt-2 inline-block">
                                        Créer une feuille de notes
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{-- Chart Section - Distribution des Moyennes --}}
        <x-card title="Répartition des Moyennes">
            <x-slot name="title">
                <div class="flex items-center justify-between w-full">
                    <h3 class="text-lg font-bold text-[#0d121b] dark:text-white">Répartition des Moyennes</h3>
                </div>
            </x-slot>

            @if(!empty($repartitionStatuts) && array_sum($repartitionStatuts) > 0)
                @php
                    $maxValue = max($repartitionStatuts) ?: 1;
                    $colors = ['0-8' => 'bg-red-500', '8-10' => 'bg-orange-500', '10-12' => 'bg-yellow-500', '12-14' => 'bg-green-500', '14-20' => 'bg-emerald-500'];
                @endphp
                <div class="relative w-full h-48 flex items-end justify-between gap-2 px-2">
                    {{-- Grid Lines --}}
                    <div class="absolute inset-0 flex flex-col justify-between z-0 pointer-events-none">
                        @for($i = 0; $i < 5; $i++)
                            <div class="w-full h-px bg-gray-100 dark:bg-gray-800"></div>
                        @endfor
                    </div>

                    {{-- Bars --}}
                    @foreach($repartitionStatuts as $tranche => $count)
                        @php
                            $height = $maxValue > 0 ? ($count / $maxValue) * 100 : 0;
                            $percent = array_sum($repartitionStatuts) > 0 ? round(($count / array_sum($repartitionStatuts)) * 100) : 0;
                        @endphp
                        <div class="relative z-10 w-full flex flex-col items-center">
                            <div class="w-full {{ $colors[$tranche] ?? 'bg-blue-500' }} rounded-t-sm hover:opacity-80 transition-all cursor-pointer group" 
                                 style="height: {{ max($height, 2) }}%;">
                                <div class="absolute -top-8 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-xs px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition whitespace-nowrap z-20">
                                    {{ $count }} ({{ $percent }}%)
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between px-2 text-xs text-[#4c669a] font-medium mt-4">
                    @foreach(array_keys($repartitionStatuts) as $tranche)
                        <span>{{ $tranche }}</span>
                    @endforeach
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-12 text-[#4c669a]">
                    <span class="material-symbols-outlined text-5xl mb-2 opacity-30">bar_chart</span>
                    <p>Aucune donnée de notes disponible</p>
                </div>
            @endif
        </x-card>
    </div>

    {{-- Right Column (1/3) --}}
    <div class="space-y-8">
        {{-- Quick Actions --}}
        <div class="flex flex-col gap-4">
            <h3 class="text-lg font-bold text-[#0d121b] dark:text-white px-1">Actions Rapides</h3>
            <div class="grid grid-cols-1 gap-3">
                <a href="{{ route('importation.index') }}" class="group flex items-center p-4 bg-[#135bec] text-white rounded-xl shadow-lg shadow-blue-200 dark:shadow-none hover:shadow-xl hover:bg-[#0f4bc4] transition-all">
                    <div class="bg-white/20 p-3 rounded-lg mr-4 group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[24px]">add_a_photo</span>
                    </div>
                    <div class="text-left">
                        <p class="font-bold text-lg leading-tight">Nouveau Scan</p>
                        <p class="text-blue-100 text-xs mt-0.5">Démarrer numérisation</p>
                    </div>
                    <span class="material-symbols-outlined ml-auto opacity-70">arrow_forward</span>
                </a>

                <a href="{{ route('feuilles-notes.create') }}" class="group flex items-center p-4 bg-white dark:bg-[#1a2234] border border-[#e7ebf3] dark:border-gray-800 rounded-xl hover:border-[#135bec]/50 dark:hover:border-[#135bec]/50 transition-all text-[#0d121b] dark:text-white">
                    <div class="bg-green-50 dark:bg-green-900/20 text-green-600 p-3 rounded-lg mr-4 group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[24px]">note_add</span>
                    </div>
                    <div class="text-left">
                        <p class="font-bold text-base leading-tight">Nouvelle Feuille</p>
                        <p class="text-[#4c669a] dark:text-gray-400 text-xs mt-0.5">Créer feuille de notes</p>
                    </div>
                </a>

                <a href="{{ route('exportation.index') }}" class="group flex items-center p-4 bg-white dark:bg-[#1a2234] border border-[#e7ebf3] dark:border-gray-800 rounded-xl hover:border-[#135bec]/50 dark:hover:border-[#135bec]/50 transition-all text-[#0d121b] dark:text-white">
                    <div class="bg-purple-50 dark:bg-purple-900/20 text-purple-600 p-3 rounded-lg mr-4 group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[24px]">assessment</span>
                    </div>
                    <div class="text-left">
                        <p class="font-bold text-base leading-tight">Générer Rapport</p>
                        <p class="text-[#4c669a] dark:text-gray-400 text-xs mt-0.5">Exporter les données</p>
                    </div>
                </a>

                @if($stats['validations_requises'] > 0)
                <a href="{{ route('validation.index') }}" class="group flex items-center p-4 bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-xl hover:border-orange-400 transition-all text-[#0d121b] dark:text-white">
                    <div class="bg-orange-100 dark:bg-orange-900/40 text-orange-600 p-3 rounded-lg mr-4 group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[24px]">task_alt</span>
                    </div>
                    <div class="text-left">
                        <p class="font-bold text-base leading-tight">Valider ({{ $stats['validations_requises'] }})</p>
                        <p class="text-orange-600 dark:text-orange-400 text-xs mt-0.5">Feuilles en attente</p>
                    </div>
                </a>
                @endif
            </div>
        </div>

        {{-- Recent Alerts --}}
        <x-card>
            <x-slot name="title">
                <div class="flex items-center justify-between w-full">
                    <h3 class="text-base font-bold text-[#0d121b] dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-orange-500">notifications_active</span>
                        Alertes Récentes
                    </h3>
                    @if(count($alertes) > 0)
                        <x-badge variant="warning">{{ count($alertes) }}</x-badge>
                    @endif
                </div>
            </x-slot>

            <div class="space-y-3">
                @forelse($alertes as $alerte)
                    @php
                        $bgColors = [
                            'orange' => 'bg-orange-50 dark:bg-orange-900/10 border-orange-100 dark:border-orange-900/20',
                            'red' => 'bg-red-50 dark:bg-red-900/10 border-red-100 dark:border-red-900/20',
                            'yellow' => 'bg-yellow-50 dark:bg-yellow-900/10 border-yellow-100 dark:border-yellow-900/20',
                        ];
                        $iconColors = [
                            'orange' => 'text-orange-600',
                            'red' => 'text-red-600',
                            'yellow' => 'text-yellow-600',
                        ];
                    @endphp
                    <div class="flex gap-3 items-start p-3 rounded-lg border {{ $bgColors[$alerte['type']] ?? $bgColors['orange'] }}">
                        <span class="material-symbols-outlined {{ $iconColors[$alerte['type']] ?? 'text-orange-600' }} text-[20px] mt-0.5">
                            {{ $alerte['icon'] }}
                        </span>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-[#0d121b] dark:text-white">{{ $alerte['titre'] }}</p>
                            <p class="text-xs text-[#4c669a] dark:text-gray-400 mt-1">{{ $alerte['message'] }}</p>
                            @if(isset($alerte['action']) && isset($alerte['action_url']))
                                <a href="{{ $alerte['action_url'] }}" class="text-xs font-bold {{ $iconColors[$alerte['type']] ?? 'text-orange-600' }} mt-2 hover:underline inline-block">
                                    {{ $alerte['action'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6 text-[#4c669a]">
                        <span class="material-symbols-outlined text-4xl mb-2 opacity-30">check_circle</span>
                        <p class="text-sm">Aucune alerte</p>
                        <p class="text-xs mt-1">Tout fonctionne normalement</p>
                    </div>
                @endforelse
            </div>
        </x-card>

        {{-- Stats rapides --}}
        <x-card title="Statistiques Rapides">
            <div class="space-y-4">
                @php
                    $statsRapides = [
                        ['label' => 'Étudiants inscrits', 'value' => \App\Models\Etudiant::count(), 'icon' => 'school'],
                        ['label' => 'Notes saisies', 'value' => \App\Models\Note::count(), 'icon' => 'edit_note'],
                        ['label' => 'Feuilles validées', 'value' => \App\Models\FeuilleNote::where('statut', 'valide')->count(), 'icon' => 'verified'],
                        ['label' => 'Exports générés', 'value' => \App\Models\Export::count(), 'icon' => 'download'],
                    ];
                @endphp
                @foreach($statsRapides as $stat)
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#4c669a] text-[20px]">{{ $stat['icon'] }}</span>
                            <span class="text-sm text-[#4c669a] dark:text-gray-400">{{ $stat['label'] }}</span>
                        </div>
                        <span class="font-bold text-[#0d121b] dark:text-white">{{ number_format($stat['value']) }}</span>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
</div>
@endsection

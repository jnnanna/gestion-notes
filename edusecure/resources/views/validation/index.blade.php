@extends('layouts.app')

@section('title', 'Validation des Notes')
@section('page-title', 'Validation des Notes')

@section('content')
@php
    $breadcrumbs = [
        ['label' => 'Accueil', 'url' => route('dashboard')],
        ['label' => 'Validation', 'url' => route('validation.index')],
    ];
    
    // Construire les options dynamiques
    $filiereOptions = ['' => 'Toutes les filières'];
    foreach($filieres ?? [] as $filiere) {
        $filiereOptions[$filiere->id] = $filiere->nom;
    }
    
    $moduleOptions = ['' => 'Tous les modules'];
    foreach($modules ?? [] as $module) {
        $moduleOptions[$module->id] = $module->nom;
    }
    
    $enseignantOptions = ['' => 'Tous les enseignants'];
    foreach($enseignants ?? [] as $enseignant) {
        $enseignantOptions[$enseignant->id] = $enseignant->name;
    }
@endphp

{{-- Page Header --}}
<div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-3 mb-3">
                <div class="size-12 rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center text-white shadow-lg shadow-orange-500/20">
                    <span class="material-symbols-outlined text-2xl icon-filled">task_alt</span>
                </div>
                <div>
                    <h1 class="text-3xl font-black tracking-tight text-[#0d121b] dark:text-white">
                        Validation des Notes
                    </h1>
                </div>
            </div>
            <p class="text-[#4c669a] dark:text-gray-400 text-lg leading-relaxed">
                Validez ou rejetez les feuilles de notes soumises par les enseignants
            </p>
        </div>
        <div class="flex gap-3" x-data="{ selectedFeuilles: [], showFilters: false }">
            <x-button variant="secondary" icon="filter_list" size="md" @click="showFilters = !showFilters">
                Filtres avancés
            </x-button>
            <form action="{{ route('validation.valider-selection') }}" method="POST" id="validationForm">
                @csrf
                <input type="hidden" name="feuilles" id="selectedFeuilles" value="">
                <x-button variant="primary" icon="done_all" size="md" type="submit" 
                    onclick="document.getElementById('selectedFeuilles').value = JSON.stringify(Array.from(document.querySelectorAll('input[name=\'feuille_check\']:checked')).map(cb => cb.value)); return confirm('Valider les feuilles sélectionnées ?');">
                    Valider la sélection
                </x-button>
            </form>
        </div>
    </div>
</div>

{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <x-stat-card 
        title="En attente" 
        value="{{ $stats['en_attente'] }}" 
        icon="pending_actions" 
        iconBg="orange"
        subtitle="À traiter"
    />
    
    <x-stat-card 
        title="Validées aujourd'hui" 
        value="{{ $stats['validees_today'] }}" 
        icon="check_circle" 
        iconBg="green"
        trend="{{ $stats['validees_today'] > 0 ? 'up' : '' }}"
        trendValue="{{ $stats['validees_today'] > 0 ? '+' . $stats['validees_today'] : '' }}"
        subtitle="Ce jour"
    />
    
    <x-stat-card 
        title="Rejetées" 
        value="{{ $stats['rejetees'] }}" 
        icon="cancel" 
        iconBg="red"
        subtitle="Erreurs détectées"
    />
    
    <x-stat-card 
        title="Temps moyen" 
        value="{{ $stats['temps_moyen'] }}min" 
        icon="schedule" 
        iconBg="blue"
        subtitle="Par validation"
    />
</div>

{{-- Filters Bar --}}
<div class="bg-white dark:bg-[#1a2234] border border-[#e7ebf3] dark:border-gray-800 rounded-xl p-5 shadow-sm mb-6">
    <form method="GET" action="{{ route('validation.index') }}">
        @if($tab !== 'en_attente')
            <input type="hidden" name="tab" value="{{ $tab }}">
        @endif
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <x-select 
                name="filiere_filter" 
                label="Filière"
                :options="$filiereOptions"
                value="{{ request('filiere_filter') }}"
            />
            
            <x-select 
                name="module_filter" 
                label="Module"
                :options="$moduleOptions"
                value="{{ request('module_filter') }}"
            />
            
            <x-select 
                name="enseignant_filter" 
                label="Enseignant"
                :options="$enseignantOptions"
                value="{{ request('enseignant_filter') }}"
            />
            
            <x-select 
                name="priorite_filter" 
                label="Priorité"
                :options="[
                    '' => 'Toutes',
                    'urgent' => 'Urgent',
                    'normale' => 'Normale',
                ]"
                value="{{ request('priorite_filter') }}"
            />
        </div>
        
        <div class="flex items-center justify-end gap-3 mt-4">
            <a href="{{ route('validation.index', ['tab' => $tab]) }}" class="text-sm font-medium text-[#4c669a] hover:text-[#0d121b] dark:hover:text-white transition">
                Réinitialiser
            </a>
            <x-button type="submit" variant="secondary" size="sm" icon="search">
                Appliquer les filtres
            </x-button>
        </div>
    </form>
</div>

{{-- Tabs --}}
<div class="mb-6 border-b border-[#e7ebf3] dark:border-gray-800">
    <div class="flex gap-8 overflow-x-auto">
        <a href="{{ route('validation.index') }}" class="relative flex items-center gap-2 pb-4 text-sm font-medium {{ $tab === 'en_attente' ? 'text-[#135bec] font-bold' : 'text-[#4c669a] dark:text-gray-400 hover:text-[#135bec]' }} whitespace-nowrap transition-colors">
            <span class="material-symbols-outlined">pending_actions</span>
            En attente
            <x-badge variant="warning">{{ $stats['en_attente'] }}</x-badge>
            @if($tab === 'en_attente')
                <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
            @endif
        </a>
        <a href="{{ route('validation.index', ['tab' => 'validees']) }}" class="relative group flex items-center gap-2 pb-4 text-sm font-medium {{ $tab === 'validees' ? 'text-[#135bec] font-bold' : 'text-[#4c669a] dark:text-gray-400 hover:text-[#135bec]' }} whitespace-nowrap transition-colors">
            <span class="material-symbols-outlined group-hover:text-[#135bec]">check_circle</span>
            Validées
            <x-badge variant="success">{{ $stats['validees_total'] }}</x-badge>
            @if($tab === 'validees')
                <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
            @endif
        </a>
        <a href="{{ route('validation.index', ['tab' => 'rejetees']) }}" class="relative group flex items-center gap-2 pb-4 text-sm font-medium {{ $tab === 'rejetees' ? 'text-[#135bec] font-bold' : 'text-[#4c669a] dark:text-gray-400 hover:text-[#135bec]' }} whitespace-nowrap transition-colors">
            <span class="material-symbols-outlined group-hover:text-[#135bec]">cancel</span>
            Rejetées
            <x-badge variant="danger">{{ $stats['rejetees'] }}</x-badge>
            @if($tab === 'rejetees')
                <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
            @endif
        </a>
        <a href="{{ route('validation.index', ['tab' => 'toutes']) }}" class="relative group flex items-center gap-2 pb-4 text-sm font-medium {{ $tab === 'toutes' ? 'text-[#135bec] font-bold' : 'text-[#4c669a] dark:text-gray-400 hover:text-[#135bec]' }} whitespace-nowrap transition-colors">
            <span class="material-symbols-outlined group-hover:text-[#135bec]">list</span>
            Toutes
            @if($tab === 'toutes')
                <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
            @endif
        </a>
    </div>
</div>

{{-- Feuilles List --}}
<div class="space-y-4">
    @forelse($feuillesEnAttente as $feuille)
        @php
            // Calculer les stats de la feuille
            $notesCollection = $feuille->notes;
            $moyenne = $notesCollection->count() > 0 ? round($notesCollection->avg('moyenne') ?? 0, 2) : 0;
            $tauxReussite = $notesCollection->count() > 0 ? round($notesCollection->where('moyenne', '>=', 10)->count() / $notesCollection->count() * 100) : 0;
            $confianceOcr = $feuille->confiance_ocr ?? 0;
            
            // Déterminer le badge de statut
            $statutBadge = match($feuille->statut?->value) {
                'soumis' => ['variant' => 'warning', 'label' => 'En attente'],
                'valide' => ['variant' => 'success', 'label' => 'Validé'],
                'rejete' => ['variant' => 'danger', 'label' => 'Rejeté'],
                'verrouille' => ['variant' => 'default', 'label' => 'Verrouillé'],
                default => ['variant' => 'secondary', 'label' => 'Brouillon']
            };
        @endphp
        <x-card :padding="false">
            <div class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    {{-- Left: Info --}}
                    <div class="flex items-start gap-4 flex-1">
                        <div class="size-14 rounded-xl bg-gradient-to-br from-blue-100 to-blue-50 dark:from-blue-900/30 dark:to-blue-900/10 flex items-center justify-center flex-shrink-0 border border-blue-200 dark:border-blue-800">
                            <span class="material-symbols-outlined text-[#135bec] text-2xl">description</span>
                        </div>
                        
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3 mb-2 flex-wrap">
                                <h3 class="text-lg font-bold text-[#0d121b] dark:text-white">
                                    {{ $feuille->module?->nom ?? 'Module inconnu' }}
                                </h3>
                                <x-badge variant="info">{{ $feuille->code }}</x-badge>
                                @if($feuille->priorite === 'urgent')
                                    <x-badge variant="danger" icon="priority_high">Urgent</x-badge>
                                @endif
                            </div>
                            
                            <div class="flex flex-wrap items-center gap-4 text-sm text-[#4c669a] dark:text-gray-400 mb-3">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">school</span>
                                    {{ $feuille->module?->filiere?->nom ?? 'N/A' }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">person</span>
                                    {{ $feuille->enseignant?->name ?? 'N/A' }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                                    {{ $feuille->date_examen?->format('d/m/Y') ?? '-' }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">groups</span>
                                    {{ $feuille->notes_count }} étudiants
                                </span>
                            </div>
                            
                            <div class="flex items-center gap-2">
                                <x-badge :variant="$statutBadge['variant']" dot>{{ $statutBadge['label'] }}</x-badge>
                                @if($feuille->soumis_at)
                                    <span class="text-xs text-[#4c669a] dark:text-gray-400">
                                        Soumis {{ $feuille->soumis_at->diffForHumans() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Right: Stats & Actions --}}
                    <div class="flex flex-col items-end gap-4 flex-shrink-0">
                        {{-- Quick Stats --}}
                        <div class="grid grid-cols-3 gap-3">
                            <div class="text-center px-3 py-2 bg-green-50 dark:bg-green-900/10 rounded-lg border border-green-100 dark:border-green-900/20">
                                <p class="text-xs text-green-700 dark:text-green-400 mb-1">Moyenne</p>
                                <p class="text-lg font-bold text-green-600">{{ number_format($moyenne, 2) }}</p>
                            </div>
                            <div class="text-center px-3 py-2 bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-100 dark:border-blue-900/20">
                                <p class="text-xs text-blue-700 dark:text-blue-400 mb-1">Réussite</p>
                                <p class="text-lg font-bold text-[#135bec]">{{ $tauxReussite }}%</p>
                            </div>
                            <div class="text-center px-3 py-2 bg-purple-50 dark:bg-purple-900/10 rounded-lg border border-purple-100 dark:border-purple-900/20">
                                <p class="text-xs text-purple-700 dark:text-purple-400 mb-1">Conf.</p>
                                <p class="text-lg font-bold text-purple-600">{{ $confianceOcr }}%</p>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex gap-2">
                            <a href="{{ route('validation.show', $feuille) }}" class="px-4 py-2 rounded-lg bg-[#135bec] text-white text-sm font-medium hover:bg-[#0f4bc4] transition flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">visibility</span>
                                Examiner
                            </a>
                            <div class="relative" x-data="{ open: false }">
                                <button 
                                    @click="open = !open"
                                    class="p-2 rounded-lg border border-[#e7ebf3] dark:border-gray-700 text-[#4c669a] hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition"
                                >
                                    <span class="material-symbols-outlined text-[20px]">more_vert</span>
                                </button>
                                <div 
                                    x-show="open" 
                                    @click.away="open = false"
                                    x-transition
                                    class="absolute right-0 mt-2 w-48 bg-white dark:bg-[#1a2234] rounded-lg shadow-xl border border-[#e7ebf3] dark:border-gray-800 py-2 z-10"
                                    style="display: none;"
                                >
                                    @if($feuille->statut?->value === 'soumis')
                                        <form action="{{ route('validation.valider', $feuille) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-green-600 hover:bg-green-50 dark:hover:bg-green-900/10">
                                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                                Valider rapidement
                                            </button>
                                        </form>
                                        <form action="{{ route('validation.rejeter', $feuille) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/10">
                                                <span class="material-symbols-outlined text-[18px]">cancel</span>
                                                Rejeter
                                            </button>
                                        </form>
                                        <hr class="my-2 border-[#e7ebf3] dark:border-gray-700">
                                    @endif
                                    <a href="{{ route('feuilles-notes.historique', $feuille) }}" class="flex items-center gap-2 px-4 py-2 text-sm text-[#4c669a] hover:bg-[#f8f9fc] dark:hover:bg-gray-800">
                                        <span class="material-symbols-outlined text-[18px]">history</span>
                                        Voir historique
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-card>
    @empty
        {{-- Empty State --}}
        <div class="text-center py-16">
            <div class="size-20 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center mx-auto mb-4">
                <span class="material-symbols-outlined text-4xl text-[#4c669a]">
                    {{ $tab === 'en_attente' ? 'check_circle' : ($tab === 'rejetees' ? 'cancel' : 'description') }}
                </span>
            </div>
            <h3 class="text-xl font-bold text-[#0d121b] dark:text-white mb-2">
                @switch($tab)
                    @case('en_attente')
                        Aucune feuille en attente
                        @break
                    @case('validees')
                        Aucune feuille validée
                        @break
                    @case('rejetees')
                        Aucune feuille rejetée
                        @break
                    @default
                        Aucune feuille trouvée
                @endswitch
            </h3>
            <p class="text-[#4c669a] dark:text-gray-400 mb-4">
                @switch($tab)
                    @case('en_attente')
                        Toutes les feuilles soumises ont été traitées.
                        @break
                    @case('validees')
                        Aucune feuille n'a encore été validée.
                        @break
                    @case('rejetees')
                        Aucune feuille n'a été rejetée.
                        @break
                    @default
                        Aucune feuille ne correspond à vos critères.
                @endswitch
            </p>
            @if(request()->hasAny(['filiere_filter', 'module_filter', 'enseignant_filter', 'priorite_filter']))
                <a href="{{ route('validation.index', ['tab' => $tab]) }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#135bec] hover:text-[#0f4bc4]">
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                    Réinitialiser les filtres
                </a>
            @endif
        </div>
    @endforelse
</div>

{{-- Pagination --}}
@if($feuillesEnAttente->hasPages())
    <div class="mt-8">
        {{ $feuillesEnAttente->withQueryString()->links() }}
    </div>
@endif
@endsection
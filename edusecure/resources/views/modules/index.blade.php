@extends('layouts.app')

@section('title', 'Gestion des Modules')
@section('page-title', 'Gestion des Modules')

@section('content')
    @php
        $breadcrumbs = [
            ['label' => 'Accueil', 'url' => route('dashboard')],
            ['label' => 'Modules', 'url' => route('modules.index')],
        ];
    @endphp

    {{-- Page Heading & Actions --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
        <div class="max-w-2xl">
            <h1 class="text-3xl md:text-4xl font-black tracking-tight text-[#0d121b] dark:text-white mb-2">
                Configuration Académique
            </h1>
            <p class="text-[#4c669a] dark:text-gray-400 text-lg leading-relaxed">
                Créez et organisez les structures académiques, gérez les programmes et assignez les équipes pédagogiques.
            </p>
        </div>
        <div class="flex gap-3">
            <div x-data="{ showImportModal: false }">
                <x-button variant="secondary" icon="upload_file" size="md" @click="showImportModal = true">
                    Importer CSV
                </x-button>
                
                <!-- Modal Import -->
                <div x-show="showImportModal" 
                     x-transition
                     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" 
                     style="display: none;">
                    <div class="bg-white dark:bg-[#1a2234] rounded-xl shadow-xl max-w-md w-full mx-4 p-6">
                        <h3 class="text-lg font-bold text-[#0d121b] dark:text-white mb-4">Importer des modules</h3>
                        <form action="{{ route('modules.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-[#4c669a] dark:text-gray-400 mb-2">
                                    Fichier CSV
                                </label>
                                <input type="file" name="file" accept=".csv,.txt" required
                                       class="w-full rounded-lg border border-[#e7ebf3] dark:border-gray-700 p-2 text-sm" />
                                <p class="text-xs text-[#4c669a] dark:text-gray-400 mt-1">
                                    Format: code; nom; filiere_code; semestre_code; coefficient; volume_horaire
                                </p>
                            </div>
                            <div class="flex justify-end gap-3">
                                <x-button type="button" variant="secondary" size="sm" @click="showImportModal = false">
                                    Annuler
                                </x-button>
                                <x-button type="submit" variant="primary" size="sm" icon="upload">
                                    Importer
                                </x-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <a href="{{ route('modules.export') }}">
                <x-button variant="secondary" icon="download" size="md">
                    Exporter CSV
                </x-button>
            </a>
            <a href="{{ route('modules.create') }}">
                <x-button variant="primary" icon="add" size="md">
                    Nouveau Module
                </x-button>
            </a>
        </div>
    </div>

    {{-- Tabs Navigation --}}
    <div class="mb-6 border-b border-[#e7ebf3] dark:border-gray-800">
        <div class="flex gap-8">
            <a href="{{ route('modules.index') }}"
                class="relative flex items-center gap-2 pb-4 text-sm font-bold text-[#135bec]">
                <span class="material-symbols-outlined">view_module</span>
                Modules
                <span class="absolute bottom-0 left-0 h-0.5 w-full bg-[#135bec]"></span>
            </a>
            <a href="{{ route('filieres.index') }}"
                class="group flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] dark:text-gray-400 hover:text-[#135bec] transition-colors">
                <span class="material-symbols-outlined group-hover:text-[#135bec]">schema</span>
                Filières
            </a>
            <a href="{{ route('departements.index') }}"
                class="group flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] dark:text-gray-400 hover:text-[#135bec] transition-colors">
                <span class="material-symbols-outlined group-hover:text-[#135bec]">corporate_fare</span>
                Départements
            </a>
            <a href="{{ route('semestres.index') }}"
                class="group flex items-center gap-2 pb-4 text-sm font-medium text-[#4c669a] dark:text-gray-400 hover:text-[#135bec] transition-colors">
                <span class="material-symbols-outlined group-hover:text-[#135bec]">calendar_month</span>
                Semestres
            </a>
        </div>
    </div>

    @php
        $semestreOptions = collect($semestres ?? [])->pluck('code', 'id')->toArray();
        $filiereOptions = collect($filieres ?? [])->pluck('nom', 'id')->toArray();
    @endphp

    {{-- Dashboard Split View --}}
    <div
        x-data="{
            panelOpen: false,
            emptySelected() {
                return {
                    id: null,
                    code: '',
                    nom: '',
                    semestre_id: '',
                    filiere_id: '',
                    responsable_id: null,
                    responsable_name: '',
                    actif: false,
                }
            },
            selected: null,
            init() { this.selected = this.emptySelected() },
            selectModule(module) {
                this.selected = Object.assign(this.emptySelected(), module)
                this.panelOpen = true
            },
            closePanel() {
                this.panelOpen = false
                this.selected = this.emptySelected()
            }
        }"
        class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
    >
         {{-- Left Column: Data Table (8 cols) --}}
         <div class="lg:col-span-8 flex flex-col gap-4">
            {{-- Toolbar --}}
            <div class="flex flex-wrap items-center justify-between gap-4 p-1 rounded-xl">
                <label class="relative flex-1 min-w-[280px]">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-[#4c669a] dark:text-gray-400">
                        <span class="material-symbols-outlined">search</span>
                    </span>
                    <input type="text"
                        class="w-full rounded-lg border-none bg-white dark:bg-[#1a2234] py-2.5 pl-10 pr-4 text-sm font-medium text-[#0d121b] dark:text-white placeholder-[#4c669a] dark:placeholder-gray-400 shadow-sm ring-1 ring-[#e7ebf3] dark:ring-gray-800 focus:ring-2 focus:ring-[#135bec]"
                        placeholder="Rechercher par code, nom ou responsable..." />
                </label>
                <div class="flex items-center gap-2">
                    <button
                        class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-[#4c669a] dark:text-gray-400 bg-white dark:bg-[#1a2234] rounded-lg ring-1 ring-[#e7ebf3] dark:ring-gray-800 hover:bg-[#f8f9fc] dark:hover:bg-gray-800">
                        <span class="material-symbols-outlined text-[18px]">filter_list</span>
                        Filtres
                    </button>
                    <button
                        class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-[#4c669a] dark:text-gray-400 bg-white dark:bg-[#1a2234] rounded-lg ring-1 ring-[#e7ebf3] dark:ring-gray-800 hover:bg-[#f8f9fc] dark:hover:bg-gray-800">
                        <span class="material-symbols-outlined text-[18px]">sort</span>
                        Trier
                    </button>
                </div>
            </div>

            {{-- Table Card --}}
            <div
                class="overflow-hidden rounded-xl border border-[#e7ebf3] dark:border-gray-800 bg-white dark:bg-[#1a2234] shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-[#e7ebf3] dark:border-gray-800 bg-[#f8f9fc] dark:bg-gray-800/50">
                            <tr>
                                <th class="px-6 py-4 font-semibold text-[#4c669a] dark:text-gray-400 w-[80px]">Code</th>
                                <th class="px-6 py-4 font-semibold text-[#4c669a] dark:text-gray-400">Module</th>
                                <th class="px-6 py-4 font-semibold text-[#4c669a] dark:text-gray-400">Responsable</th>
                                <th class="px-6 py-4 font-semibold text-[#4c669a] dark:text-gray-400">Semestre</th>
                                <th class="px-6 py-4 font-semibold text-[#4c669a] dark:text-gray-400">Statut</th>
                                <th class="px-6 py-4 font-semibold text-[#4c669a] dark:text-gray-400 text-right">Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7ebf3] dark:divide-gray-800">
                            @forelse($modules as $module)
                                @php
                                    $modulePayload = [
                                        'id' => $module->id,
                                        'code' => $module->code,
                                        'nom' => $module->nom,
                                        'semestre_id' => $module->semestre_id,
                                        'filiere_id' => $module->filiere_id,
                                        'responsable_id' => $module->responsable_id,
                                        'responsable_name' => $module->responsable?->name ?? '',
                                        'actif' => (bool) $module->actif,
                                    ];
                                @endphp
                                 <tr
                                    @click="selectModule(@js($modulePayload))"
                                    class="group hover:bg-[#135bec]/5 transition-colors cursor-pointer border-l-4 border-l-transparent hover:border-l-[#135bec]"
                                    :class="selected.id === {{ $module->id }} ? 'border-l-[#135bec] bg-[#135bec]/5' : ''"
                                 >
                                     <td class="px-6 py-4 font-mono font-medium text-[#4c669a] dark:text-gray-400">
                                         {{ $module->code }}
                                     </td>
                                     <td class="px-6 py-4">
                                         <div class="flex flex-col">
                                            <span class="font-bold text-[#0d121b] dark:text-white">
                                                {{ $module->nom }}
                                            </span>
                                            <span class="text-xs text-[#4c669a] dark:text-gray-400">
                                                {{ $module->filiere?->nom ?? 'Non assigné' }}
                                            </span>
                                         </div>
                                     </td>
                                     <td class="px-6 py-4">
                                        @if($module->responsable)
                                            <div class="flex items-center gap-2">
                                                <div class="size-6 rounded-full bg-cover bg-center"
                                                    style="background-image: url('https://ui-avatars.com/api/?name={{ urlencode($module->responsable->name) }}&background=135bec&color=fff');">
                                                </div>
                                                <span class="font-medium text-[#0d121b] dark:text-white">
                                                    {{ $module->responsable->name }}
                                                </span>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-2">
                                                <div class="flex size-6 items-center justify-center rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 text-xs font-bold">?</div>
                                                <span class="font-medium text-[#4c669a] dark:text-gray-400 italic">Non assigné</span>
                                            </div>
                                        @endif
                                     </td>
                                     <td class="px-6 py-4">
                                        <x-badge variant="default">
                                            {{ $module->semestre?->code ?? '-' }}
                                        </x-badge>
                                     </td>
                                     <td class="px-6 py-4">
                                        @if($module->actif)
                                            <x-badge variant="success" dot>Actif</x-badge>
                                        @else
                                            <x-badge variant="default" dot>Archivé</x-badge>
                                        @endif
                                     </td>
                                     <td class="px-6 py-4 text-right">
                                         <div class="flex items-center justify-end gap-1">
                                            <a @click.stop href="{{ route('modules.show', $module) }}" class="p-1 text-[#4c669a] hover:text-[#135bec] transition-colors">
                                                <span class="material-symbols-outlined text-[18px]">visibility</span>
                                            </a>
                                            <a @click.stop href="{{ route('modules.edit', $module) }}" class="p-1 text-[#4c669a] hover:text-[#135bec] transition-colors">
                                                <span class="material-symbols-outlined text-[18px]">edit</span>
                                            </a>
                                         </div>
                                     </td>
                                 </tr>
                             @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="size-14 rounded-full bg-[#f8f9fc] dark:bg-gray-800 flex items-center justify-center">
                                                <span class="material-symbols-outlined text-2xl text-[#4c669a]">view_module</span>
                                            </div>
                                            <div>
                                                <p class="text-[#0d121b] dark:text-white font-medium">Aucun module trouvé</p>
                                                <p class="text-sm text-[#4c669a] dark:text-gray-400">Créez votre premier module</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($modules->hasPages() || $modules->count() > 0)
                <div
                    class="flex items-center justify-between border-t border-[#e7ebf3] dark:border-gray-800 bg-[#f8f9fc] dark:bg-gray-800/50 px-6 py-3">
                    <p class="text-xs text-[#4c669a] dark:text-gray-400">
                        Affichage de <span class="font-medium">{{ $modules->firstItem() ?? 0 }}</span> à <span class="font-medium">{{ $modules->lastItem() ?? 0 }}</span> sur <span
                            class="font-medium">{{ $modules->total() }}</span> résultats
                    </p>
                    <div class="flex gap-1">
                        {{ $modules->withQueryString()->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- Right Column: Edit/Create Form (4 cols) --}}
        <div class="lg:col-span-4">
            <div
                class="sticky top-24 rounded-xl border border-[#e7ebf3] dark:border-gray-800 bg-white dark:bg-[#1a2234] shadow-lg">
                {{-- Form Header --}}
                <div class="flex items-center justify-between border-b border-[#e7ebf3] dark:border-gray-800 px-6 py-4">
                    <div>
                        <h3 class="font-bold text-[#0d121b] dark:text-white">Détails du Module</h3>
                        <p class="text-xs text-[#4c669a] dark:text-gray-400"
                           x-text="panelOpen ? ('Modification de ' + selected.code) : 'Cliquez sur un module à gauche'"></p>
                    </div>
                    <div class="flex gap-1">
                        <form x-show="panelOpen" x-cloak
                              method="POST"
                              :action="'{{ url('modules') }}/' + selected.id"
                              @submit.prevent="if (confirm('Supprimer ce module ?')) $event.target.submit()">
                            @csrf
                            @method('DELETE')
                            <button
                                class="rounded-md p-1.5 text-[#4c669a] hover:bg-[#f8f9fc] dark:hover:bg-gray-800 hover:text-red-500 transition-colors"
                                title="Supprimer"
                                type="submit">
                                <span class="material-symbols-outlined text-[20px]">delete</span>
                            </button>
                        </form>
                        <button type="button"
                             class="rounded-md p-1.5 text-[#4c669a] hover:bg-[#f8f9fc] dark:hover:bg-gray-800 transition-colors"
                            title="Fermer"
                            @click="closePanel()">
                             <span class="material-symbols-outlined text-[20px]">close</span>
                         </button>
                     </div>
                 </div>

                 {{-- Form Body --}}
                 <div class="p-6" x-show="!panelOpen" x-cloak>
                    <p class="text-sm text-[#4c669a] dark:text-gray-400">
                        Sélectionnez un module dans le tableau pour afficher ses détails.
                    </p>
                </div>

                <form x-show="panelOpen" x-cloak
                      method="POST"
                      :action="'{{ url('modules') }}/' + selected.id"
                      class="p-6 space-y-5">
                     @csrf
                     @method('PUT')

                     <div class="grid grid-cols-2 gap-4">
                        <x-input name="code" label="Code" required x-model="selected.code" />
                        <x-select name="semestre_id" label="Semestre"
                                  :options="['' => 'Sélectionner…'] + $semestreOptions"
                                  required x-model="selected.semestre_id" />
                     </div>

                     <x-input name="nom" label="Intitulé du Module" required x-model="selected.nom" />

                     <x-select name="filiere_id" label="Filière de rattachement"
                              :options="['' => 'Sélectionner…'] + $filiereOptions"
                              required x-model="selected.filiere_id" />

                     {{-- Responsable --}}
                     <div class="space-y-1.5">
                         <label
                             class="text-xs font-bold text-[#4c669a] dark:text-gray-400 uppercase tracking-wide">Responsable</label>
                         <div
                             class="flex items-center gap-2 rounded-lg border border-[#e7ebf3] dark:border-gray-700 bg-[#f8f9fc] dark:bg-gray-800 p-2">
                            <input type="hidden" name="responsable_id" x-bind:value="selected.responsable_id" />

                            <div class="size-8 rounded-full bg-cover bg-center"
                                 x-show="selected.responsable_name"
                                 x-cloak
                                 :style="'background-image: url(https://ui-avatars.com/api/?name=' + encodeURIComponent(selected.responsable_name) + '&background=135bec&color=fff)'">
                             </div>
                             <div class="flex-1 min-w-0">
                                <p class="truncate text-sm font-bold text-[#0d121b] dark:text-white"
                                   x-text="selected.responsable_name || 'Non assigné'"></p>
                             </div>
                            <a :href="'{{ url('modules') }}/' + selected.id + '/edit'"
                               class="text-[#135bec] hover:text-[#0f4bc4] text-sm font-medium px-2">Changer</a>
                         </div>
                     </div>

                     {{-- Active Toggle --}}
                     <label
                         class="flex items-center gap-3 p-3 rounded-lg border border-[#e7ebf3] dark:border-gray-700 hover:bg-[#f8f9fc] dark:hover:bg-gray-800 cursor-pointer transition-colors">
                        <input type="hidden" name="actif" value="0" />
                        <input type="checkbox" name="actif" value="1" x-bind:checked="selected.actif"
                             class="size-4 rounded border-gray-300 text-[#135bec] focus:ring-[#135bec]" />
                         <div class="flex-1">
                             <span class="block text-sm font-bold text-[#0d121b] dark:text-white">Module Actif</span>
                             <span class="block text-xs text-[#4c669a]">Visible pour les étudiants et professeurs</span>
                         </div>
                     </label>

                     {{-- Form Footer --}}
                     <div class="flex items-center justify-end gap-3 pt-4 border-t border-[#e7ebf3] dark:border-gray-800">
                        <button type="button" @click="closePanel()"
                             class="px-4 py-2 text-sm font-bold text-[#4c669a] hover:text-[#0d121b] dark:hover:text-white transition-colors">
                             Annuler
                         </button>
                         <x-button type="submit" variant="primary" size="md">
                             Enregistrer
                         </x-button>
                     </div>
                 </form>
             </div>
         </div>
     </div>
@endsection
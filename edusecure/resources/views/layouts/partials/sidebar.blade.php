<aside
    class="hidden md:flex flex-col w-64 h-full bg-white dark:bg-[#1a2234] border-r border-[#e7ebf3] dark:border-gray-800 p-4 transition-colors duration-200 overflow-hidden">
    <div class="flex flex-col gap-4 flex-1 overflow-y-auto scrollbar-thin">
        <!-- Logo -->
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2 hover:opacity-80 transition-opacity">
            <div class="flex items-center justify-center size-10 rounded-xl bg-[#135bec] text-white">
                <span class="material-symbols-outlined icon-filled">security</span>
            </div>
            <div class="flex flex-col">
                <h1 class="text-lg font-bold leading-none tracking-tight">EduSecure</h1>
                <p class="text-[#4c669a] dark:text-gray-400 text-xs font-normal mt-1">Gestion des Notes</p>
            </div>
        </a>

        <!-- Navigation -->
        <nav class="flex flex-col gap-1">
            <!-- Dashboard -->
            <a href="{{ route('dashboard') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('dashboard') ? 'icon-filled' : '' }} text-[22px]">dashboard</span>
                <p class="text-sm font-medium leading-normal">Tableau de Bord</p>
            </a>

            <!-- Séparateur -->
            <div class="my-2 border-t border-gray-200 dark:border-gray-700"></div>
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Notes</p>

            <!-- Importation -->
            <a href="{{ route('importation.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('importation.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('importation.*') ? 'icon-filled' : '' }} text-[22px]">document_scanner</span>
                <p class="text-sm font-medium leading-normal">Importation</p>
            </a>

            <!-- Feuilles de Notes -->
            <a href="{{ route('feuilles-notes.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('feuilles-notes.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('feuilles-notes.*') ? 'icon-filled' : '' }} text-[22px]">description</span>
                <p class="text-sm font-medium leading-normal">Feuilles de Notes</p>
            </a>

            <!-- Validation -->
            <a href="{{ route('validation.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('validation.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('validation.*') ? 'icon-filled' : '' }} text-[22px]">task_alt</span>
                <p class="text-sm font-medium leading-normal">Validation</p>
            </a>

            <!-- Exportation -->
            <a href="{{ route('exportation.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('exportation.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('exportation.*') ? 'icon-filled' : '' }} text-[22px]">download</span>
                <p class="text-sm font-medium leading-normal">Exportation</p>
            </a>

            <!-- Séparateur -->
            <div class="my-2 border-t border-gray-200 dark:border-gray-700"></div>
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Structure</p>

            <!-- Étudiants -->
            <a href="{{ route('etudiants.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('etudiants.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('etudiants.*') ? 'icon-filled' : '' }} text-[22px]">school</span>
                <p class="text-sm font-medium leading-normal">Étudiants</p>
            </a>

            <!-- Modules -->
            <a href="{{ route('modules.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('modules.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('modules.*') ? 'icon-filled' : '' }} text-[22px]">menu_book</span>
                <p class="text-sm font-medium leading-normal">Modules</p>
            </a>

            <!-- Filières -->
            <a href="{{ route('filieres.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('filieres.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('filieres.*') ? 'icon-filled' : '' }} text-[22px]">account_tree</span>
                <p class="text-sm font-medium leading-normal">Filières</p>
            </a>

            <!-- Séparateur -->
            <div class="my-2 border-t border-gray-200 dark:border-gray-700"></div>
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Analyses</p>

            <!-- Rapports -->
            @can('generer_rapports')
            <a href="{{ route('rapports.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('rapports.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('rapports.*') ? 'icon-filled' : '' }} text-[22px]">bar_chart</span>
                <p class="text-sm font-medium leading-normal">Rapports</p>
            </a>
            @endcan

            <!-- Archives -->
            <a href="{{ route('archives.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('archives.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('archives.*') ? 'icon-filled' : '' }} text-[22px]">inventory_2</span>
                <p class="text-sm font-medium leading-normal">Archives</p>
            </a>

            <!-- Séparateur Admin -->
            @role('super-admin')
            <div class="my-2 border-t border-gray-200 dark:border-gray-700"></div>
            <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Admin</p>

            <!-- Utilisateurs -->
            <a href="{{ route('utilisateurs.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('utilisateurs.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('utilisateurs.*') ? 'icon-filled' : '' }} text-[22px]">group</span>
                <p class="text-sm font-medium leading-normal">Utilisateurs</p>
            </a>

            <!-- Paramètres -->
            <a href="{{ route('parametres.index') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('parametres.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors">
                <span class="material-symbols-outlined {{ request()->routeIs('parametres.*') ? 'icon-filled' : '' }} text-[22px]">settings</span>
                <p class="text-sm font-medium leading-normal">Paramètres</p>
            </a>
            @endrole
        </nav>
    </div>

    <!-- Bottom Section (fixe) -->
    <div class="flex-shrink-0 pt-4 border-t border-gray-200 dark:border-gray-700 mt-4">
        <!-- Profil rapide -->
        <a href="{{ route('profil.index') }}"
            class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('profil.*') ? 'bg-[#135bec]/10 text-[#135bec]' : 'text-[#4c669a] dark:text-gray-400 hover:bg-[#f8f9fc] dark:hover:bg-gray-800' }} transition-colors mb-2">
            <span class="material-symbols-outlined {{ request()->routeIs('profil.*') ? 'icon-filled' : '' }} text-[22px]">person</span>
            <p class="text-sm font-medium leading-normal">Mon Profil</p>
        </a>

        <!-- Logout -->
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-[#e73908] hover:bg-red-50 dark:hover:bg-red-900/10 transition-colors">
                <span class="material-symbols-outlined text-[22px]">logout</span>
                <p class="text-sm font-medium leading-normal">Déconnexion</p>
            </button>
        </form>
    </div>
</aside>
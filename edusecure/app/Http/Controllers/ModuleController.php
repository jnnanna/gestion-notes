<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Filiere;
use App\Models\Note;
use App\Models\Semestre;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ModuleController extends Controller
{
    /**
     * Display a listing of modules.
     */
    public function index(Request $request): View
    {
        $query = Module::with(['filiere', 'semestre', 'responsable'])
            ->withCount(['notes', 'feuillesNotes']);

        // Filtres
        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->filiere_id);
        }

        if ($request->filled('semestre_id')) {
            $query->where('semestre_id', $request->semestre_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $modules = $query->latest()->paginate(10);

        $filieres = Filiere::active()->orderBy('nom')->get();
        $semestres = Semestre::orderBy('code')->get();

        return view('modules.index', compact('modules', 'filieres', 'semestres'));
    }

    /**
     * Show the form for creating a new module.
     */
    public function create(): View
    {
        $filieres = Filiere::active()->orderBy('nom')->get();
        $semestres = Semestre::orderBy('code')->get();
        $enseignants = User::role('enseignant')->orderBy('name')->get();

        return view('modules.create', compact('filieres', 'semestres', 'enseignants'));
    }

    /**
     * Store a newly created module in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:modules,code',
            'nom' => 'required|string|max:255',
            'filiere_id' => 'required|exists:filieres,id',
            'semestre_id' => 'required|exists:semestres,id',
            'responsable_id' => 'nullable|exists:users,id',
            'coefficient' => 'nullable|numeric|min:0.5|max:10',
            'volume_horaire' => 'nullable|integer|min:1',
            'actif' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $validated['actif'] = $request->has('actif');

        Module::create($validated);

        return redirect()
            ->route('modules.index')
            ->with('success', 'Module créé avec succès.');
    }

    /**
     * Display the specified module.
     */
    public function show(Module $module): View
    {
        $module->load(['filiere.departement', 'semestre', 'responsable', 'feuillesNotes']);

        // Statistiques du module
        $stats = $this->calculerStatistiques($module);

        return view('modules.show', compact('module', 'stats'));
    }

    /**
     * Show the form for editing the specified module.
     */
    public function edit(Module $module): View
    {
        $filieres = Filiere::active()->orderBy('nom')->get();
        $semestres = Semestre::orderBy('code')->get();
        $enseignants = User::role('enseignant')->orderBy('name')->get();

        return view('modules.edit', compact('module', 'filieres', 'semestres', 'enseignants'));
    }

    /**
     * Update the specified module in storage.
     */
    public function update(Request $request, Module $module): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:modules,code,' . $module->id,
            'nom' => 'required|string|max:255',
            'filiere_id' => 'required|exists:filieres,id',
            'semestre_id' => 'required|exists:semestres,id',
            'responsable_id' => 'nullable|exists:users,id',
            'coefficient' => 'nullable|numeric|min:0.5|max:10',
            'volume_horaire' => 'nullable|integer|min:1',
            'actif' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $validated['actif'] = $request->has('actif');

        $module->update($validated);

        return redirect()
            ->route('modules.index')
            ->with('success', 'Module mis à jour avec succès.');
    }

    /**
     * Remove the specified module from storage.
     */
    public function destroy(Module $module): RedirectResponse
    {
        // Vérifier si le module a des notes associées
        if ($module->notes()->exists()) {
            return redirect()
                ->route('modules.index')
                ->with('error', 'Impossible de supprimer ce module car il contient des notes.');
        }

        $module->delete();

        return redirect()
            ->route('modules.index')
            ->with('success', 'Module supprimé avec succès.');
    }

    /**
     * Affiche les notes d'un module.
     */
    public function notes(Module $module): View
    {
        $module->load(['filiere', 'semestre']);

        $notes = Note::where('module_id', $module->id)
            ->with(['etudiant', 'feuilleNote'])
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        // Statistiques
        $moyennes = $notes->pluck('moyenne')->filter();
        $stats = [
            'total' => $notes->total(),
            'moyenne' => round($moyennes->avg() ?? 0, 2),
            'taux_reussite' => $moyennes->count() > 0
                ? round($moyennes->filter(fn($m) => $m >= 10)->count() / $moyennes->count() * 100, 1)
                : 0,
        ];

        return view('modules.notes', compact('module', 'notes', 'stats'));
    }

    /**
     * Affiche les statistiques d'un module.
     */
    public function statistiques(Module $module): View
    {
        $module->load(['filiere', 'semestre', 'responsable']);

        $stats = $this->calculerStatistiques($module);

        // Distribution des notes par tranche
        $notes = $module->notes()->pluck('moyenne')->filter();

        $distribution = [
            '0-5' => $notes->filter(fn($n) => $n >= 0 && $n < 5)->count(),
            '5-8' => $notes->filter(fn($n) => $n >= 5 && $n < 8)->count(),
            '8-10' => $notes->filter(fn($n) => $n >= 8 && $n < 10)->count(),
            '10-12' => $notes->filter(fn($n) => $n >= 10 && $n < 12)->count(),
            '12-14' => $notes->filter(fn($n) => $n >= 12 && $n < 14)->count(),
            '14-16' => $notes->filter(fn($n) => $n >= 14 && $n < 16)->count(),
            '16-20' => $notes->filter(fn($n) => $n >= 16 && $n <= 20)->count(),
        ];

        return view('modules.statistiques', compact('module', 'stats', 'distribution'));
    }

    /**
     * Recherche de modules (API pour autocomplete).
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        $modules = Module::with('filiere')
            ->where(function ($q) use ($query) {
                $q->where('nom', 'like', "%{$query}%")
                    ->orWhere('code', 'like', "%{$query}%");
            })
            ->where('actif', true)
            ->limit(10)
            ->get()
            ->map(fn($m) => [
                'id' => $m->id,
                'code' => $m->code,
                'nom' => $m->nom,
                'filiere' => $m->filiere?->nom,
                'label' => $m->code . ' - ' . $m->nom,
            ]);

        return response()->json($modules);
    }

    /**
     * Calcule les statistiques d'un module.
     */
    private function calculerStatistiques(Module $module): array
    {
        $notes = $module->notes()->pluck('moyenne')->filter();

        if ($notes->isEmpty()) {
            return [
                'nombre_notes' => 0,
                'moyenne' => 0,
                'min' => 0,
                'max' => 0,
                'taux_reussite' => 0,
                'ecart_type' => 0,
                'nombre_feuilles' => $module->feuillesNotes()->count(),
            ];
        }

        $moyenne = $notes->avg();
        $variance = $notes->map(fn($n) => pow($n - $moyenne, 2))->avg();

        return [
            'nombre_notes' => $notes->count(),
            'moyenne' => round($moyenne, 2),
            'min' => round($notes->min(), 2),
            'max' => round($notes->max(), 2),
            'taux_reussite' => round($notes->filter(fn($n) => $n >= 10)->count() / $notes->count() * 100, 1),
            'ecart_type' => round(sqrt($variance), 2),
            'nombre_feuilles' => $module->feuillesNotes()->count(),
        ];
    }
}
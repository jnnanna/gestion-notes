<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class FiliereController extends Controller
{
    /**
     * Display a listing of filieres.
     */
    public function index(): View
    {
        $filieres = Filiere::with(['departement', 'chef'])
            ->withCount(['modules', 'etudiants'])
            ->latest()
            ->get();

        // Statistiques
        $stats = [
            'total' => Filiere::count(),
            'departements' => Departement::count(),
            'modules' => Module::count(),
            'etudiants' => Etudiant::count(),
        ];

        // Liste des départements pour le filtre
        $departements = Departement::orderBy('nom')->get();

        return view('filieres.index', compact('filieres', 'stats', 'departements'));
    }

    /**
     * Show the form for creating a new filiere.
     */
    public function create(): View
    {
        $departements = Departement:: active()->orderBy('nom')->get();
        $chefs = User:: role('chef-filiere')->orderBy('name')->get();

        return view('filieres.create', compact('departements', 'chefs'));
    }

    /**
     * Store a newly created filiere in storage. 
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:filieres,code',
            'nom' => 'required|string|max:255',
            'departement_id' => 'required|exists:departements,id',
            'chef_id' => 'nullable|exists:users,id',
            'niveau' => 'required|string|max:50',
            'actif' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $validated['actif'] = $request->has('actif');

        Filiere::create($validated);

        return redirect()
            ->route('filieres. index')
            ->with('success', 'Filière créée avec succès.');
    }

    /**
     * Display the specified filiere.
     */
    public function show(Filiere $filiere): View
    {
        $filiere->load(['departement', 'chef', 'modules', 'etudiants']);

        return view('filieres.show', compact('filiere'));
    }

    /**
     * Show the form for editing the specified filiere.
     */
    public function edit(Filiere $filiere): View
    {
        $departements = Departement::active()->orderBy('nom')->get();
        $chefs = User::role('chef-filiere')->orderBy('name')->get();

        return view('filieres.edit', compact('filiere', 'departements', 'chefs'));
    }

    /**
     * Update the specified filiere in storage.
     */
    public function update(Request $request, Filiere $filiere): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:filieres,code,' . $filiere->id,
            'nom' => 'required|string|max:255',
            'departement_id' => 'required|exists:departements,id',
            'chef_id' => 'nullable|exists:users,id',
            'niveau' => 'required|string|max:50',
            'actif' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $validated['actif'] = $request->has('actif');

        $filiere->update($validated);

        return redirect()
            ->route('filieres.index')
            ->with('success', 'Filière mise à jour avec succès.');
    }

    /**
     * Remove the specified filiere from storage. 
     */
    public function destroy(Filiere $filiere): RedirectResponse
    {
        // Vérifier si la filière a des modules ou étudiants
        if ($filiere->modules()->exists() || $filiere->etudiants()->exists()) {
            return redirect()
                ->route('filieres.index')
                ->with('error', 'Impossible de supprimer cette filière car elle contient des modules ou des étudiants.');
        }

        $filiere->delete();

        return redirect()
            ->route('filieres.index')
            ->with('success', 'Filière supprimée avec succès.');
    }

    /**
     * Affiche les étudiants d'une filière.
     */
    public function etudiants(Filiere $filiere): View
    {
        $etudiants = $filiere->etudiants()
            ->with('notes')
            ->paginate(30);

        return view('filieres.etudiants', compact('filiere', 'etudiants'));
    }

    /**
     * Affiche les modules d'une filière.
     */
    public function modules(Filiere $filiere): View
    {
        $modules = $filiere->modules()
            ->with(['semestre', 'responsable'])
            ->withCount('notes')
            ->get();

        return view('filieres.modules', compact('filiere', 'modules'));
    }

    /**
     * Importe des filières depuis un fichier CSV.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('file');
        $imported = 0;

        if (($handle = fopen($file->getPathname(), 'r')) !== false) {
            $header = fgetcsv($handle, 1000, ';');

            while (($data = fgetcsv($handle, 1000, ';')) !== false) {
                try {
                    $row = array_combine($header, $data);

                    $departement = Departement::where('code', $row['departement_code'] ?? '')->first();

                    if (!$departement) {
                        continue;
                    }

                    Filiere::updateOrCreate(
                        ['code' => $row['code']],
                        [
                            'nom' => $row['nom'],
                            'departement_id' => $departement->id,
                            'niveau' => $row['niveau'] ?? 'Licence',
                            'actif' => true,
                        ]
                    );

                    $imported++;
                } catch (\Exception $e) {
                    continue;
                }
            }

            fclose($handle);
        }

        return redirect()
            ->route('filieres.index')
            ->with('success', "{$imported} filière(s) importée(s) avec succès.");
    }

    /**
     * Exporte les filières en CSV.
     */
    public function export()
    {
        $filieres = Filiere::with('departement')->get();

        $filename = 'filieres_' . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($filieres) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['code', 'nom', 'departement_code', 'niveau', 'actif'], ';');

            foreach ($filieres as $filiere) {
                fputcsv($file, [
                    $filiere->code,
                    $filiere->nom,
                    $filiere->departement?->code,
                    $filiere->niveau,
                    $filiere->actif ? 'Oui' : 'Non',
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
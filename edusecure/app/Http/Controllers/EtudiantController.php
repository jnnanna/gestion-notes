<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Note;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Maatwebsite\Excel\Facades\Excel;

class EtudiantController extends Controller
{
    /**
     * Affiche la liste des étudiants.
     */
    public function index(Request $request): View
    {
        $query = Etudiant::with('filiere');

        // Filtres
        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->filiere_id);
        }

        if ($request->filled('niveau')) {
            $query->where('niveau', $request->niveau);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('prenom', 'like', "%{$search}%")
                    ->orWhere('matricule', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $etudiants = $query->orderBy('nom')->paginate(20);

        $filieres = Filiere::active()->orderBy('nom')->get();
        $niveaux = Etudiant::select('niveau')->distinct()->pluck('niveau');

        // Statistiques
        $anneeActuelle = \App\Models\AnneeAcademique::where('actif', true)->orderByDesc('date_debut')->first();
        $moyenneGenerale = Note::whereNotNull('moyenne')->avg('moyenne');
        
        $stats = [
            'total' => Etudiant::count(),
            'actifs' => Etudiant::where('actif', true)->count(),
            'nouveaux' => $anneeActuelle 
                ? Etudiant::whereYear('created_at', $anneeActuelle->date_debut?->year ?? now()->year)->count()
                : Etudiant::whereYear('created_at', now()->year)->count(),
            'moyenne' => $moyenneGenerale ? number_format($moyenneGenerale, 1) : '0.0',
        ];

        return view('etudiants.index', compact('etudiants', 'filieres', 'niveaux', 'stats'));
    }

    /**
     * Affiche le formulaire de création.
     */
    public function create(): View
    {
        $filieres = Filiere::active()->orderBy('nom')->get();
        return view('etudiants.create', compact('filieres'));
    }

    /**
     * Enregistre un nouvel étudiant.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'matricule' => 'required|string|unique:etudiants,matricule',
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:etudiants,email',
            'telephone' => 'nullable|string',
            'filiere_id' => 'required|exists:filieres,id',
            'niveau' => 'required|string',
            'groupe' => 'nullable|string',
            'date_naissance' => 'nullable|date',
            'adresse' => 'nullable|string',
        ]);

        Etudiant::create($validated);

        return redirect()->route('etudiants.index')
            ->with('success', 'Étudiant créé avec succès.');
    }

    /**
     * Affiche un étudiant.
     */
    public function show(Etudiant $etudiant): View
    {
        $etudiant->load(['filiere.departement', 'notes.module']);

        // Calculer les statistiques
        $notes = $etudiant->notes;
        $moyennes = $notes->pluck('moyenne')->filter();

        $stats = [
            'nombre_modules' => $notes->pluck('module_id')->unique()->count(),
            'moyenne_generale' => round($moyennes->avg() ?? 0, 2),
            'modules_valides' => $moyennes->filter(fn($m) => $m >= 10)->count(),
            'modules_non_valides' => $moyennes->filter(fn($m) => $m < 10)->count(),
        ];

        return view('etudiants.show', compact('etudiant', 'stats'));
    }

    /**
     * Affiche le formulaire d'édition.
     */
    public function edit(Etudiant $etudiant): View
    {
        $filieres = Filiere::active()->orderBy('nom')->get();
        return view('etudiants.edit', compact('etudiant', 'filieres'));
    }

    /**
     * Met à jour un étudiant.
     */
    public function update(Request $request, Etudiant $etudiant): RedirectResponse
    {
        $validated = $request->validate([
            'matricule' => 'required|string|unique:etudiants,matricule,' . $etudiant->id,
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:etudiants,email,' . $etudiant->id,
            'telephone' => 'nullable|string',
            'filiere_id' => 'required|exists:filieres,id',
            'niveau' => 'required|string',
            'groupe' => 'nullable|string',
            'date_naissance' => 'nullable|date',
            'adresse' => 'nullable|string',
        ]);

        $etudiant->update($validated);

        return redirect()->route('etudiants.index')
            ->with('success', 'Étudiant mis à jour avec succès.');
    }

    /**
     * Supprime un étudiant.
     */
    public function destroy(Etudiant $etudiant): RedirectResponse
    {
        // Vérifier s'il a des notes
        if ($etudiant->notes()->exists()) {
            return back()->with('error', 'Impossible de supprimer cet étudiant car il possède des notes.');
        }

        $etudiant->delete();

        return redirect()->route('etudiants.index')
            ->with('success', 'Étudiant supprimé avec succès.');
    }

    /**
     * Importe des étudiants depuis un fichier CSV/Excel.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'fichier' => 'required|file|mimes:csv,xlsx,xls|max:5120',
            'filiere_id' => 'required|exists:filieres,id',
        ]);

        $fichier = $request->file('fichier');
        $filiereId = $request->filiere_id;

        $importes = 0;
        $erreurs = 0;

        try {
            // Lire le fichier CSV
            $handle = fopen($fichier->getPathname(), 'r');

            // Ignorer l'en-tête
            $header = fgetcsv($handle);

            DB::beginTransaction();

            while (($ligne = fgetcsv($handle)) !== false) {
                try {
                    // Format attendu: matricule, nom, prenom, email, niveau, groupe
                    if (count($ligne) >= 4) {
                        Etudiant::updateOrCreate(
                            ['matricule' => $ligne[0]],
                            [
                                'nom' => $ligne[1] ?? '',
                                'prenom' => $ligne[2] ?? '',
                                'email' => $ligne[3] ?? $ligne[0] . '@etudiant.edu',
                                'filiere_id' => $filiereId,
                                'niveau' => $ligne[4] ?? 'L1',
                                'groupe' => $ligne[5] ?? null,
                            ]
                        );
                        $importes++;
                    }
                } catch (\Exception $e) {
                    $erreurs++;
                }
            }

            fclose($handle);
            DB::commit();

            return back()->with('success', "{$importes} étudiant(s) importé(s), {$erreurs} erreur(s).");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de l\'import: ' . $e->getMessage());
        }
    }

    /**
     * Exporte la liste des étudiants.
     */
    public function export(Request $request): Response
    {
        $query = Etudiant::with('filiere');

        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->filiere_id);
        }

        $etudiants = $query->orderBy('nom')->get();

        // Générer CSV
        $output = fopen('php://temp', 'r+');

        // En-tête
        fputcsv($output, ['Matricule', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Filière', 'Niveau', 'Groupe']);

        // Données
        foreach ($etudiants as $etudiant) {
            fputcsv($output, [
                $etudiant->matricule,
                $etudiant->nom,
                $etudiant->prenom,
                $etudiant->email,
                $etudiant->telephone,
                $etudiant->filiere?->nom ?? '',
                $etudiant->niveau,
                $etudiant->groupe,
            ]);
        }

        rewind($output);
        $contenu = stream_get_contents($output);
        fclose($output);

        return response($contenu, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="etudiants_' . date('Ymd') . '.csv"',
        ]);
    }

    /**
     * Affiche les notes d'un étudiant.
     */
    public function notes(Etudiant $etudiant): View
    {
        $etudiant->load(['filiere']);

        $notes = Note::where('etudiant_id', $etudiant->id)
            ->with(['module.filiere', 'feuilleNote'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Grouper par semestre/module
        $notesParSemestre = $notes->groupBy(fn($n) => $n->module?->semestre_id ?? 0);

        // Statistiques
        $moyennes = $notes->pluck('moyenne')->filter();
        $stats = [
            'total_notes' => $notes->count(),
            'moyenne_generale' => round($moyennes->avg() ?? 0, 2),
            'modules_valides' => $moyennes->filter(fn($m) => $m >= 10)->count(),
        ];

        return view('etudiants.notes', compact('etudiant', 'notes', 'notesParSemestre', 'stats'));
    }

    /**
     * Génère le relevé de notes d'un étudiant (PDF).
     */
    public function releve(Etudiant $etudiant): Response
    {
        $etudiant->load(['filiere.departement', 'notes.module']);

        $notes = $etudiant->notes;
        $moyennes = $notes->pluck('moyenne')->filter();

        $stats = [
            'moyenne_generale' => round($moyennes->avg() ?? 0, 2),
            'total_credits' => 0, // À calculer selon les crédits des modules
            'mention' => $this->calculerMention($moyennes->avg() ?? 0),
        ];

        $pdf = Pdf::loadView('etudiants.releve-pdf', compact('etudiant', 'notes', 'stats'));

        return $pdf->download('releve_' . $etudiant->matricule . '.pdf');
    }

    /**
     * Recherche d'étudiants (API pour autocomplete).
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        $etudiants = Etudiant::with('filiere')
            ->where(function ($q) use ($query) {
                $q->where('nom', 'like', "%{$query}%")
                    ->orWhere('prenom', 'like', "%{$query}%")
                    ->orWhere('matricule', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get()
            ->map(fn($e) => [
                'id' => $e->id,
                'matricule' => $e->matricule,
                'nom' => $e->nom,
                'prenom' => $e->prenom,
                'filiere' => $e->filiere?->nom,
                'label' => $e->matricule . ' - ' . $e->nom . ' ' . $e->prenom,
            ]);

        return response()->json($etudiants);
    }

    /**
     * Calcule la mention selon la moyenne.
     */
    private function calculerMention(float $moyenne): string
    {
        return match (true) {
            $moyenne >= 16 => 'Très Bien',
            $moyenne >= 14 => 'Bien',
            $moyenne >= 12 => 'Assez Bien',
            $moyenne >= 10 => 'Passable',
            default => 'Insuffisant',
        };
    }
}
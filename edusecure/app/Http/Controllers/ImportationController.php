<?php

namespace App\Http\Controllers;

use App\Enums\StatutFeuilleNote;
use App\Enums\StatutImportation;
use App\Models\AnneeAcademique;
use App\Models\FeuilleNote;
use App\Models\FichierImporte;
use App\Models\Filiere;
use App\Models\Importation;
use App\Models\Module;
use App\Models\Semestre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ImportationController extends Controller
{
    /**
     * Affiche la page d'importation (étape 1: upload).
     */
    public function index(): View
    {
        $stats = [
            'aujourdhui' => Importation::whereDate('created_at', today())->count(),
            'en_cours' => Importation::enCours()->count(),
            'ce_mois' => Importation::whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count(),
        ];

        $recentImportations = Importation::with('module')
            ->latest()
            ->take(5)
            ->get();

        return view('importation.index', compact('stats', 'recentImportations'));
    }

    /**
     * Traite l'upload des fichiers et crée une importation.
     */
    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'files' => 'required|array|min:1|max:50',
            'files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        DB::beginTransaction();

        try {
            // Créer l'importation
            $importation = Importation::create([
                'user_id' => Auth::id(),
                'statut' => StatutImportation::EN_COURS,
                'fichiers_total' => count($request->file('files')),
                'fichiers_traites' => 0,
                'fichiers_echoues' => 0,
            ]);

            // Stocker chaque fichier
            foreach ($request->file('files') as $file) {
                $nomOriginal = $file->getClientOriginalName();
                $nomStockage = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $chemin = $file->storeAs('imports/' . $importation->id, $nomStockage, 'local');

                FichierImporte::create([
                    'importation_id' => $importation->id,
                    'nom_original' => $nomOriginal,
                    'nom_stockage' => $nomStockage,
                    'chemin' => $chemin,
                    'type_mime' => $file->getMimeType(),
                    'taille' => $file->getSize(),
                    'ocr_traite' => false,
                ]);
            }

            DB::commit();

            return redirect()->route('importation.categorisation', $importation)
                ->with('success', count($request->file('files')) . ' fichier(s) uploadé(s) avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de l\'upload: ' . $e->getMessage());
        }
    }

    /**
     * Affiche la page de catégorisation (étape 2).
     */
    public function categorisation(Importation $importation): View
    {
        $this->authorizeImportation($importation);

        $importation->load('fichiers');

        $filieres = Filiere::active()->orderBy('nom')->get();
        $modules = Module::with('filiere')->orderBy('nom')->get();
        $semestres = Semestre::orderBy('code')->get();
        $anneesAcademiques = AnneeAcademique::orderBy('date_debut', 'desc')->get();

        return view('importation.categorisation', compact(
            'importation',
            'filieres',
            'modules',
            'semestres',
            'anneesAcademiques'
        ));
    }

    /**
     * Enregistre la catégorisation de l'importation.
     */
    public function storeCategorisation(Request $request, Importation $importation): RedirectResponse
    {
        $this->authorizeImportation($importation);

        $validated = $request->validate([
            'module_id' => 'required|exists:modules,id',
            'filiere_id' => 'required|exists:filieres,id',
            'semestre_id' => 'required|exists:semestres,id',
            'annee_academique_id' => 'required|exists:annees_academiques,id',
            'type_evaluation' => 'nullable|string|max:100',
            'date_examen' => 'nullable|date',
        ]);

        $importation->update($validated);

        return redirect()->route('importation.verification', $importation)
            ->with('success', 'Catégorisation enregistrée. Lancez le traitement OCR.');
    }

    /**
     * Affiche la page de vérification OCR (étape 3).
     */
    public function verification(Importation $importation): View
    {
        $this->authorizeImportation($importation);

        $importation->load(['fichiers', 'module', 'filiere', 'semestre', 'anneeAcademique']);

        // Calculer les statistiques OCR
        $fichiersTraites = $importation->fichiers->where('ocr_traite', true);
        $confianceMoyenne = $fichiersTraites->avg('ocr_confiance') ?? 0;

        return view('importation.verification', compact('importation', 'confianceMoyenne'));
    }

    /**
     * Lance le traitement OCR sur les fichiers de l'importation.
     */
    public function processOCR(Importation $importation): RedirectResponse
    {
        $this->authorizeImportation($importation);

        // Vérifier que la catégorisation est faite
        if (!$importation->module_id || !$importation->filiere_id) {
            return back()->with('error', 'Veuillez d\'abord compléter la catégorisation.');
        }

        DB::beginTransaction();

        try {
            $fichiersTraites = 0;
            $fichiersEchoues = 0;

            foreach ($importation->fichiers()->where('ocr_traite', false)->get() as $fichier) {
                try {
                    // Simuler le traitement OCR (à remplacer par un vrai service OCR)
                    $resultatOCR = $this->simulerOCR($fichier);

                    $fichier->update([
                        'ocr_traite' => true,
                        'ocr_resultat' => $resultatOCR['texte'],
                        'ocr_confiance' => $resultatOCR['confiance'],
                    ]);

                    $fichiersTraites++;
                } catch (\Exception $e) {
                    $fichiersEchoues++;
                }
            }

            $importation->update([
                'fichiers_traites' => $importation->fichiers_traites + $fichiersTraites,
                'fichiers_echoues' => $importation->fichiers_echoues + $fichiersEchoues,
            ]);

            DB::commit();

            return back()->with('success', "Traitement OCR terminé: {$fichiersTraites} fichier(s) traité(s), {$fichiersEchoues} échec(s).");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors du traitement OCR: ' . $e->getMessage());
        }
    }

    /**
     * Finalise l'importation et crée la feuille de notes.
     */
    public function storeVerification(Request $request, Importation $importation): RedirectResponse
    {
        $this->authorizeImportation($importation);

        $validated = $request->validate([
            'notes' => 'nullable|string',
            'confirmer' => 'required|accepted',
        ]);

        DB::beginTransaction();

        try {
            // Créer la feuille de notes
            $feuilleNote = FeuilleNote::create([
                'code' => 'FN-' . date('Y') . '-' . str_pad(FeuilleNote::count() + 1, 4, '0', STR_PAD_LEFT),
                'module_id' => $importation->module_id,
                'importation_id' => $importation->id,
                'fichier_importe_id' => $importation->fichiers()->first()?->id,
                'enseignant_id' => Auth::id(),
                'annee_academique_id' => $importation->annee_academique_id,
                'statut' => StatutFeuilleNote::BROUILLON,
                'date_examen' => $importation->date_examen ?? now(),
                'type_evaluation' => $importation->type_evaluation,
                'remarques' => $validated['notes'] ?? null,
            ]);

            // Marquer l'importation comme terminée
            $importation->update([
                'notes' => $validated['notes'] ?? null,
            ]);
            $importation->marquerComplete();

            DB::commit();

            return redirect()->route('feuilles-notes.show', $feuilleNote)
                ->with('success', 'Importation terminée. Feuille de notes créée avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de la finalisation: ' . $e->getMessage());
        }
    }

    /**
     * Affiche l'historique des importations.
     */
    public function historique(Request $request): View
    {
        $query = Importation::with(['user', 'module', 'filiere'])
            ->latest();

        // Filtres
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        $importations = $query->paginate(20);

        return view('importation.historique', compact('importations'));
    }

    /**
     * Supprime une importation.
     */
    public function destroy(Importation $importation): RedirectResponse
    {
        $this->authorizeImportation($importation);

        // Ne pas supprimer si des feuilles de notes sont liées
        if ($importation->feuillesNotes()->exists()) {
            return back()->with('error', 'Impossible de supprimer: des feuilles de notes sont liées à cette importation.');
        }

        DB::beginTransaction();

        try {
            // Supprimer les fichiers physiques
            foreach ($importation->fichiers as $fichier) {
                if (Storage::exists($fichier->chemin)) {
                    Storage::delete($fichier->chemin);
                }
                $fichier->delete();
            }

            // Supprimer le dossier
            Storage::deleteDirectory('imports/' . $importation->id);

            $importation->delete();

            DB::commit();

            return redirect()->route('importation.historique')
                ->with('success', 'Importation supprimée avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Annule une importation en cours.
     */
    public function annuler(Importation $importation): RedirectResponse
    {
        $this->authorizeImportation($importation);

        if ($importation->statut === StatutImportation::COMPLETE) {
            return back()->with('error', 'Impossible d\'annuler une importation terminée.');
        }

        $importation->update([
            'statut' => StatutImportation::ANNULEE,
        ]);

        return redirect()->route('importation.index')
            ->with('success', 'Importation annulée.');
    }

    /**
     * Retourne les statistiques d'importation (API).
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total' => Importation::count(),
            'en_cours' => Importation::enCours()->count(),
            'completes' => Importation::complete()->count(),
            'aujourdhui' => Importation::whereDate('created_at', today())->count(),
            'fichiers_total' => FichierImporte::count(),
            'fichiers_traites' => FichierImporte::where('ocr_traite', true)->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Vérifie que l'utilisateur peut accéder à cette importation.
     */
    private function authorizeImportation(Importation $importation): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        if ($importation->user_id !== Auth::id() && !$user->hasAnyRole(['super-admin', 'gestionnaire'])) {
            abort(403, 'Accès non autorisé à cette importation.');
        }
    }

    /**
     * Simule le traitement OCR (placeholder pour le vrai service).
     */
    private function simulerOCR(FichierImporte $fichier): array
    {
        // Simulation: génère un résultat fictif
        // À remplacer par l'appel au vrai service OCR (Tesseract, Google Vision, etc.)
        $confiance = rand(85, 99);

        $texteSimule = "FEUILLE DE NOTES\n";
        $texteSimule .= "Module: " . ($fichier->importation->module->nom ?? 'N/A') . "\n";
        $texteSimule .= "Date: " . now()->format('d/m/Y') . "\n\n";
        $texteSimule .= "Matricule | Nom | Note\n";
        $texteSimule .= "-------------------------\n";

        // Générer quelques lignes fictives
        for ($i = 1; $i <= 5; $i++) {
            $matricule = 'ETU' . str_pad($i, 4, '0', STR_PAD_LEFT);
            $note = number_format(rand(80, 200) / 10, 2);
            $texteSimule .= "{$matricule} | Étudiant {$i} | {$note}\n";
        }

        return [
            'texte' => $texteSimule,
            'confiance' => $confiance,
        ];
    }
}
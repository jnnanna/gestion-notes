<?php

namespace App\Http\Controllers;

use App\Enums\StatutFeuilleNote;
use App\Enums\TypeAction;
use App\Models\Etudiant;
use App\Models\FeuilleNote;
use App\Models\HistoriqueValidation;
use App\Models\Module;
use App\Models\Note;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class FeuilleNoteController extends Controller
{
    /**
     * Affiche la liste des feuilles de notes.
     */
    public function index(Request $request): View
    {
        $query = FeuilleNote::with(['module.filiere', 'enseignant', 'anneeAcademique'])
            ->withCount('notes');

        // Filtres
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('module_id')) {
            $query->where('module_id', $request->module_id);
        }

        if ($request->filled('filiere_id')) {
            $query->whereHas('module', fn($q) => $q->where('filiere_id', $request->filiere_id));
        }

        if ($request->filled('annee_id')) {
            $query->where('annee_academique_id', $request->annee_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhereHas('module', fn($mq) => $mq->where('nom', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $feuillesNotes = $query->latest()->paginate(20);

        // Données pour les filtres
        $modules = Module::orderBy('nom')->get();
        $filieres = \App\Models\Filiere::active()->orderBy('nom')->get();
        $annees = \App\Models\AnneeAcademique::orderBy('date_debut', 'desc')->get();

        // Statistiques
        $stats = [
            'total' => FeuilleNote::count(),
            'validees' => FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)->count(),
            'en_attente' => FeuilleNote::where('statut', StatutFeuilleNote::SOUMIS)->count(),
            'verrouillees' => FeuilleNote::where('statut', StatutFeuilleNote::VERROUILLE)->count(),
            'brouillons' => FeuilleNote::where('statut', StatutFeuilleNote::BROUILLON)->count(),
            'rejetees' => FeuilleNote::where('statut', StatutFeuilleNote::REJETE)->count(),
        ];

        return view('feuilles-notes.index', compact('feuillesNotes', 'modules', 'filieres', 'annees', 'stats'));
    }

    /**
     * Affiche le formulaire de création.
     */
    public function create(): View
    {
        $modules = Module::with('filiere')->orderBy('nom')->get();
        $etudiants = Etudiant::orderBy('nom')->get();

        return view('feuilles-notes.create', compact('modules', 'etudiants'));
    }

    /**
     * Enregistre une nouvelle feuille de notes.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'module_id' => 'required|exists:modules,id',
            'date_examen' => 'required|date',
            'type_evaluation' => 'required|string|max:100',
            'remarques' => 'nullable|string',
        ]);

        $validated['code'] = 'FN-' . date('Y') . '-' . str_pad(FeuilleNote::count() + 1, 4, '0', STR_PAD_LEFT);
        $validated['enseignant_id'] = Auth::id();
        $validated['statut'] = StatutFeuilleNote::BROUILLON;

        $feuilleNote = FeuilleNote::create($validated);

        // Enregistrer dans l'historique
        HistoriqueValidation::enregistrer(
            $feuilleNote,
            null,
            Auth::user(),
            TypeAction::CREATION,
            'Création de la feuille de notes'
        );

        return redirect()->route('feuilles-notes.show', $feuilleNote)
            ->with('success', 'Feuille de notes créée avec succès.');
    }

    /**
     * Affiche une feuille de notes.
     */
    public function show(FeuilleNote $feuilleNote): View
    {
        $feuilleNote->load([
            'module.filiere',
            'notes.etudiant',
            'enseignant',
            'validateur',
            'anneeAcademique',
            'fichierImporte',
        ]);

        // Calculer les statistiques
        $stats = $this->calculerStatistiques($feuilleNote);

        return view('feuilles-notes.show', compact('feuilleNote', 'stats'));
    }

    /**
     * Affiche le formulaire d'édition.
     */
    public function edit(FeuilleNote $feuilleNote): View
    {
        if (!$feuilleNote->estModifiable()) {
            abort(403, 'Cette feuille de notes n\'est plus modifiable.');
        }

        $feuilleNote->load(['module', 'notes.etudiant']);
        $modules = Module::orderBy('nom')->get();

        return view('feuilles-notes.edit', compact('feuilleNote', 'modules'));
    }

    /**
     * Met à jour une feuille de notes.
     */
    public function update(Request $request, FeuilleNote $feuilleNote): RedirectResponse
    {
        if (!$feuilleNote->estModifiable()) {
            return back()->with('error', 'Cette feuille de notes n\'est plus modifiable.');
        }

        $validated = $request->validate([
            'date_examen' => 'required|date',
            'type_evaluation' => 'required|string|max:100',
            'remarques' => 'nullable|string',
        ]);

        $anciennesValeurs = $feuilleNote->only(['date_examen', 'type_evaluation', 'remarques']);

        $feuilleNote->update($validated);

        // Enregistrer dans l'historique
        HistoriqueValidation::enregistrer(
            $feuilleNote,
            null,
            Auth::user(),
            TypeAction::MODIFICATION,
            'Modification des informations de la feuille',
            $anciennesValeurs,
            $validated
        );

        return redirect()->route('feuilles-notes.show', $feuilleNote)
            ->with('success', 'Feuille de notes mise à jour.');
    }

    /**
     * Supprime une feuille de notes.
     */
    public function destroy(FeuilleNote $feuilleNote): RedirectResponse
    {
        if ($feuilleNote->statut === StatutFeuilleNote::VERROUILLE) {
            return back()->with('error', 'Impossible de supprimer une feuille verrouillée.');
        }

        $feuilleNote->delete();

        return redirect()->route('feuilles-notes.index')
            ->with('success', 'Feuille de notes supprimée.');
    }

    /**
     * Affiche l'historique d'une feuille de notes.
     */
    public function historique(FeuilleNote $feuilleNote): View
    {
        $feuilleNote->load(['historiqueValidations.user']);

        $historique = $feuilleNote->historiqueValidations()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('feuilles-notes.historique', compact('feuilleNote', 'historique'));
    }

    /**
     * Soumet la feuille de notes pour validation.
     */
    public function soumettre(FeuilleNote $feuilleNote): RedirectResponse
    {
        if ($feuilleNote->statut !== StatutFeuilleNote::BROUILLON) {
            return back()->with('error', 'Seules les feuilles en brouillon peuvent être soumises.');
        }

        // Vérifier qu'il y a des notes
        if ($feuilleNote->notes()->count() === 0) {
            return back()->with('error', 'Impossible de soumettre une feuille sans notes.');
        }

        $feuilleNote->soumettre();

        // Enregistrer dans l'historique
        HistoriqueValidation::enregistrer(
            $feuilleNote,
            null,
            Auth::user(),
            TypeAction::SOUMISSION,
            'Soumission pour validation'
        );

        return back()->with('success', 'Feuille de notes soumise pour validation.');
    }

    /**
     * Verrouille définitivement une feuille de notes validée.
     */
    public function verrouiller(FeuilleNote $feuilleNote): RedirectResponse
    {
        if ($feuilleNote->statut !== StatutFeuilleNote::VALIDE) {
            return back()->with('error', 'Seules les feuilles validées peuvent être verrouillées.');
        }

        $feuilleNote->verrouiller();

        // Enregistrer dans l'historique
        HistoriqueValidation::enregistrer(
            $feuilleNote,
            null,
            Auth::user(),
            TypeAction::VERROUILLAGE,
            'Verrouillage définitif de la feuille'
        );

        return back()->with('success', 'Feuille de notes verrouillée définitivement.');
    }

    /**
     * Génère un PDF de la feuille de notes.
     */
    public function generatePDF(FeuilleNote $feuilleNote): Response
    {
        $feuilleNote->load([
            'module.filiere.departement',
            'notes.etudiant',
            'enseignant',
            'validateur',
            'anneeAcademique',
        ]);

        $stats = $this->calculerStatistiques($feuilleNote);

        $pdf = Pdf::loadView('feuilles-notes.pdf', compact('feuilleNote', 'stats'));

        $nomFichier = 'feuille_notes_' . $feuilleNote->code . '.pdf';

        return $pdf->download($nomFichier);
    }

    /**
     * Affiche un aperçu de la feuille de notes.
     */
    public function apercu(FeuilleNote $feuilleNote): View
    {
        $feuilleNote->load([
            'module.filiere.departement',
            'notes.etudiant',
            'enseignant',
            'validateur',
            'anneeAcademique',
        ]);

        $stats = $this->calculerStatistiques($feuilleNote);

        return view('feuilles-notes.apercu', compact('feuilleNote', 'stats'));
    }

    /**
     * Calcule les statistiques d'une feuille de notes.
     */
    private function calculerStatistiques(FeuilleNote $feuilleNote): array
    {
        $notes = $feuilleNote->notes;

        if ($notes->isEmpty()) {
            return [
                'nombre_etudiants' => 0,
                'moyenne' => 0,
                'min' => 0,
                'max' => 0,
                'taux_reussite' => 0,
                'ecart_type' => 0,
            ];
        }

        $moyennes = $notes->pluck('moyenne')->filter()->values();

        $moyenne = $moyennes->avg() ?? 0;
        $min = $moyennes->min() ?? 0;
        $max = $moyennes->max() ?? 0;

        $reussis = $moyennes->filter(fn($m) => $m >= 10)->count();
        $tauxReussite = $moyennes->count() > 0 ? ($reussis / $moyennes->count()) * 100 : 0;

        // Calcul écart-type
        $ecartType = 0;
        if ($moyennes->count() > 1) {
            $variance = $moyennes->map(fn($m) => pow($m - $moyenne, 2))->avg();
            $ecartType = sqrt($variance);
        }

        return [
            'nombre_etudiants' => $notes->count(),
            'moyenne' => round($moyenne, 2),
            'min' => round($min, 2),
            'max' => round($max, 2),
            'taux_reussite' => round($tauxReussite, 1),
            'ecart_type' => round($ecartType, 2),
        ];
    }
}
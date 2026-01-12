<?php

namespace App\Http\Controllers;

use App\Enums\StatutFeuilleNote;
use App\Enums\TypeAction;
use App\Models\FeuilleNote;
use App\Models\HistoriqueValidation;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ValidationController extends Controller
{
    /**
     * Affiche la liste des feuilles en attente de validation.
     */
    public function index(Request $request): View
    {
        $tab = $request->get('tab', 'en_attente');

        $query = FeuilleNote::with(['module.filiere', 'enseignant', 'notes'])
            ->withCount('notes');

        // Filtrer selon l'onglet
        switch ($tab) {
            case 'validees':
                $query->where('statut', StatutFeuilleNote::VALIDE);
                break;
            case 'rejetees':
                $query->where('statut', StatutFeuilleNote::REJETE);
                break;
            case 'toutes':
                // Pas de filtre
                break;
            default:
                $query->where('statut', StatutFeuilleNote::SOUMIS);
        }

        // Filtres additionnels
        if ($request->filled('filiere_filter')) {
            $query->whereHas('module', fn($q) => $q->where('filiere_id', $request->filiere_filter));
        }

        if ($request->filled('module_filter')) {
            $query->where('module_id', $request->module_filter);
        }

        if ($request->filled('enseignant_filter')) {
            $query->where('enseignant_id', $request->enseignant_filter);
        }

        $feuillesEnAttente = $query->latest('soumis_at')->paginate(20);

        // Statistiques
        $stats = [
            'en_attente' => FeuilleNote::where('statut', StatutFeuilleNote::SOUMIS)->count(),
            'validees_today' => FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)
                ->whereDate('valide_at', today())->count(),
            'validees_total' => FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)->count(),
            'rejetees' => FeuilleNote::where('statut', StatutFeuilleNote::REJETE)->count(),
            'temps_moyen' => $this->calculerTempsMoyenValidation(),
        ];

        // Données pour les filtres
        $filieres = \App\Models\Filiere::active()->orderBy('nom')->get();
        $modules = \App\Models\Module::with('filiere')->orderBy('nom')->get();
        $enseignants = \App\Models\User::role('enseignant')->orderBy('name')->get();

        return view('validation.index', compact('feuillesEnAttente', 'stats', 'tab', 'filieres', 'modules', 'enseignants'));
    }

    /**
     * Affiche le détail d'une feuille pour validation.
     */
    public function show(FeuilleNote $feuilleNote): View
    {
        $feuilleNote->load([
            'module.filiere.departement',
            'notes.etudiant',
            'enseignant',
            'fichierImporte',
            'historiqueValidations.user',
        ]);

        // Statistiques de la feuille
        $notes = $feuilleNote->notes;
        $moyennes = $notes->pluck('moyenne')->filter();

        $stats = [
            'nombre_etudiants' => $notes->count(),
            'moyenne' => round($moyennes->avg() ?? 0, 2),
            'min' => round($moyennes->min() ?? 0, 2),
            'max' => round($moyennes->max() ?? 0, 2),
            'taux_reussite' => $moyennes->count() > 0
                ? round($moyennes->filter(fn($m) => $m >= 10)->count() / $moyennes->count() * 100, 1)
                : 0,
        ];

        return view('validation.detail', compact('feuilleNote', 'stats'));
    }

    /**
     * Valide une feuille de notes.
     */
    public function valider(Request $request, FeuilleNote $feuilleNote): RedirectResponse
    {
        if ($feuilleNote->statut !== StatutFeuilleNote::SOUMIS) {
            return back()->with('error', 'Seules les feuilles soumises peuvent être validées.');
        }

        $commentaire = $request->input('commentaire');

        DB::transaction(function () use ($feuilleNote, $commentaire) {
            $feuilleNote->valider(Auth::user());

            // Valider toutes les notes
            $feuilleNote->notes()->update(['statut' => 'valide']);

            // Historique
            HistoriqueValidation::enregistrer(
                $feuilleNote,
                null,
                Auth::user(),
                TypeAction::VALIDATION,
                $commentaire ?? 'Feuille validée'
            );
        });

        return redirect()->route('validation.index')
            ->with('success', 'Feuille de notes validée avec succès.');
    }

    /**
     * Rejette une feuille de notes.
     */
    public function rejeter(Request $request, FeuilleNote $feuilleNote): RedirectResponse
    {
        if ($feuilleNote->statut !== StatutFeuilleNote::SOUMIS) {
            return back()->with('error', 'Seules les feuilles soumises peuvent être rejetées.');
        }

        $validated = $request->validate([
            'motif' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($feuilleNote, $validated) {
            $feuilleNote->rejeter();

            // Historique
            HistoriqueValidation::enregistrer(
                $feuilleNote,
                null,
                Auth::user(),
                TypeAction::REJET,
                $validated['motif']
            );
        });

        return redirect()->route('validation.index')
            ->with('success', 'Feuille de notes rejetée.');
    }

    /**
     * Valide plusieurs feuilles en lot.
     */
    public function validerSelection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'feuilles' => 'required|array|min:1',
            'feuilles.*' => 'exists:feuilles_notes,id',
        ]);

        $count = 0;

        DB::transaction(function () use ($validated, &$count) {
            foreach ($validated['feuilles'] as $id) {
                $feuille = FeuilleNote::find($id);

                if ($feuille && $feuille->statut === StatutFeuilleNote::SOUMIS) {
                    $feuille->valider(Auth::user());
                    $feuille->notes()->update(['statut' => 'valide']);

                    HistoriqueValidation::enregistrer(
                        $feuille,
                        null,
                        Auth::user(),
                        TypeAction::VALIDATION,
                        'Validation en lot'
                    );

                    $count++;
                }
            }
        });

        return back()->with('success', "{$count} feuille(s) validée(s) avec succès.");
    }

    /**
     * Rejette plusieurs feuilles en lot.
     */
    public function rejeterSelection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'feuilles' => 'required|array|min:1',
            'feuilles.*' => 'exists:feuilles_notes,id',
            'motif' => 'required|string|max:500',
        ]);

        $count = 0;

        DB::transaction(function () use ($validated, &$count) {
            foreach ($validated['feuilles'] as $id) {
                $feuille = FeuilleNote::find($id);

                if ($feuille && $feuille->statut === StatutFeuilleNote::SOUMIS) {
                    $feuille->rejeter();

                    HistoriqueValidation::enregistrer(
                        $feuille,
                        null,
                        Auth::user(),
                        TypeAction::REJET,
                        $validated['motif']
                    );

                    $count++;
                }
            }
        });

        return back()->with('success', "{$count} feuille(s) rejetée(s).");
    }

    /**
     * Met à jour une note individuelle.
     */
    public function updateNote(Request $request, Note $note): RedirectResponse
    {
        $validated = $request->validate([
            'note_examen' => 'nullable|numeric|min:0|max:20',
            'note_cc' => 'nullable|numeric|min:0|max:20',
            'note_tp' => 'nullable|numeric|min:0|max:20',
            'commentaire' => 'nullable|string|max:255',
        ]);

        $anciennesValeurs = $note->only(['note_examen', 'note_cc', 'note_tp', 'moyenne']);

        $note->update($validated);

        // Historique
        HistoriqueValidation::enregistrer(
            $note->feuilleNote,
            $note,
            Auth::user(),
            TypeAction::MODIFICATION,
            'Modification de note pour ' . $note->etudiant->nom_complet,
            $anciennesValeurs,
            $note->only(['note_examen', 'note_cc', 'note_tp', 'moyenne'])
        );

        return back()->with('success', 'Note mise à jour avec succès.');
    }

    /**
     * Affiche les statistiques de validation.
     */
    public function statistiques(): View
    {
        $stats = [
            'total_feuilles' => FeuilleNote::count(),
            'en_attente' => FeuilleNote::where('statut', StatutFeuilleNote::SOUMIS)->count(),
            'validees' => FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)->count(),
            'rejetees' => FeuilleNote::where('statut', StatutFeuilleNote::REJETE)->count(),
            'verrouillees' => FeuilleNote::where('statut', StatutFeuilleNote::VERROUILLE)->count(),

            // Par période
            'validees_semaine' => FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)
                ->whereBetween('valide_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
            'validees_mois' => FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)
                ->whereMonth('valide_at', now()->month)
                ->count(),

            // Temps moyen
            'temps_moyen' => $this->calculerTempsMoyenValidation(),
        ];

        // Top validateurs
        $topValidateurs = FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)
            ->whereNotNull('validateur_id')
            ->select('validateur_id', DB::raw('count(*) as total'))
            ->groupBy('validateur_id')
            ->with('validateur')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return view('validation.statistiques', compact('stats', 'topValidateurs'));
    }

    /**
     * Ajoute un commentaire à une feuille.
     */
    public function ajouterCommentaire(Request $request, FeuilleNote $feuilleNote): RedirectResponse
    {
        $validated = $request->validate([
            'commentaire' => 'required|string|max:1000',
        ]);

        HistoriqueValidation::enregistrer(
            $feuilleNote,
            null,
            Auth::user(),
            TypeAction::COMMENTAIRE,
            $validated['commentaire']
        );

        return back()->with('success', 'Commentaire ajouté.');
    }

    /**
     * Calcule le temps moyen de validation.
     */
    private function calculerTempsMoyenValidation(): string
    {
        $feuilles = FeuilleNote::where('statut', StatutFeuilleNote::VALIDE)
            ->whereNotNull('soumis_at')
            ->whereNotNull('valide_at')
            ->get();

        if ($feuilles->isEmpty()) {
            return '0';
        }

        $totalMinutes = $feuilles->sum(function ($f) {
            return $f->soumis_at->diffInMinutes($f->valide_at);
        });

        $moyenne = $totalMinutes / $feuilles->count();

        if ($moyenne < 60) {
            return round($moyenne, 1) . ' min';
        }

        return round($moyenne / 60, 1) . ' h';
    }
}
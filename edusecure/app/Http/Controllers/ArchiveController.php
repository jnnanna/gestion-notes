<?php

namespace App\Http\Controllers;

use App\Enums\StatutFeuilleNote;
use App\Enums\TypeAction;
use App\Models\AnneeAcademique;
use App\Models\Archive;
use App\Models\FeuilleNote;
use App\Models\Filiere;
use App\Models\HistoriqueValidation;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArchiveController extends Controller
{
    /**
     * Affiche la liste des archives.
     */
    public function index(Request $request): View
    {
        $query = Archive::with(['anneeAcademique', 'archivePar']);

        // Filtres
        if ($request->filled('annee_academique_id')) {
            $query->where('annee_academique_id', $request->annee_academique_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $archives = $query->latest()->paginate(20);

        $anneesAcademiques = AnneeAcademique::orderBy('date_debut', 'desc')->get();

        // Statistiques
        $stats = [
            'total' => Archive::count(),
            'feuilles' => Archive::where('type', 'feuille_note')->count(),
            'exports' => Archive::where('type', 'export')->count(),
            'taille_totale' => $this->calculerTailleTotale(),
        ];

        return view('archives.index', compact('archives', 'anneesAcademiques', 'stats'));
    }

    /**
     * Recherche dans les archives.
     */
    public function recherche(Request $request): View
    {
        $query = Archive::with(['anneeAcademique', 'feuilleNote.module', 'archivePar']);

        // Recherche textuelle
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhereHas('feuilleNote', function ($fq) use ($search) {
                        $fq->where('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('feuilleNote.module', function ($mq) use ($search) {
                        $mq->where('nom', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        // Filtre par année académique
        if ($request->filled('annee_academique_id')) {
            $query->where('annee_academique_id', $request->annee_academique_id);
        }

        // Filtre par type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filtre par date
        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        $archives = $query->latest()->paginate(20);

        $anneesAcademiques = AnneeAcademique::orderBy('date_debut', 'desc')->get();
        $filieres = Filiere::active()->orderBy('nom')->get();

        return view('archives.recherche', compact('archives', 'anneesAcademiques', 'filieres'));
    }

    /**
     * Affiche une archive.
     */
    public function show(Archive $archive): View
    {
        $archive->load(['anneeAcademique', 'feuilleNote.module', 'feuilleNote.notes.etudiant', 'archivePar']);

        return view('archives.show', compact('archive'));
    }

    /**
     * Archive une feuille de notes.
     */
    public function archiverFeuille(FeuilleNote $feuilleNote): RedirectResponse
    {
        // Vérifier que la feuille est verrouillée
        if ($feuilleNote->statut !== StatutFeuilleNote::VERROUILLE) {
            return back()->with('error', 'Seules les feuilles verrouillées peuvent être archivées.');
        }

        // Vérifier qu'elle n'est pas déjà archivée
        if (Archive::where('feuille_note_id', $feuilleNote->id)->exists()) {
            return back()->with('error', 'Cette feuille est déjà archivée.');
        }

        DB::beginTransaction();

        try {
            $feuilleNote->load(['module', 'notes.etudiant']);

            // Créer le fichier d'archive (JSON des données)
            $donnees = [
                'feuille' => $feuilleNote->toArray(),
                'module' => $feuilleNote->module?->toArray(),
                'notes' => $feuilleNote->notes->toArray(),
                'archive_date' => now()->toIso8601String(),
                'archive_par' => Auth::user()->name,
            ];

            $nomFichier = 'archive_' . $feuilleNote->code . '_' . Str::random(8) . '.json';
            $chemin = 'archives/' . ($feuilleNote->annee_academique_id ?? 'inconnu') . '/' . $nomFichier;

            Storage::put($chemin, json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // Créer l'enregistrement d'archive
            Archive::create([
                'annee_academique_id' => $feuilleNote->annee_academique_id ?? AnneeAcademique::where('actif', true)->first()?->id,
                'feuille_note_id' => $feuilleNote->id,
                'type' => 'feuille_note',
                'nom' => 'Feuille ' . $feuilleNote->code . ' - ' . $feuilleNote->module?->nom,
                'chemin' => $chemin,
                'metadata' => [
                    'module' => $feuilleNote->module?->nom,
                    'nb_notes' => $feuilleNote->notes->count(),
                    'date_examen' => $feuilleNote->date_examen?->format('d/m/Y'),
                ],
                'archive_par' => Auth::id(),
            ]);

            // Historique
            HistoriqueValidation::enregistrer(
                $feuilleNote,
                null,
                Auth::user(),
                TypeAction::ARCHIVAGE,
                'Feuille archivée'
            );

            DB::commit();

            return back()->with('success', 'Feuille de notes archivée avec succès.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de l\'archivage: ' . $e->getMessage());
        }
    }

    /**
     * Archive toutes les feuilles d'une année académique.
     */
    public function archiverAnnee(AnneeAcademique $anneeAcademique): RedirectResponse
    {
        $feuilles = FeuilleNote::where('annee_academique_id', $anneeAcademique->id)
            ->where('statut', StatutFeuilleNote::VERROUILLE)
            ->whereDoesntHave('archives')
            ->get();

        if ($feuilles->isEmpty()) {
            return back()->with('info', 'Aucune feuille à archiver pour cette année.');
        }

        $archivees = 0;
        $erreurs = 0;

        DB::beginTransaction();

        try {
            foreach ($feuilles as $feuille) {
                try {
                    $feuille->load(['module', 'notes.etudiant']);

                    $donnees = [
                        'feuille' => $feuille->toArray(),
                        'module' => $feuille->module?->toArray(),
                        'notes' => $feuille->notes->toArray(),
                        'archive_date' => now()->toIso8601String(),
                    ];

                    $nomFichier = 'archive_' . $feuille->code . '_' . Str::random(8) . '.json';
                    $chemin = 'archives/' . $anneeAcademique->id . '/' . $nomFichier;

                    Storage::put($chemin, json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                    Archive::create([
                        'annee_academique_id' => $anneeAcademique->id,
                        'feuille_note_id' => $feuille->id,
                        'type' => 'feuille_note',
                        'nom' => 'Feuille ' . $feuille->code,
                        'chemin' => $chemin,
                        'metadata' => [
                            'module' => $feuille->module?->nom,
                            'nb_notes' => $feuille->notes->count(),
                        ],
                        'archive_par' => Auth::id(),
                    ]);

                    $archivees++;
                } catch (\Exception $e) {
                    $erreurs++;
                }
            }

            DB::commit();

            return back()->with('success', "{$archivees} feuille(s) archivée(s), {$erreurs} erreur(s).");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de l\'archivage: ' . $e->getMessage());
        }
    }

    /**
     * Télécharge une archive.
     */
    public function telecharger(Archive $archive): BinaryFileResponse|RedirectResponse
    {
        if (!Storage::exists($archive->chemin)) {
            return back()->with('error', 'Fichier d\'archive introuvable.');
        }

        return response()->download(
            Storage::path($archive->chemin),
            $archive->nom . '.json'
        );
    }

    /**
     * Calcule la taille totale des archives.
     */
    private function calculerTailleTotale(): string
    {
        $taille = 0;

        foreach (Archive::all() as $archive) {
            if (Storage::exists($archive->chemin)) {
                $taille += Storage::size($archive->chemin);
            }
        }

        if ($taille < 1024) {
            return $taille . ' B';
        } elseif ($taille < 1024 * 1024) {
            return round($taille / 1024, 2) . ' KB';
        } elseif ($taille < 1024 * 1024 * 1024) {
            return round($taille / (1024 * 1024), 2) . ' MB';
        }

        return round($taille / (1024 * 1024 * 1024), 2) . ' GB';
    }
}
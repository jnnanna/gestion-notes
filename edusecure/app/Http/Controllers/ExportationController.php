<?php

namespace App\Http\Controllers;

use App\Enums\TypeDocument;
use App\Enums\TypeExport;
use App\Models\AnneeAcademique;
use App\Models\Etudiant;
use App\Models\Export;
use App\Models\FeuilleNote;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\Semestre;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportationController extends Controller
{
    /**
     * Affiche la page d'exportation.
     */
    public function index(): View
    {
        $filieres = Filiere::active()->orderBy('nom')->get();
        $modules = Module::orderBy('nom')->get();
        $semestres = Semestre::orderBy('code')->get();
        $anneesAcademiques = AnneeAcademique::orderBy('date_debut', 'desc')->get();

        // Types de documents disponibles
        $typesDocuments = TypeDocument::cases();
        $formats = TypeExport::cases();

        return view('exportation.index', compact(
            'filieres',
            'modules',
            'semestres',
            'anneesAcademiques',
            'typesDocuments',
            'formats'
        ));
    }

    /**
     * Génère un export.
     */
    public function generer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type_document' => 'required|string',
            'format' => 'required|string|in:pdf,excel,csv',
            'filiere_id' => 'nullable|exists:filieres,id',
            'module_id' => 'nullable|exists:modules,id',
            'semestre_id' => 'nullable|exists:semestres,id',
            'annee_academique_id' => 'nullable|exists:annees_academiques,id',
            'etudiant_id' => 'nullable|exists:etudiants,id',
        ]);

        try {
            $typeDocument = TypeDocument::from($validated['type_document']);
            $format = TypeExport::from($validated['format']);

            // Générer le contenu selon le type
            $data = $this->collecterDonnees($typeDocument, $validated);

            // Générer le fichier
            $nomFichier = $this->genererNomFichier($typeDocument, $format);
            $chemin = 'exports/' . Auth::id() . '/' . $nomFichier;

            if ($format === TypeExport::PDF) {
                $contenu = $this->genererPDF($typeDocument, $data);
                Storage::put($chemin, $contenu);
            } else {
                // Excel/CSV
                $contenu = $this->genererExcel($typeDocument, $data, $format);
                Storage::put($chemin, $contenu);
            }

            // Créer l'enregistrement
            $export = Export::create([
                'user_id' => Auth::id(),
                'type_document' => $typeDocument,
                'format' => $format,
                'nom_fichier' => $nomFichier,
                'chemin' => $chemin,
                'parametres' => $validated,
                'taille' => Storage::size($chemin),
                'expire_at' => now()->addDays(7),
            ]);

            return redirect()->route('exportation.historique')
                ->with('success', 'Export généré avec succès. Vous pouvez le télécharger ci-dessous.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la génération: ' . $e->getMessage());
        }
    }

    /**
     * Affiche l'historique des exports.
     */
    public function historique(Request $request): View
    {
        $query = Export::where('user_id', Auth::id());

        // Filtres
        if ($request->filled('type_filter')) {
            $query->where('type_document', $request->type_filter);
        }

        if ($request->filled('format_filter')) {
            $query->where('format', $request->format_filter);
        }

        if ($request->filled('statut_filter')) {
            if ($request->statut_filter === 'disponible') {
                $query->nonExpires();
            } elseif ($request->statut_filter === 'expire') {
                $query->expires();
            }
        }

        if ($request->filled('date_filter')) {
            $query->whereDate('created_at', $request->date_filter);
        }

        $exports = $query->latest()->paginate(20)->withQueryString();

        // Statistiques
        $baseQuery = Export::where('user_id', Auth::id());
        $stats = [
            'total' => $baseQuery->count(),
            'disponibles' => (clone $baseQuery)->nonExpires()->count(),
            'expires' => (clone $baseQuery)->expires()->count(),
            'espace' => round($baseQuery->sum('taille') / (1024 * 1024), 1), // En MB
        ];

        return view('exportation.historique', compact('exports', 'stats'));
    }

    /**
     * Télécharge un export.
     */
    public function telecharger(Export $export): BinaryFileResponse|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        // Vérifier les droits
        if ($export->user_id !== Auth::id() && !$user->hasRole(['super-admin', 'gestionnaire'])) {
            abort(403);
        }

        if ($export->est_expire) {
            return back()->with('error', 'Ce fichier a expiré.');
        }

        if (!Storage::exists($export->chemin)) {
            return back()->with('error', 'Fichier introuvable.');
        }

        $export->incrementerTelechargements();

        return response()->download(
            Storage::path($export->chemin),
            $export->nom_fichier
        );
    }

    /**
     * Affiche un aperçu avant export.
     */
    public function apercu(Request $request): View
    {
        $validated = $request->validate([
            'type_document' => 'required|string',
            'filiere_id' => 'nullable|exists:filieres,id',
            'module_id' => 'nullable|exists:modules,id',
        ]);

        $typeDocument = TypeDocument::tryFrom($validated['type_document']);
        $data = $typeDocument ? $this->collecterDonnees($typeDocument, $validated) : [];

        return view('exportation.apercu', compact('data', 'typeDocument'));
    }

    /**
     * Supprime un export.
     */
    public function destroy(Export $export): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        if ($export->user_id !== Auth::id() && !$user->hasRole('super-admin')) {
            abort(403);
        }

        $export->supprimer();

        return back()->with('success', 'Export supprimé.');
    }

    /**
     * Nettoie les exports expirés.
     */
    public function nettoyerExpires(): RedirectResponse
    {
        $count = Export::nettoyerExpires();

        return back()->with('success', "{$count} export(s) expiré(s) supprimé(s).");
    }

    /**
     * Collecte les données selon le type de document.
     */
    private function collecterDonnees(TypeDocument $type, array $filtres): array
    {
        switch ($type) {
            case TypeDocument::RELEVE_NOTES:
                return $this->collecterReleveNotes($filtres);

            case TypeDocument::PV_DELIBERATION:
                return $this->collecterPVDeliberation($filtres);

            case TypeDocument::BULLETIN:
                return $this->collecterBulletin($filtres);

            case TypeDocument::LISTE_ETUDIANTS:
                return $this->collecterListeEtudiants($filtres);

            case TypeDocument::STATISTIQUES:
                return $this->collecterStatistiques($filtres);

            default:
                return [];
        }
    }

    /**
     * Collecte les données pour un relevé de notes.
     */
    private function collecterReleveNotes(array $filtres): array
    {
        $query = Etudiant::with(['notes.module', 'filiere']);

        if (!empty($filtres['etudiant_id'])) {
            $query->where('id', $filtres['etudiant_id']);
        }

        if (!empty($filtres['filiere_id'])) {
            $query->where('filiere_id', $filtres['filiere_id']);
        }

        return [
            'etudiants' => $query->get(),
            'titre' => 'Relevé de Notes',
            'date' => now()->format('d/m/Y'),
        ];
    }

    /**
     * Collecte les données pour un PV de délibération.
     */
    private function collecterPVDeliberation(array $filtres): array
    {
        $query = FeuilleNote::with(['module.filiere', 'notes.etudiant'])
            ->where('statut', 'valide');

        if (!empty($filtres['module_id'])) {
            $query->where('module_id', $filtres['module_id']);
        }

        if (!empty($filtres['filiere_id'])) {
            $query->whereHas('module', fn($q) => $q->where('filiere_id', $filtres['filiere_id']));
        }

        $feuilles = $query->get();

        return [
            'feuilles' => $feuilles,
            'titre' => 'Procès-Verbal de Délibération',
            'date' => now()->format('d/m/Y'),
        ];
    }

    /**
     * Collecte les données pour un bulletin.
     */
    private function collecterBulletin(array $filtres): array
    {
        if (empty($filtres['etudiant_id'])) {
            return ['etudiant' => null];
        }

        $etudiant = Etudiant::with(['notes.module', 'filiere.departement'])
            ->find($filtres['etudiant_id']);

        return [
            'etudiant' => $etudiant,
            'titre' => 'Bulletin de Notes',
            'date' => now()->format('d/m/Y'),
        ];
    }

    /**
     * Collecte la liste des étudiants.
     */
    private function collecterListeEtudiants(array $filtres): array
    {
        $query = Etudiant::with('filiere')->orderBy('nom');

        if (!empty($filtres['filiere_id'])) {
            $query->where('filiere_id', $filtres['filiere_id']);
        }

        return [
            'etudiants' => $query->get(),
            'titre' => 'Liste des Étudiants',
            'date' => now()->format('d/m/Y'),
        ];
    }

    /**
     * Collecte les statistiques.
     */
    private function collecterStatistiques(array $filtres): array
    {
        $query = FeuilleNote::with('notes');

        if (!empty($filtres['filiere_id'])) {
            $query->whereHas('module', fn($q) => $q->where('filiere_id', $filtres['filiere_id']));
        }

        $feuilles = $query->get();

        $notes = $feuilles->flatMap->notes->pluck('moyenne')->filter();

        return [
            'total_feuilles' => $feuilles->count(),
            'total_notes' => $notes->count(),
            'moyenne_generale' => round($notes->avg() ?? 0, 2),
            'taux_reussite' => $notes->count() > 0
                ? round($notes->filter(fn($n) => $n >= 10)->count() / $notes->count() * 100, 1)
                : 0,
            'titre' => 'Statistiques',
            'date' => now()->format('d/m/Y'),
        ];
    }

    /**
     * Génère un PDF.
     */
    private function genererPDF(TypeDocument $type, array $data): string
    {
        $view = match ($type) {
            TypeDocument::RELEVE_NOTES => 'exports.releve-notes',
            TypeDocument::PV_DELIBERATION => 'exports.pv-deliberation',
            TypeDocument::BULLETIN => 'exports.bulletin',
            TypeDocument::LISTE_ETUDIANTS => 'exports.liste-etudiants',
            TypeDocument::STATISTIQUES => 'exports.statistiques',
        };

        $pdf = Pdf::loadView($view, $data);

        return $pdf->output();
    }

    /**
     * Génère un Excel/CSV.
     */
    private function genererExcel(TypeDocument $type, array $data, TypeExport $format): string
    {
        // Pour simplifier, on génère un CSV basique
        // En production, utiliser Maatwebsite/Excel pour des exports plus riches
        $lignes = [];

        switch ($type) {
            case TypeDocument::LISTE_ETUDIANTS:
                $lignes[] = ['Matricule', 'Nom', 'Prénom', 'Email', 'Filière', 'Niveau'];
                foreach ($data['etudiants'] ?? [] as $etudiant) {
                    $lignes[] = [
                        $etudiant->matricule,
                        $etudiant->nom,
                        $etudiant->prenom,
                        $etudiant->email,
                        $etudiant->filiere?->nom ?? '',
                        $etudiant->niveau,
                    ];
                }
                break;

            case TypeDocument::STATISTIQUES:
                $lignes[] = ['Indicateur', 'Valeur'];
                $lignes[] = ['Total feuilles', $data['total_feuilles'] ?? 0];
                $lignes[] = ['Total notes', $data['total_notes'] ?? 0];
                $lignes[] = ['Moyenne générale', $data['moyenne_generale'] ?? 0];
                $lignes[] = ['Taux de réussite', ($data['taux_reussite'] ?? 0) . '%'];
                break;

            default:
                $lignes[] = ['Export non disponible en format Excel/CSV'];
        }

        // Convertir en CSV
        $output = fopen('php://temp', 'r+');
        foreach ($lignes as $ligne) {
            fputcsv($output, $ligne, $format === TypeExport::CSV ? ',' : ';');
        }
        rewind($output);
        $contenu = stream_get_contents($output);
        fclose($output);

        return $contenu;
    }

    /**
     * Génère un nom de fichier unique.
     */
    private function genererNomFichier(TypeDocument $type, TypeExport $format): string
    {
        $prefixe = match ($type) {
            TypeDocument::RELEVE_NOTES => 'releve',
            TypeDocument::PV_DELIBERATION => 'pv',
            TypeDocument::BULLETIN => 'bulletin',
            TypeDocument::LISTE_ETUDIANTS => 'liste',
            TypeDocument::STATISTIQUES => 'stats',
        };

        $extension = match ($format) {
            TypeExport::PDF => 'pdf',
            TypeExport::EXCEL => 'xlsx',
            TypeExport::CSV => 'csv',
        };

        return $prefixe . '_' . date('Ymd_His') . '_' . Str::random(6) . '.' . $extension;
    }
}
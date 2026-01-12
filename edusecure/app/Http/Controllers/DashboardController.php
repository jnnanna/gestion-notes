<?php

namespace App\Http\Controllers;

use App\Enums\StatutFeuilleNote;
use App\Enums\StatutImportation;
use App\Models\AnneeAcademique;
use App\Models\Etudiant;
use App\Models\FeuilleNote;
use App\Models\HistoriqueValidation;
use App\Models\Importation;
use App\Models\Module;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the dashboard. 
     */
    public function index(): View
    {
        // Récupérer les statistiques
        $stats = $this->getStatistics();
        
        // Récupérer les activités récentes
        $activites = $this->getRecentActivities();
        
        // Récupérer les alertes
        $alertes = $this->getAlerts();

        // Statistiques par mois pour le graphique
        $evolutionMensuelle = $this->getEvolutionMensuelle();

        // Répartition des feuilles par statut
        $repartitionStatuts = $this->getRepartitionStatuts();
        
        return view('dashboard.index', compact('stats', 'activites', 'alertes', 'evolutionMensuelle', 'repartitionStatuts'));
    }
    
    /**
     * Get dashboard statistics.
     */
    private function getStatistics(): array
    {
        $anneeActive = AnneeAcademique::where('actif', true)->first();
        $anneeId = $anneeActive?->id;

        // Compter les feuilles scannées (importations terminées)
        $feuillesScannees = Importation::when($anneeId, fn($q) => $q->where('annee_academique_id', $anneeId))
            ->where('statut', StatutImportation::TERMINE)
            ->count();

        // Modules actifs
        $modulesActifs = Module::where('actif', true)->count();

        // Validations en attente (feuilles soumises)
        $validationsRequises = FeuilleNote::when($anneeId, fn($q) => $q->where('annee_academique_id', $anneeId))
            ->where('statut', StatutFeuilleNote::SOUMIS)
            ->count();

        // Alertes système (importations en erreur + feuilles rejetées)
        $importationsErreur = Importation::when($anneeId, fn($q) => $q->where('annee_academique_id', $anneeId))
            ->where('statut', StatutImportation::ERREUR)
            ->count();

        $feuillesRejetees = FeuilleNote::when($anneeId, fn($q) => $q->where('annee_academique_id', $anneeId))
            ->where('statut', StatutFeuilleNote::REJETE)
            ->count();

        $alertesSysteme = $importationsErreur + $feuillesRejetees;

        return [
            'feuilles_scannees' => number_format($feuillesScannees, 0, ',', ' '),
            'modules_actifs' => $modulesActifs,
            'validations_requises' => $validationsRequises,
            'alertes_systeme' => $alertesSysteme,
        ];
    }
    
    /**
     * Get recent activities. 
     */
    private function getRecentActivities(): array
    {
        $activites = [];

        // Récupérer les dernières feuilles de notes avec leurs modules et créateurs
        $feuilles = FeuilleNote::with(['module', 'creePar'])
            ->latest('updated_at')
            ->limit(10)
            ->get();

        foreach ($feuilles as $feuille) {
            $code = $feuille->module ? substr($feuille->module->code, 0, 2) : 'XX';
            
            $activites[] = [
                'id' => $feuille->id,
                'code' => $code,
                'module' => $feuille->module?->nom ?? 'Module inconnu',
                'professeur' => $feuille->creePar?->name ?? 'Utilisateur inconnu',
                'date' => $feuille->updated_at->format('d M, H:i'),
                'statut' => $this->mapStatutToView($feuille->statut),
            ];
        }

        return $activites;
    }

    /**
     * Map le statut enum vers une valeur pour la vue.
     */
    private function mapStatutToView(?StatutFeuilleNote $statut): string
    {
        return match ($statut) {
            StatutFeuilleNote::VALIDE, StatutFeuilleNote::VERROUILLE => 'valide',
            StatutFeuilleNote::BROUILLON, StatutFeuilleNote::SOUMIS => 'en_attente',
            StatutFeuilleNote::REJETE => 'erreur',
            default => 'en_attente',
        };
    }
    
    /**
     * Get system alerts.
     */
    private function getAlerts(): array
    {
        $alertes = [];

        // Modules avec moyenne critique (< 8)
        $modulesAvecMoyenneBasse = Module::with(['feuillesNotes.notes'])
            ->whereHas('feuillesNotes.notes')
            ->get()
            ->filter(function ($module) {
                $toutesNotes = $module->feuillesNotes->flatMap->notes;
                if ($toutesNotes->isEmpty()) return false;
                
                $moyenne = $toutesNotes->avg('note');
                return $moyenne < 8;
            })
            ->take(3);

        foreach ($modulesAvecMoyenneBasse as $module) {
            $moyenne = $module->feuillesNotes->flatMap->notes->avg('note');
            $alertes[] = [
                'type' => 'orange',
                'icon' => 'warning',
                'titre' => 'Moyenne Critique',
                'message' => sprintf('Module "%s" : La moyenne est de %.2f/20.', 
                    $module->nom, $moyenne),
            ];
        }

        // Importations en erreur
        $importationsErreur = Importation::where('statut', StatutImportation::ERREUR)
            ->latest()
            ->limit(2)
            ->get();

        foreach ($importationsErreur as $importation) {
            $alertes[] = [
                'type' => 'red',
                'icon' => 'error',
                'titre' => 'Erreur d\'importation',
                'message' => sprintf('Importation #%d a échoué. Veuillez vérifier le fichier.', $importation->id),
                'action' => 'Voir détails',
                'action_url' => route('importations.show', $importation),
            ];
        }

        // Feuilles rejetées nécessitant attention
        $feuillesRejetees = FeuilleNote::where('statut', StatutFeuilleNote::REJETE)
            ->with('module')
            ->latest()
            ->limit(2)
            ->get();

        foreach ($feuillesRejetees as $feuille) {
            $alertes[] = [
                'type' => 'yellow',
                'icon' => 'warning',
                'titre' => 'Feuille Rejetée',
                'message' => sprintf('Feuille "%s" rejetée. Corrections requises.', 
                    $feuille->code),
                'action' => 'Corriger',
                'action_url' => route('feuilles-notes.edit', $feuille),
            ];
        }

        return array_slice($alertes, 0, 5); // Limiter à 5 alertes
    }

    /**
     * Évolution mensuelle des importations/validations.
     */
    private function getEvolutionMensuelle(): array
    {
        $mois = [];
        $importations = [];
        $validations = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $mois[] = $date->translatedFormat('M');

            $importations[] = Importation::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();

            $validations[] = FeuilleNote::whereMonth('updated_at', $date->month)
                ->whereYear('updated_at', $date->year)
                ->where('statut', StatutFeuilleNote::VALIDE)
                ->count();
        }

        return [
            'labels' => $mois,
            'importations' => $importations,
            'validations' => $validations,
        ];
    }

    /**
     * Répartition des feuilles par statut.
     */
    private function getRepartitionStatuts(): array
    {
        $statuts = FeuilleNote::select('statut', DB::raw('count(*) as total'))
            ->groupBy('statut')
            ->pluck('total', 'statut')
            ->toArray();

        return [
            'brouillon' => $statuts[StatutFeuilleNote::BROUILLON->value] ?? 0,
            'soumis' => $statuts[StatutFeuilleNote::SOUMIS->value] ?? 0,
            'valide' => $statuts[StatutFeuilleNote::VALIDE->value] ?? 0,
            'rejete' => $statuts[StatutFeuilleNote::REJETE->value] ?? 0,
            'verrouille' => $statuts[StatutFeuilleNote::VERROUILLE->value] ?? 0,
        ];
    }

    /**
     * API endpoint for statistics (for AJAX refresh).
     */
    public function stats(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'stats' => $this->getStatistics(),
            'evolution' => $this->getEvolutionMensuelle(),
            'repartition' => $this->getRepartitionStatuts(),
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\AnneeAcademique;
use App\Models\Departement;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\Note;
use App\Services\NoteCalculService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RapportController extends Controller
{
    public function __construct(
        private NoteCalculService $noteCalculService
    ) {}

    /**
     * Page principale des rapports
     */
    public function index()
    {
        $anneeActive = AnneeAcademique::where('actif', true)->orderByDesc('date_debut')->first();
        
        $stats = [
            'moyenne_globale' => $this->getMoyenneGlobale($anneeActive),
            'taux_reussite' => $this->getTauxReussiteGlobal($anneeActive),
            'nb_filieres' => Filiere::count(),
            'nb_etudiants' => Etudiant::count(),
        ];

        $annees = AnneeAcademique::orderByDesc('date_debut')->get();

        return view('rapports.index', compact('stats', 'annees'));
    }

    /**
     * Rapport des moyennes
     */
    public function moyennes(Request $request)
    {
        $annees = AnneeAcademique::orderByDesc('date_debut')->get();
        $departements = Departement::orderBy('nom')->get();
        $filieres = Filiere::orderBy('nom')->get();

        $anneeActive = $request->filled('annee') 
            ? AnneeAcademique::find($request->annee)
            : AnneeAcademique::where('actif', true)->orderByDesc('date_debut')->first();

        // Stats globales
        $stats = $this->getStatsMoyennes($anneeActive);

        // Moyennes par filière
        $moyennes_filieres = $this->getMoyennesParFiliere($anneeActive, $request->departement);

        // Moyennes par module
        $moyennes_modules = $this->getMoyennesParModule($anneeActive, $request->filiere);

        return view('rapports.moyennes', compact(
            'annees', 
            'departements', 
            'filieres', 
            'stats', 
            'moyennes_filieres', 
            'moyennes_modules'
        ));
    }

    /**
     * Rapport des taux de réussite
     */
    public function reussite(Request $request)
    {
        $anneeActive = AnneeAcademique::where('actif', true)->orderByDesc('date_debut')->first();

        // Stats globales
        $totalEtudiants = Etudiant::count();
        $nbAdmis = $this->getNombreAdmis($anneeActive);
        $nbAjournes = $totalEtudiants - $nbAdmis;
        $tauxGlobal = $totalEtudiants > 0 ? round(($nbAdmis / $totalEtudiants) * 100, 1) : 0;

        $stats = [
            'taux_global' => $tauxGlobal,
            'nb_admis' => $nbAdmis,
            'nb_ajournes' => $nbAjournes,
            'evolution' => $this->getEvolutionTauxReussite(),
            'mention_tb' => $this->getNombreParMention('tres_bien', $anneeActive),
            'mention_b' => $this->getNombreParMention('bien', $anneeActive),
            'mention_ab' => $this->getNombreParMention('assez_bien', $anneeActive),
            'mention_p' => $this->getNombreParMention('passable', $anneeActive),
            'mention_i' => $nbAjournes,
        ];

        // Taux par filière
        $taux_filieres = $this->getTauxParFiliere($anneeActive);

        // Historique
        $historique = $this->getHistoriqueTauxReussite();

        return view('rapports.reussite', compact('stats', 'taux_filieres', 'historique'));
    }

    /**
     * Comparaison entre filières ou années
     */
    public function comparaison(Request $request)
    {
        $filieres = Filiere::orderBy('nom')->get();
        $annees = AnneeAcademique::orderByDesc('date_debut')->get();

        $comparaison_filieres = [];
        $comparaison_annees = [];

        if ($request->filled('filiere1') && $request->filled('filiere2')) {
            $comparaison_filieres = $this->comparerFilieres(
                $request->filiere1, 
                $request->filiere2
            );
        }

        if ($request->mode === 'annees' && $request->filled('annee1') && $request->filled('annee2')) {
            $comparaison_annees = $this->comparerAnnees(
                $request->annee1, 
                $request->annee2
            );
        }

        return view('rapports.comparaison', compact(
            'filieres', 
            'annees', 
            'comparaison_filieres', 
            'comparaison_annees'
        ));
    }

    // ========================================
    // MÉTHODES PRIVÉES
    // ========================================

    private function getMoyenneGlobale(?AnneeAcademique $annee): float
    {
        $query = Note::query();
        
        if ($annee) {
            $query->whereHas('feuilleNote', function ($q) use ($annee) {
                $q->where('annee_academique_id', $annee->id);
            });
        }

        return round($query->whereNotNull('moyenne')->avg('moyenne') ?? 0, 2);
    }

    private function getTauxReussiteGlobal(?AnneeAcademique $annee): float
    {
        $totalEtudiants = Etudiant::count();
        if ($totalEtudiants === 0) return 0;

        $nbAdmis = $this->getNombreAdmis($annee);
        
        return round(($nbAdmis / $totalEtudiants) * 100, 1);
    }

    private function getNombreAdmis(?AnneeAcademique $annee): int
    {
        // Étudiants avec moyenne >= 10
        $etudiants = Etudiant::all();
        $count = 0;

        foreach ($etudiants as $etudiant) {
            $moyenne = $this->noteCalculService->calculerMoyenneGenerale($etudiant, $annee);
            if ($moyenne >= 10) {
                $count++;
            }
        }

        return $count;
    }

    private function getStatsMoyennes(?AnneeAcademique $annee): array
    {
        $query = Note::query();
        
        if ($annee) {
            $query->whereHas('feuilleNote', function ($q) use ($annee) {
                $q->where('annee_academique_id', $annee->id);
            });
        }

        $notes = $query->pluck('moyenne');

        return [
            'moyenne_generale' => round($notes->avg() ?? 0, 2),
            'note_max' => round($notes->max() ?? 0, 2),
            'note_min' => round($notes->min() ?? 0, 2),
            'mediane' => $this->calculerMediane($notes->toArray()),
        ];
    }

    private function getMoyennesParFiliere(?AnneeAcademique $annee, ?int $departementId = null): array
    {
        $query = Filiere::with('departement');
        
        if ($departementId) {
            $query->where('departement_id', $departementId);
        }

        $filieres = $query->get();
        $result = [];

        foreach ($filieres as $filiere) {
            $etudiants = $filiere->etudiants;
            $moyennes = [];

            foreach ($etudiants as $etudiant) {
                $moyenne = $this->noteCalculService->calculerMoyenneGenerale($etudiant, $annee);
                if ($moyenne > 0) {
                    $moyennes[] = $moyenne;
                }
            }

            if (!empty($moyennes)) {
                $nbAdmis = count(array_filter($moyennes, fn($m) => $m >= 10));
                
                $result[] = [
                    'filiere' => $filiere,
                    'nb_etudiants' => count($moyennes),
                    'moyenne' => round(array_sum($moyennes) / count($moyennes), 2),
                    'min' => round(min($moyennes), 2),
                    'max' => round(max($moyennes), 2),
                    'taux_reussite' => round(($nbAdmis / count($moyennes)) * 100, 1),
                ];
            }
        }

        // Trier par moyenne décroissante
        usort($result, fn($a, $b) => $b['moyenne'] <=> $a['moyenne']);

        return $result;
    }

    private function getMoyennesParModule(?AnneeAcademique $annee, ?int $filiereId = null): array
    {
        $query = Module::with('filiere');
        
        if ($filiereId) {
            $query->where('filiere_id', $filiereId);
        }

        $modules = $query->get();
        $result = [];

        foreach ($modules as $module) {
            $stats = $this->noteCalculService->calculerStatistiquesModule($module, $annee);
            
            if (($stats['nb_notes'] ?? 0) > 0) {
                $result[] = [
                    'module' => $module,
                    'nb_notes' => $stats['nb_notes'],
                    'moyenne' => $stats['moyenne'],
                    'ecart_type' => $stats['ecart_type'] ?? 0,
                ];
            }
        }

        // Trier par moyenne décroissante
        usort($result, fn($a, $b) => $b['moyenne'] <=> $a['moyenne']);

        return array_slice($result, 0, 20); // Top 20
    }

    private function getTauxParFiliere(?AnneeAcademique $annee): array
    {
        $filieres = Filiere::with('etudiants')->get();
        $result = [];

        foreach ($filieres as $filiere) {
            $etudiants = $filiere->etudiants;
            if ($etudiants->isEmpty()) continue;

            $moyennes = [];
            foreach ($etudiants as $etudiant) {
                $moyenne = $this->noteCalculService->calculerMoyenneGenerale($etudiant, $annee);
                if ($moyenne > 0) {
                    $moyennes[] = $moyenne;
                }
            }

            if (!empty($moyennes)) {
                $nbAdmis = count(array_filter($moyennes, fn($m) => $m >= 10));
                $taux = round(($nbAdmis / count($moyennes)) * 100, 1);

                $result[] = [
                    'filiere' => $filiere,
                    'nb_etudiants' => count($moyennes),
                    'taux' => $taux,
                    'evolution' => rand(-5, 10), // À remplacer par calcul réel
                ];
            }
        }

        // Trier par taux décroissant
        usort($result, fn($a, $b) => $b['taux'] <=> $a['taux']);

        return $result;
    }

    private function getHistoriqueTauxReussite(): array
    {
        $annees = AnneeAcademique::orderByDesc('date_debut')->take(5)->get();
        $result = [];
        $previousTaux = null;

        foreach ($annees->reverse() as $annee) {
            $totalEtudiants = Etudiant::count(); // Simplification
            $nbAdmis = $this->getNombreAdmis($annee);
            $taux = $totalEtudiants > 0 ? round(($nbAdmis / $totalEtudiants) * 100, 1) : 0;
            
            $evolution = $previousTaux !== null ? round($taux - $previousTaux, 1) : 0;
            $previousTaux = $taux;

            $result[] = [
                'annee' => $annee->libelle ?? $annee->code,
                'inscrits' => $totalEtudiants,
                'admis' => $nbAdmis,
                'ajournes' => $totalEtudiants - $nbAdmis,
                'taux' => $taux,
                'evolution' => $evolution,
            ];
        }

        return array_reverse($result);
    }

    private function getEvolutionTauxReussite(): float
    {
        $annees = AnneeAcademique::orderByDesc('date_debut')->take(2)->get();
        
        if ($annees->count() < 2) {
            return 0;
        }

        $tauxActuel = $this->getTauxReussiteGlobal($annees->first());
        $tauxPrecedent = $this->getTauxReussiteGlobal($annees->last());

        return round($tauxActuel - $tauxPrecedent, 1);
    }

    private function getNombreParMention(string $mention, ?AnneeAcademique $annee): int
    {
        $etudiants = Etudiant::all();
        $count = 0;

        foreach ($etudiants as $etudiant) {
            $moyenne = $this->noteCalculService->calculerMoyenneGenerale($etudiant, $annee);
            
            $matches = match($mention) {
                'tres_bien' => $moyenne >= 16,
                'bien' => $moyenne >= 14 && $moyenne < 16,
                'assez_bien' => $moyenne >= 12 && $moyenne < 14,
                'passable' => $moyenne >= 10 && $moyenne < 12,
                default => false,
            };

            if ($matches) {
                $count++;
            }
        }

        return $count;
    }

    private function comparerFilieres(int $filiere1Id, int $filiere2Id): array
    {
        $anneeActive = AnneeAcademique::where('actif', true)->orderByDesc('date_debut')->first();
        $result = [];

        foreach ([$filiere1Id, $filiere2Id] as $filiereId) {
            $filiere = Filiere::with('etudiants', 'modules')->find($filiereId);
            if (!$filiere) continue;

            $moyennes = [];
            foreach ($filiere->etudiants as $etudiant) {
                $moyenne = $this->noteCalculService->calculerMoyenneGenerale($etudiant, $anneeActive);
                if ($moyenne > 0) {
                    $moyennes[] = $moyenne;
                }
            }

            $nbAdmis = count(array_filter($moyennes, fn($m) => $m >= 10));

            $result[] = [
                'filiere' => $filiere,
                'moyenne' => !empty($moyennes) ? round(array_sum($moyennes) / count($moyennes), 2) : 0,
                'taux_reussite' => !empty($moyennes) ? round(($nbAdmis / count($moyennes)) * 100, 1) : 0,
                'nb_etudiants' => $filiere->etudiants->count(),
                'nb_modules' => $filiere->modules->count(),
            ];
        }

        return $result;
    }

    private function comparerAnnees(int $annee1Id, int $annee2Id): array
    {
        $result = [];

        foreach ([$annee1Id, $annee2Id] as $anneeId) {
            $annee = AnneeAcademique::find($anneeId);
            if (!$annee) continue;

            $totalEtudiants = Etudiant::count(); // Simplification
            $nbAdmis = $this->getNombreAdmis($annee);

            $result[] = [
                'annee' => $annee,
                'moyenne' => $this->getMoyenneGlobale($annee),
                'taux_reussite' => $totalEtudiants > 0 ? round(($nbAdmis / $totalEtudiants) * 100, 1) : 0,
                'nb_etudiants' => $totalEtudiants,
                'nb_admis' => $nbAdmis,
                'nb_ajournes' => $totalEtudiants - $nbAdmis,
            ];
        }

        return $result;
    }

    private function calculerMediane(array $valeurs): float
    {
        if (empty($valeurs)) {
            return 0;
        }

        sort($valeurs);
        $count = count($valeurs);
        $middle = (int) floor($count / 2);

        if ($count % 2 === 0) {
            return round(($valeurs[$middle - 1] + $valeurs[$middle]) / 2, 2);
        }

        return round($valeurs[$middle], 2);
    }
}

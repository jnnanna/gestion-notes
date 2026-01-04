<?php

namespace App\Services;

use App\Models\AnneeAcademique;
use App\Models\Etudiant;
use App\Models\FeuilleNote;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\Note;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NoteCalculService
{
    /**
     * Configuration des seuils.
     */
    protected float $seuilAdmission = 10.0;
    protected float $seuilRattrapage = 8.0;
    protected float $noteMax = 20.0;

    /**
     * Calcule la moyenne pondérée d'un étudiant pour un semestre.
     */
    public function calculerMoyenneSemestre(Etudiant $etudiant, int $semestre, ?AnneeAcademique $annee = null): ?float
    {
        $notes = Note::where('etudiant_id', $etudiant->id)
            ->whereHas('feuilleNote', function ($q) use ($annee, $semestre) {
                if ($annee) {
                    $q->where('annee_academique_id', $annee->id);
                }
                $q->whereHas('module', fn($mq) => $mq->where('semestre', $semestre));
            })
            ->with('feuilleNote.module')
            ->get();

        if ($notes->isEmpty()) {
            return null;
        }

        $sommeNotesCoef = 0;
        $sommeCoef = 0;

        foreach ($notes as $note) {
            $coef = $note->feuilleNote->module->coefficient ?? 1;
            $sommeNotesCoef += ($note->note ?? 0) * $coef;
            $sommeCoef += $coef;
        }

        return $sommeCoef > 0 ? round($sommeNotesCoef / $sommeCoef, 2) : null;
    }

    /**
     * Calcule la moyenne annuelle d'un étudiant.
     */
    public function calculerMoyenneAnnuelle(Etudiant $etudiant, ?AnneeAcademique $annee = null): ?float
    {
        $notes = Note::where('etudiant_id', $etudiant->id)
            ->when($annee, function ($q) use ($annee) {
                $q->whereHas('feuilleNote', fn($fq) => $fq->where('annee_academique_id', $annee->id));
            })
            ->with('feuilleNote.module')
            ->get();

        if ($notes->isEmpty()) {
            return null;
        }

        $sommeNotesCoef = 0;
        $sommeCoef = 0;

        foreach ($notes as $note) {
            $coef = $note->feuilleNote->module->coefficient ?? 1;
            $sommeNotesCoef += ($note->note ?? 0) * $coef;
            $sommeCoef += $coef;
        }

        return $sommeCoef > 0 ? round($sommeNotesCoef / $sommeCoef, 2) : null;
    }

    /**
     * Calcule les crédits validés par un étudiant.
     */
    public function calculerCreditsValides(Etudiant $etudiant, ?AnneeAcademique $annee = null, ?int $semestre = null): int
    {
        $query = Note::where('etudiant_id', $etudiant->id)
            ->where('note', '>=', $this->seuilAdmission)
            ->whereHas('feuilleNote', function ($q) use ($annee, $semestre) {
                if ($annee) {
                    $q->where('annee_academique_id', $annee->id);
                }
                if ($semestre) {
                    $q->whereHas('module', fn($mq) => $mq->where('semestre', $semestre));
                }
            })
            ->with('feuilleNote.module');

        return $query->get()->sum(function ($note) {
            return $note->feuilleNote->module->credits ?? 0;
        });
    }

    /**
     * Détermine la décision pour une moyenne donnée.
     */
    public function getDecision(float $moyenne): string
    {
        if ($moyenne >= $this->seuilAdmission) {
            return 'Admis';
        }

        if ($moyenne >= $this->seuilRattrapage) {
            return 'Rattrapage';
        }

        return 'Ajourné';
    }

    /**
     * Détermine la mention pour une moyenne donnée.
     */
    public function getMention(float $moyenne): string
    {
        return match (true) {
            $moyenne >= 16 => 'Très Bien',
            $moyenne >= 14 => 'Bien',
            $moyenne >= 12 => 'Assez Bien',
            $moyenne >= 10 => 'Passable',
            default => 'Insuffisant',
        };
    }

    /**
     * Calcule les statistiques d'une feuille de notes.
     */
    public function getStatistiquesFeuille(FeuilleNote $feuilleNote): array
    {
        $notes = $feuilleNote->notes()->whereNotNull('moyenne')->get();

        if ($notes->isEmpty()) {
            return $this->getStatistiquesVides();
        }

        $valeurs = $notes->pluck('moyenne');

        return [
            'nb_notes' => $notes->count(),
            'nb_absents' => $feuilleNote->notes()->where('absence', true)->count(),
            'moyenne' => round($valeurs->avg(), 2),
            'ecart_type' => round($this->ecartType($valeurs->toArray()), 2),
            'note_max' => $valeurs->max(),
            'note_min' => $valeurs->min(),
            'mediane' => $this->mediane($valeurs->toArray()),
            'taux_reussite' => round($notes->where('moyenne', '>=', $this->seuilAdmission)->count() / $notes->count() * 100, 1),
            'distribution' => $this->calculerDistribution($valeurs->toArray()),
        ];
    }

    /**
     * Calcule les statistiques d'un module.
     */
    public function getStatistiquesModule(Module $module, ?AnneeAcademique $annee = null): array
    {
        $query = Note::whereHas('feuilleNote', function ($q) use ($module, $annee) {
            $q->where('module_id', $module->id);
            if ($annee) {
                $q->where('annee_academique_id', $annee->id);
            }
        })->whereNotNull('moyenne');

        $notes = $query->pluck('moyenne');

        if ($notes->isEmpty()) {
            return $this->getStatistiquesVides();
        }

        return [
            'nb_notes' => $notes->count(),
            'moyenne' => round($notes->avg(), 2),
            'ecart_type' => round($this->ecartType($notes->toArray()), 2),
            'note_max' => $notes->max(),
            'note_min' => $notes->min(),
            'mediane' => $this->mediane($notes->toArray()),
            'taux_reussite' => round($notes->filter(fn($n) => $n >= $this->seuilAdmission)->count() / $notes->count() * 100, 1),
            'distribution' => $this->calculerDistribution($notes->toArray()),
        ];
    }

    /**
     * Calcule les statistiques globales.
     */
    public function getStatistiquesGlobales(?AnneeAcademique $annee = null, ?Filiere $filiere = null): array
    {
        $query = Note::query()
            ->whereNotNull('moyenne')
            ->when($annee, function ($q) use ($annee) {
                $q->whereHas('feuilleNote', fn($fq) => $fq->where('annee_academique_id', $annee->id));
            })
            ->when($filiere, function ($q) use ($filiere) {
                $q->whereHas('etudiant', fn($eq) => $eq->where('filiere_id', $filiere->id));
            });

        $notes = $query->pluck('moyenne');

        $nbEtudiants = Etudiant::when($filiere, fn($q) => $q->where('filiere_id', $filiere->id))->count();

        if ($notes->isEmpty()) {
            return array_merge($this->getStatistiquesVides(), ['nb_etudiants' => $nbEtudiants]);
        }

        // Statistiques par module
        $statsParModule = [];
        $modules = Module::when($filiere, fn($q) => $q->where('filiere_id', $filiere->id))->get();

        foreach ($modules as $module) {
            $statsParModule[$module->id] = [
                'nom' => $module->nom,
                'code' => $module->code,
                'stats' => $this->getStatistiquesModule($module, $annee),
            ];
        }

        return [
            'nb_etudiants' => $nbEtudiants,
            'nb_notes' => $notes->count(),
            'moyenne_generale' => round($notes->avg(), 2),
            'ecart_type' => round($this->ecartType($notes->toArray()), 2),
            'note_max' => $notes->max(),
            'note_min' => $notes->min(),
            'mediane' => $this->mediane($notes->toArray()),
            'taux_reussite' => round($notes->filter(fn($n) => $n >= $this->seuilAdmission)->count() / $notes->count() * 100, 1),
            'distribution' => $this->calculerDistribution($notes->toArray()),
            'par_module' => $statsParModule,
        ];
    }

    /**
     * Calcule le classement des étudiants d'une filière.
     */
    public function calculerClassement(Filiere $filiere, ?AnneeAcademique $annee = null, ?int $semestre = null): Collection
    {
        $etudiants = Etudiant::where('filiere_id', $filiere->id)->get();

        $classement = $etudiants->map(function ($etudiant) use ($annee, $semestre) {
            $moyenne = $semestre
                ? $this->calculerMoyenneSemestre($etudiant, $semestre, $annee)
                : $this->calculerMoyenneAnnuelle($etudiant, $annee);

            return [
                'etudiant' => $etudiant,
                'moyenne' => $moyenne ?? 0,
                'credits' => $this->calculerCreditsValides($etudiant, $annee, $semestre),
                'decision' => $moyenne ? $this->getDecision($moyenne) : 'Non noté',
                'mention' => $moyenne ? $this->getMention($moyenne) : '-',
            ];
        })
            ->sortByDesc('moyenne')
            ->values()
            ->map(function ($item, $index) {
                $item['rang'] = $index + 1;
                return $item;
            });

        return $classement;
    }

    /**
     * Calcule la distribution des notes.
     */
    protected function calculerDistribution(array $notes): array
    {
        $distribution = [
            '0-4' => 0,
            '4-8' => 0,
            '8-10' => 0,
            '10-12' => 0,
            '12-14' => 0,
            '14-16' => 0,
            '16-20' => 0,
        ];

        foreach ($notes as $note) {
            match (true) {
                $note < 4 => $distribution['0-4']++,
                $note < 8 => $distribution['4-8']++,
                $note < 10 => $distribution['8-10']++,
                $note < 12 => $distribution['10-12']++,
                $note < 14 => $distribution['12-14']++,
                $note < 16 => $distribution['14-16']++,
                default => $distribution['16-20']++,
            };
        }

        return $distribution;
    }

    /**
     * Calcule l'écart-type.
     */
    protected function ecartType(array $valeurs): float
    {
        if (count($valeurs) < 2) {
            return 0;
        }

        $moyenne = array_sum($valeurs) / count($valeurs);
        $variance = array_sum(array_map(fn($x) => pow($x - $moyenne, 2), $valeurs)) / count($valeurs);

        return sqrt($variance);
    }

    /**
     * Calcule la médiane.
     */
    protected function mediane(array $valeurs): float
    {
        if (empty($valeurs)) {
            return 0;
        }

        sort($valeurs);
        $count = count($valeurs);
        $middle = floor($count / 2);

        if ($count % 2 === 0) {
            return ($valeurs[$middle - 1] + $valeurs[$middle]) / 2;
        }

        return $valeurs[$middle];
    }

    /**
     * Retourne des statistiques vides.
     */
    protected function getStatistiquesVides(): array
    {
        return [
            'nb_notes' => 0,
            'moyenne' => 0,
            'ecart_type' => 0,
            'note_max' => 0,
            'note_min' => 0,
            'mediane' => 0,
            'taux_reussite' => 0,
            'distribution' => [
                '0-4' => 0,
                '4-8' => 0,
                '8-10' => 0,
                '10-12' => 0,
                '12-14' => 0,
                '14-16' => 0,
                '16-20' => 0,
            ],
        ];
    }

    /**
     * Vérifie les anomalies dans les notes.
     */
    public function detecterAnomalies(FeuilleNote $feuilleNote): array
    {
        $anomalies = [];
        $notes = $feuilleNote->notes()->with('etudiant')->get();
        $stats = $this->getStatistiquesFeuille($feuilleNote);

        foreach ($notes as $note) {
            // Note anormalement basse ou élevée (> 2 écarts-types)
            if ($note->note !== null && $stats['ecart_type'] > 0) {
                $zScore = abs($note->note - $stats['moyenne']) / $stats['ecart_type'];
                if ($zScore > 2) {
                    $anomalies[] = [
                        'type' => 'valeur_extreme',
                        'etudiant' => $note->etudiant->nom_complet ?? $note->etudiant->matricule,
                        'note' => $note->note,
                        'message' => "Note de {$note->note}/20 significativement différente de la moyenne ({$stats['moyenne']}/20)",
                    ];
                }
            }

            // Note supérieure au maximum
            if ($note->note !== null && $note->note > $this->noteMax) {
                $anomalies[] = [
                    'type' => 'depassement',
                    'etudiant' => $note->etudiant->nom_complet ?? $note->etudiant->matricule,
                    'note' => $note->note,
                    'message' => "Note supérieure au maximum autorisé ({$this->noteMax}/20)",
                ];
            }

            // Note négative
            if ($note->note !== null && $note->note < 0) {
                $anomalies[] = [
                    'type' => 'negative',
                    'etudiant' => $note->etudiant->nom_complet ?? $note->etudiant->matricule,
                    'note' => $note->note,
                    'message' => 'Note négative détectée',
                ];
            }
        }

        return $anomalies;
    }

    // ========================================
    // MÉTHODES ALIAS (pour compatibilité)
    // ========================================

    /**
     * Alias de calculerMoyenneAnnuelle pour compatibilité.
     */
    public function calculerMoyenneGenerale(Etudiant $etudiant, ?AnneeAcademique $annee = null): float
    {
        return $this->calculerMoyenneAnnuelle($etudiant, $annee) ?? 0.0;
    }

    /**
     * Alias de getStatistiquesModule pour compatibilité.
     */
    public function calculerStatistiquesModule(Module $module, ?AnneeAcademique $annee = null): array
    {
        return $this->getStatistiquesModule($module, $annee);
    }
}

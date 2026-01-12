<?php

namespace App\Services;

use App\Enums\TypeDocument;
use App\Models\AnneeAcademique;
use App\Models\Etudiant;
use App\Models\Export;
use App\Models\FeuilleNote;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\Note;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExportService
{
    protected NoteCalculService $noteCalculService;

    public function __construct(NoteCalculService $noteCalculService)
    {
        $this->noteCalculService = $noteCalculService;
    }

    /**
     * Génère un export selon le type demandé.
     */
    public function generer(TypeDocument $type, array $options = []): Export
    {
        return match ($type) {
            TypeDocument::RELEVE_NOTES => $this->genererReleve($options),
            TypeDocument::PV_DELIBERATION => $this->genererPV($options),
            TypeDocument::BULLETIN => $this->genererBulletin($options),
            TypeDocument::LISTE_ETUDIANTS => $this->genererListe($options),
            TypeDocument::STATISTIQUES => $this->genererStatistiques($options),
        };
    }

    /**
     * Génère un relevé de notes.
     */
    public function genererReleve(array $options): Export
    {
        $etudiant = Etudiant::with(['filiere.departement', 'notes.feuilleNote.module'])
            ->findOrFail($options['etudiant_id']);

        $annee = AnneeAcademique::find($options['annee_academique_id'])
            ?? AnneeAcademique::active();

        // Récupérer toutes les notes de l'étudiant pour cette année
        $notes = $etudiant->notes()
            ->whereHas('feuilleNote', function ($q) use ($annee) {
                $q->where('annee_academique_id', $annee?->id);
            })
            ->with(['feuilleNote.module'])
            ->get();

        // Grouper par semestre
        $notesParSemestre = $notes->groupBy(function ($note) {
            return $note->feuilleNote->module->semestre ?? 1;
        });

        // Calculer les moyennes
        $moyenneGenerale = $notes->avg('note');
        $creditsValides = $notes->where('note', '>=', 10)->sum(function ($note) {
            return $note->feuilleNote->module->credits ?? 0;
        });

        $data = [
            'etudiant' => $etudiant,
            'annee' => $annee,
            'notes_par_semestre' => $notesParSemestre,
            'moyenne_generale' => round($moyenneGenerale, 2),
            'credits_valides' => $creditsValides,
            'date_generation' => now(),
        ];

        $pdf = Pdf::loadView('exports.releve', $data);

        return $this->sauvegarderExport(
            TypeDocument::RELEVE_NOTES,
            "releve_{$etudiant->matricule}_{$annee?->annee}",
            $pdf->output(),
            $options
        );
    }

    /**
     * Génère un PV de délibération.
     */
    public function genererPV(array $options): Export
    {
        $filiere = Filiere::with('departement')
            ->findOrFail($options['filiere_id']);

        $annee = AnneeAcademique::find($options['annee_academique_id'])
            ?? AnneeAcademique::active();

        $semestre = $options['semestre'] ?? null;

        // Récupérer tous les étudiants de la filière avec leurs notes
        $etudiants = Etudiant::where('filiere_id', $filiere->id)
            ->with(['notes' => function ($q) use ($annee, $semestre) {
                $q->whereHas('feuilleNote', function ($fq) use ($annee, $semestre) {
                    $fq->where('annee_academique_id', $annee?->id);
                    if ($semestre) {
                        $fq->whereHas('module', fn($mq) => $mq->where('semestre', $semestre));
                    }
                });
            }])
            ->orderBy('nom')
            ->get();

        // Calculer la moyenne pour chaque étudiant
        $resultats = $etudiants->map(function ($etudiant) {
            $moyenne = $etudiant->notes->avg('note') ?? 0;
            $decision = $this->noteCalculService->getDecision($moyenne);

            return [
                'etudiant' => $etudiant,
                'moyenne' => round($moyenne, 2),
                'decision' => $decision,
                'rang' => null, // Calculé après le tri
            ];
        })->sortByDesc('moyenne')->values();

        // Ajouter les rangs
        $resultats = $resultats->map(function ($item, $index) {
            $item['rang'] = $index + 1;
            return $item;
        });

        // Statistiques
        $stats = [
            'total' => $resultats->count(),
            'admis' => $resultats->where('moyenne', '>=', 10)->count(),
            'ajourne' => $resultats->where('moyenne', '<', 10)->count(),
            'moyenne_promo' => round($resultats->avg('moyenne'), 2),
        ];

        $data = [
            'filiere' => $filiere,
            'annee' => $annee,
            'semestre' => $semestre,
            'resultats' => $resultats,
            'stats' => $stats,
            'date_generation' => now(),
        ];

        $pdf = Pdf::loadView('exports.pv', $data);
        $pdf->setPaper('a4', 'landscape');

        return $this->sauvegarderExport(
            TypeDocument::PV_DELIBERATION,
            "pv_{$filiere->code}_{$annee?->annee}" . ($semestre ? "_S{$semestre}" : ''),
            $pdf->output(),
            $options
        );
    }

    /**
     * Génère un bulletin.
     */
    public function genererBulletin(array $options): Export
    {
        $etudiant = Etudiant::with(['filiere.departement'])
            ->findOrFail($options['etudiant_id']);

        $annee = AnneeAcademique::find($options['annee_academique_id'])
            ?? AnneeAcademique::active();

        $semestre = $options['semestre'] ?? null;

        // Récupérer les notes
        $notes = Note::where('etudiant_id', $etudiant->id)
            ->whereHas('feuilleNote', function ($q) use ($annee, $semestre) {
                $q->where('annee_academique_id', $annee?->id);
                if ($semestre) {
                    $q->whereHas('module', fn($mq) => $mq->where('semestre', $semestre));
                }
            })
            ->with(['feuilleNote.module'])
            ->get();

        // Calculer les moyennes
        $moyenne = $notes->avg('note') ?? 0;
        $creditsValides = $notes->where('note', '>=', 10)->sum(function ($note) {
            return $note->feuilleNote->module->credits ?? 0;
        });

        // Calculer le rang dans la promotion
        $rang = $this->calculerRang($etudiant, $annee, $semestre);

        $data = [
            'etudiant' => $etudiant,
            'annee' => $annee,
            'semestre' => $semestre,
            'notes' => $notes,
            'moyenne' => round($moyenne, 2),
            'credits_valides' => $creditsValides,
            'rang' => $rang,
            'decision' => $this->noteCalculService->getDecision($moyenne),
            'date_generation' => now(),
        ];

        $pdf = Pdf::loadView('exports.bulletin', $data);

        return $this->sauvegarderExport(
            TypeDocument::BULLETIN,
            "bulletin_{$etudiant->matricule}_{$annee?->annee}" . ($semestre ? "_S{$semestre}" : ''),
            $pdf->output(),
            $options
        );
    }

    /**
     * Génère une liste d'étudiants.
     */
    public function genererListe(array $options): Export
    {
        $format = $options['format'] ?? 'pdf';

        $query = Etudiant::with(['filiere.departement']);

        if (!empty($options['filiere_id'])) {
            $query->where('filiere_id', $options['filiere_id']);
        }

        if (!empty($options['niveau'])) {
            $query->where('niveau', $options['niveau']);
        }

        $etudiants = $query->orderBy('nom')->orderBy('prenom')->get();

        $filiere = Filiere::find($options['filiere_id'] ?? null);

        if ($format === 'csv') {
            return $this->genererListeCSV($etudiants, $filiere, $options);
        }

        $data = [
            'etudiants' => $etudiants,
            'filiere' => $filiere,
            'niveau' => $options['niveau'] ?? null,
            'date_generation' => now(),
        ];

        $pdf = Pdf::loadView('exports.liste', $data);

        return $this->sauvegarderExport(
            TypeDocument::LISTE_ETUDIANTS,
            'liste_' . ($filiere?->code ?? 'tous') . '_' . date('Ymd'),
            $pdf->output(),
            $options
        );
    }

    /**
     * Génère une liste d'étudiants en CSV.
     */
    protected function genererListeCSV(Collection $etudiants, ?Filiere $filiere, array $options): Export
    {
        $contenu = chr(0xEF) . chr(0xBB) . chr(0xBF); // BOM UTF-8
        $contenu .= "Matricule;Nom;Prénom;Email;Téléphone;Filière;Niveau\n";

        foreach ($etudiants as $etudiant) {
            $contenu .= implode(';', [
                $etudiant->matricule,
                $etudiant->nom,
                $etudiant->prenom,
                $etudiant->email ?? '',
                $etudiant->telephone ?? '',
                $etudiant->filiere?->nom ?? '',
                $etudiant->niveau ?? '',
            ]) . "\n";
        }

        return $this->sauvegarderExport(
            TypeDocument::LISTE_ETUDIANTS,
            'liste_' . ($filiere?->code ?? 'tous') . '_' . date('Ymd'),
            $contenu,
            array_merge($options, ['extension' => 'csv', 'mime' => 'text/csv'])
        );
    }

    /**
     * Génère des statistiques.
     */
    public function genererStatistiques(array $options): Export
    {
        $format = $options['format'] ?? 'pdf';

        $annee = AnneeAcademique::find($options['annee_academique_id'])
            ?? AnneeAcademique::active();

        $filiere = !empty($options['filiere_id'])
            ? Filiere::with('modules')->find($options['filiere_id'])
            : null;

        // Récupérer les statistiques
        $stats = $this->noteCalculService->getStatistiquesGlobales($annee, $filiere);

        if ($format === 'csv') {
            return $this->genererStatistiquesCSV($stats, $annee, $filiere, $options);
        }

        $data = [
            'stats' => $stats,
            'annee' => $annee,
            'filiere' => $filiere,
            'date_generation' => now(),
        ];

        $pdf = Pdf::loadView('exports.statistiques', $data);

        return $this->sauvegarderExport(
            TypeDocument::STATISTIQUES,
            'stats_' . ($filiere?->code ?? 'global') . '_' . $annee?->annee,
            $pdf->output(),
            $options
        );
    }

    /**
     * Génère des statistiques en CSV.
     */
    protected function genererStatistiquesCSV(array $stats, ?AnneeAcademique $annee, ?Filiere $filiere, array $options): Export
    {
        $contenu = chr(0xEF) . chr(0xBB) . chr(0xBF);
        $contenu .= "Indicateur;Valeur\n";
        $contenu .= "Année académique;" . ($annee?->annee ?? 'Toutes') . "\n";
        $contenu .= "Filière;" . ($filiere?->nom ?? 'Toutes') . "\n";
        $contenu .= "Nombre d'étudiants;{$stats['nb_etudiants']}\n";
        $contenu .= "Nombre de notes;{$stats['nb_notes']}\n";
        $contenu .= "Moyenne générale;{$stats['moyenne_generale']}\n";
        $contenu .= "Taux de réussite;{$stats['taux_reussite']}%\n";
        $contenu .= "Note maximale;{$stats['note_max']}\n";
        $contenu .= "Note minimale;{$stats['note_min']}\n";

        return $this->sauvegarderExport(
            TypeDocument::STATISTIQUES,
            'stats_' . ($filiere?->code ?? 'global') . '_' . $annee?->annee,
            $contenu,
            array_merge($options, ['extension' => 'csv', 'mime' => 'text/csv'])
        );
    }

    /**
     * Sauvegarde un export.
     */
    protected function sauvegarderExport(TypeDocument $type, string $nom, string $contenu, array $options): Export
    {
        $extension = $options['extension'] ?? 'pdf';
        $mime = $options['mime'] ?? 'application/pdf';

        $filename = Str::slug($nom) . '_' . Str::random(6) . '.' . $extension;
        $chemin = 'exports/' . date('Y/m') . '/' . $filename;

        Storage::put($chemin, $contenu);

        return Export::create([
            'utilisateur_id' => Auth::id(),
            'annee_academique_id' => $options['annee_academique_id'] ?? AnneeAcademique::active()?->id,
            'type' => $type,
            'nom' => $nom . '.' . $extension,
            'chemin' => $chemin,
            'format' => $extension,
            'taille' => strlen($contenu),
            'metadata' => [
                'options' => $options,
                'mime' => $mime,
            ],
            'expire_at' => now()->addDays(30),
        ]);
    }

    /**
     * Télécharge un export.
     */
    public function telecharger(Export $export): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        if (!Storage::exists($export->chemin)) {
            abort(404, 'Fichier non trouvé');
        }

        // Incrémenter le compteur de téléchargements
        $export->increment('nb_telechargements');

        $mime = $export->metadata['mime'] ?? 'application/pdf';

        return response()->download(
            Storage::path($export->chemin),
            $export->nom,
            ['Content-Type' => $mime]
        );
    }

    /**
     * Calcule le rang d'un étudiant dans sa promotion.
     */
    protected function calculerRang(Etudiant $etudiant, ?AnneeAcademique $annee, ?int $semestre): array
    {
        $camarades = Etudiant::where('filiere_id', $etudiant->filiere_id)
            ->with(['notes' => function ($q) use ($annee, $semestre) {
                $q->whereHas('feuilleNote', function ($fq) use ($annee, $semestre) {
                    $fq->where('annee_academique_id', $annee?->id);
                    if ($semestre) {
                        $fq->whereHas('module', fn($mq) => $mq->where('semestre', $semestre));
                    }
                });
            }])
            ->get()
            ->map(function ($e) {
                return [
                    'id' => $e->id,
                    'moyenne' => $e->notes->avg('note') ?? 0,
                ];
            })
            ->sortByDesc('moyenne')
            ->values();

        $rang = $camarades->search(fn($item) => $item['id'] === $etudiant->id);

        return [
            'position' => $rang !== false ? $rang + 1 : null,
            'total' => $camarades->count(),
        ];
    }

    /**
     * Nettoie les exports expirés.
     */
    public function nettoyerExpires(): int
    {
        $exports = Export::where('expire_at', '<', now())->get();
        $count = 0;

        foreach ($exports as $export) {
            if (Storage::exists($export->chemin)) {
                Storage::delete($export->chemin);
            }
            $export->delete();
            $count++;
        }

        return $count;
    }
}

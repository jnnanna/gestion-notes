<?php

namespace App\Services;

use App\Enums\StatutFeuilleNote;
use App\Enums\StatutImportation;
use App\Enums\TypeSession;
use App\Models\AnneeAcademique;
use App\Models\Etudiant;
use App\Models\FeuilleNote;
use App\Models\Importation;
use App\Models\Module;
use App\Models\Note;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportService
{
    protected OCRService $ocrService;

    public function __construct(OCRService $ocrService)
    {
        $this->ocrService = $ocrService;
    }

    /**
     * Importe un fichier (scan ou données).
     */
    public function importer(UploadedFile $fichier, array $options = []): Importation
    {
        DB::beginTransaction();

        try {
            // Stocker le fichier
            $chemin = $fichier->store('importations/' . date('Y/m'), 'local');

            // Créer l'enregistrement d'importation
            $importation = Importation::create([
                'utilisateur_id' => Auth::id(),
                'annee_academique_id' => $options['annee_academique_id'] ?? AnneeAcademique::active()?->id,
                'nom_fichier' => $fichier->getClientOriginalName(),
                'chemin_fichier' => $chemin,
                'type_fichier' => $fichier->getMimeType(),
                'taille_fichier' => $fichier->getSize(),
                'statut' => StatutImportation::EN_ATTENTE,
                'metadata' => [
                    'options' => $options,
                    'extension' => $fichier->getClientOriginalExtension(),
                ],
            ]);

            DB::commit();

            return $importation;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur importation fichier', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Traite une importation (OCR ou parsing direct).
     */
    public function traiter(Importation $importation): array
    {
        $extension = strtolower(pathinfo($importation->chemin_fichier, PATHINFO_EXTENSION));

        return match ($extension) {
            'pdf', 'jpg', 'jpeg', 'png', 'tiff', 'tif' => $this->traiterAvecOCR($importation),
            'csv' => $this->traiterCSV($importation),
            'xlsx', 'xls' => $this->traiterExcel($importation),
            default => throw new \Exception('Format de fichier non supporté: ' . $extension),
        };
    }

    /**
     * Traite avec OCR (images/PDF scannés).
     */
    protected function traiterAvecOCR(Importation $importation): array
    {
        return $this->ocrService->traiterImportation($importation);
    }

    /**
     * Traite un fichier CSV.
     */
    protected function traiterCSV(Importation $importation): array
    {
        $chemin = Storage::path($importation->chemin_fichier);
        $handle = fopen($chemin, 'r');

        if (!$handle) {
            throw new \Exception('Impossible d\'ouvrir le fichier CSV');
        }

        // Lire l'en-tête
        $header = fgetcsv($handle, 0, ';');
        $header = array_map('strtolower', array_map('trim', $header));

        $notes = [];
        $ligne = 1;

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            $ligne++;

            if (count($row) < count($header)) {
                continue;
            }

            $data = array_combine($header, $row);

            $notes[] = [
                'ligne' => $ligne,
                'matricule' => $data['matricule'] ?? $data['code'] ?? null,
                'nom' => $data['nom'] ?? null,
                'prenom' => $data['prenom'] ?? $data['prénom'] ?? null,
                'note' => $this->parseNote($data['note'] ?? $data['valeur'] ?? null),
            ];
        }

        fclose($handle);

        $donnees = [
            'notes' => $notes,
            'source' => 'csv',
        ];

        $importation->update([
            'statut' => StatutImportation::VERIFICATION,
            'donnees_extraites' => $donnees,
            'confiance_ocr' => 100, // CSV = données exactes
        ]);

        return [
            'success' => true,
            'data' => $donnees,
            'confidence' => 100,
        ];
    }

    /**
     * Traite un fichier Excel.
     */
    protected function traiterExcel(Importation $importation): array
    {
        // Utiliser Maatwebsite/Excel si disponible
        if (!class_exists('\Maatwebsite\Excel\Facades\Excel')) {
            throw new \Exception('La librairie Excel n\'est pas installée');
        }

        $chemin = Storage::path($importation->chemin_fichier);

        $data = \Maatwebsite\Excel\Facades\Excel::toArray(null, $chemin);

        if (empty($data) || empty($data[0])) {
            throw new \Exception('Fichier Excel vide');
        }

        $sheet = $data[0];
        $header = array_map('strtolower', array_map('trim', $sheet[0]));

        $notes = [];

        for ($i = 1; $i < count($sheet); $i++) {
            $row = $sheet[$i];

            if (count($row) < count($header)) {
                continue;
            }

            $rowData = array_combine($header, $row);

            $notes[] = [
                'ligne' => $i + 1,
                'matricule' => $rowData['matricule'] ?? $rowData['code'] ?? null,
                'nom' => $rowData['nom'] ?? null,
                'prenom' => $rowData['prenom'] ?? $rowData['prénom'] ?? null,
                'note' => $this->parseNote($rowData['note'] ?? $rowData['valeur'] ?? null),
            ];
        }

        $donnees = [
            'notes' => $notes,
            'source' => 'excel',
        ];

        $importation->update([
            'statut' => StatutImportation::VERIFICATION,
            'donnees_extraites' => $donnees,
            'confiance_ocr' => 100,
        ]);

        return [
            'success' => true,
            'data' => $donnees,
            'confidence' => 100,
        ];
    }

    /**
     * Valide et enregistre les données extraites.
     */
    public function validerEtEnregistrer(Importation $importation, array $donneesValidees): FeuilleNote
    {
        DB::beginTransaction();

        try {
            // Créer ou récupérer le module
            $module = null;
            if (!empty($donneesValidees['module_id'])) {
                $module = Module::find($donneesValidees['module_id']);
            }

            // Créer la feuille de notes
            $feuilleNote = FeuilleNote::create([
                'code' => 'FN-' . strtoupper(Str::random(8)),
                'module_id' => $module?->id,
                'annee_academique_id' => $importation->annee_academique_id,
                'session' => TypeSession::tryFrom($donneesValidees['session'] ?? 'normale') ?? TypeSession::NORMALE,
                'date_examen' => $donneesValidees['date_examen'] ?? now(),
                'statut' => StatutFeuilleNote::BROUILLON,
                'cree_par' => Auth::id(),
                'importation_id' => $importation->id,
            ]);

            // Enregistrer les notes
            foreach ($donneesValidees['notes'] as $noteData) {
                // Trouver ou créer l'étudiant
                $etudiant = Etudiant::where('matricule', $noteData['matricule'])->first();

                if (!$etudiant && !empty($noteData['matricule'])) {
                    $etudiant = Etudiant::create([
                        'matricule' => $noteData['matricule'],
                        'nom' => $noteData['nom'] ?? 'Inconnu',
                        'prenom' => $noteData['prenom'] ?? '',
                        'filiere_id' => $module?->filiere_id,
                    ]);
                }

                if ($etudiant) {
                    Note::create([
                        'feuille_note_id' => $feuilleNote->id,
                        'etudiant_id' => $etudiant->id,
                        'note' => $noteData['note'],
                        'absence' => $noteData['absence'] ?? false,
                        'rattrapage' => $noteData['rattrapage'] ?? false,
                    ]);
                }
            }

            // Mettre à jour l'importation
            $importation->update([
                'statut' => StatutImportation::TERMINE,
                'feuille_note_id' => $feuilleNote->id,
            ]);

            DB::commit();

            return $feuilleNote;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur validation importation', [
                'importation_id' => $importation->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Parse une valeur de note.
     */
    protected function parseNote($valeur): ?float
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        if (is_numeric($valeur)) {
            return floatval($valeur);
        }

        // Gérer les formats avec virgule
        $valeur = str_replace(',', '.', $valeur);

        // Supprimer les caractères non numériques sauf le point
        $valeur = preg_replace('/[^0-9.]/', '', $valeur);

        return is_numeric($valeur) ? floatval($valeur) : null;
    }

    /**
     * Annule une importation.
     */
    public function annuler(Importation $importation): bool
    {
        DB::beginTransaction();

        try {
            // Supprimer le fichier
            if ($importation->chemin_fichier && Storage::exists($importation->chemin_fichier)) {
                Storage::delete($importation->chemin_fichier);
            }

            // Mettre à jour le statut
            $importation->update([
                'statut' => StatutImportation::ANNULEE,
            ]);

            DB::commit();

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Retourne les formats supportés.
     */
    public function getFormatsSupports(): array
    {
        return [
            'images' => ['jpg', 'jpeg', 'png', 'tiff', 'tif', 'bmp'],
            'documents' => ['pdf'],
            'donnees' => ['csv', 'xlsx', 'xls'],
        ];
    }

    /**
     * Valide le format d'un fichier.
     */
    public function validerFormat(UploadedFile $fichier): bool
    {
        $extension = strtolower($fichier->getClientOriginalExtension());
        $formats = $this->getFormatsSupports();

        $tousFormats = array_merge(
            $formats['images'],
            $formats['documents'],
            $formats['donnees']
        );

        return in_array($extension, $tousFormats);
    }
}

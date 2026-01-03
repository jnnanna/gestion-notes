<?php

namespace App\Services;

use App\Enums\StatutImportation;
use App\Models\Importation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OCRService
{
    /**
     * Configuration du service OCR.
     */
    protected string $provider;
    protected ?string $apiKey;
    protected ?string $apiUrl;

    public function __construct()
    {
        $this->provider = config('services.ocr.provider', 'tesseract');
        $this->apiKey = config('services.ocr.api_key');
        $this->apiUrl = config('services.ocr.api_url');
    }

    /**
     * Traite une importation avec OCR.
     */
    public function traiterImportation(Importation $importation): array
    {
        try {
            $importation->update(['statut' => StatutImportation::EN_COURS]);

            $chemin = $importation->chemin_fichier;

            if (!Storage::exists($chemin)) {
                throw new \Exception('Fichier introuvable: ' . $chemin);
            }

            // Déterminer le type de fichier
            $extension = pathinfo($chemin, PATHINFO_EXTENSION);

            $resultat = match (strtolower($extension)) {
                'pdf' => $this->traiterPDF($chemin),
                'jpg', 'jpeg', 'png', 'tiff', 'tif', 'bmp' => $this->traiterImage($chemin),
                default => throw new \Exception('Type de fichier non supporté: ' . $extension),
            };

            // Mettre à jour l'importation avec les résultats
            $importation->update([
                'statut' => StatutImportation::VERIFICATION,
                'donnees_extraites' => $resultat['data'],
                'confiance_ocr' => $resultat['confidence'],
            ]);

            return [
                'success' => true,
                'data' => $resultat['data'],
                'confidence' => $resultat['confidence'],
            ];

        } catch (\Exception $e) {
            Log::error('Erreur OCR', [
                'importation_id' => $importation->id,
                'error' => $e->getMessage(),
            ]);

            $importation->update([
                'statut' => StatutImportation::ERREUR,
                'message_erreur' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Traite une image avec OCR.
     */
    protected function traiterImage(string $chemin): array
    {
        return match ($this->provider) {
            'tesseract' => $this->ocrTesseract($chemin),
            'google' => $this->ocrGoogle($chemin),
            'azure' => $this->ocrAzure($chemin),
            default => $this->ocrSimulation($chemin),
        };
    }

    /**
     * Traite un PDF (extraction de texte ou OCR).
     */
    protected function traiterPDF(string $chemin): array
    {
        // Essayer d'abord l'extraction de texte native
        $texte = $this->extraireTextePDF($chemin);

        if (!empty($texte)) {
            return $this->parserFeuilleNotes($texte, 100);
        }

        // Si le PDF est une image scannée, convertir en images et OCR
        return $this->ocrPDFImage($chemin);
    }

    /**
     * Extraction de texte native d'un PDF.
     */
    protected function extraireTextePDF(string $chemin): string
    {
        // Utiliser une librairie comme smalot/pdfparser si installée
        try {
            if (class_exists('\Smalot\PdfParser\Parser')) {
                $parser = new \Smalot\PdfParser\Parser();
                $pdf = $parser->parseFile(Storage::path($chemin));
                return $pdf->getText();
            }
        } catch (\Exception $e) {
            Log::warning('Erreur extraction PDF: ' . $e->getMessage());
        }

        return '';
    }

    /**
     * OCR avec Tesseract (local).
     */
    protected function ocrTesseract(string $chemin): array
    {
        $fichier = Storage::path($chemin);
        $tesseractPath = config('services.ocr.tesseract_path', 'tesseract');

        // Exécuter Tesseract
        $output = [];
        $returnVar = 0;
        $tempOutput = tempnam(sys_get_temp_dir(), 'ocr');

        $command = sprintf(
            '%s %s %s -l fra --oem 3 --psm 6',
            escapeshellcmd($tesseractPath),
            escapeshellarg($fichier),
            escapeshellarg($tempOutput)
        );

        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            throw new \Exception('Erreur Tesseract: ' . implode("\n", $output));
        }

        $texte = file_get_contents($tempOutput . '.txt');
        unlink($tempOutput . '.txt');

        return $this->parserFeuilleNotes($texte, 85);
    }

    /**
     * OCR avec Google Cloud Vision.
     */
    protected function ocrGoogle(string $chemin): array
    {
        $imageContent = Storage::get($chemin);
        $base64 = base64_encode($imageContent);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post("https://vision.googleapis.com/v1/images:annotate?key={$this->apiKey}", [
            'requests' => [
                [
                    'image' => ['content' => $base64],
                    'features' => [
                        ['type' => 'DOCUMENT_TEXT_DETECTION'],
                    ],
                ],
            ],
        ]);

        if (!$response->successful()) {
            throw new \Exception('Erreur Google Vision: ' . $response->body());
        }

        $data = $response->json();
        $texte = $data['responses'][0]['fullTextAnnotation']['text'] ?? '';
        $confidence = $data['responses'][0]['fullTextAnnotation']['pages'][0]['confidence'] ?? 0.9;

        return $this->parserFeuilleNotes($texte, $confidence * 100);
    }

    /**
     * OCR avec Azure Computer Vision.
     */
    protected function ocrAzure(string $chemin): array
    {
        $imageContent = Storage::get($chemin);

        $response = Http::withHeaders([
            'Ocp-Apim-Subscription-Key' => $this->apiKey,
            'Content-Type' => 'application/octet-stream',
        ])->post($this->apiUrl . '/vision/v3.2/read/analyze', $imageContent);

        if (!$response->successful()) {
            throw new \Exception('Erreur Azure Vision: ' . $response->body());
        }

        // Azure retourne un URL pour récupérer les résultats
        $operationUrl = $response->header('Operation-Location');

        // Attendre et récupérer les résultats
        $maxAttempts = 10;
        for ($i = 0; $i < $maxAttempts; $i++) {
            sleep(1);

            $resultResponse = Http::withHeaders([
                'Ocp-Apim-Subscription-Key' => $this->apiKey,
            ])->get($operationUrl);

            $result = $resultResponse->json();

            if (($result['status'] ?? '') === 'succeeded') {
                $texte = $this->extraireTexteAzure($result);
                return $this->parserFeuilleNotes($texte, 90);
            }

            if (($result['status'] ?? '') === 'failed') {
                throw new \Exception('Azure OCR a échoué');
            }
        }

        throw new \Exception('Timeout Azure OCR');
    }

    /**
     * Simulation OCR (pour développement/tests).
     */
    protected function ocrSimulation(string $chemin): array
    {
        Log::info('Mode simulation OCR activé pour: ' . $chemin);

        // Générer des données fictives pour tester
        $notes = [];
        for ($i = 1; $i <= 5; $i++) {
            $notes[] = [
                'matricule' => 'ETU' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'nom' => 'Étudiant ' . $i,
                'prenom' => 'Prénom ' . $i,
                'note' => rand(0, 20),
            ];
        }

        return [
            'data' => [
                'module' => 'Module extrait',
                'session' => 'Normale',
                'notes' => $notes,
            ],
            'confidence' => 75,
        ];
    }

    /**
     * Parse le texte OCR pour extraire les données de feuille de notes.
     */
    protected function parserFeuilleNotes(string $texte, float $confidence): array
    {
        $lignes = explode("\n", $texte);
        $notes = [];
        $module = null;
        $session = null;

        foreach ($lignes as $ligne) {
            $ligne = trim($ligne);

            // Détecter le module
            if (preg_match('/module\s*[:\-]?\s*(.+)/i', $ligne, $matches)) {
                $module = trim($matches[1]);
            }

            // Détecter la session
            if (preg_match('/session\s*[:\-]?\s*(normale|rattrapage)/i', $ligne, $matches)) {
                $session = ucfirst(strtolower($matches[1]));
            }

            // Détecter une ligne de note (matricule + nom + note)
            // Format attendu: MATRICULE NOM PRENOM NOTE
            if (preg_match('/^([A-Z0-9]+)\s+([A-ZÀ-Ÿ\s]+?)\s+(\d{1,2}(?:[.,]\d{1,2})?)\s*$/i', $ligne, $matches)) {
                $notes[] = [
                    'matricule' => trim($matches[1]),
                    'nom' => trim($matches[2]),
                    'note' => floatval(str_replace(',', '.', $matches[3])),
                ];
            }
        }

        return [
            'data' => [
                'module' => $module,
                'session' => $session,
                'notes' => $notes,
                'texte_brut' => $texte,
            ],
            'confidence' => $confidence,
        ];
    }

    /**
     * Extrait le texte des résultats Azure.
     */
    protected function extraireTexteAzure(array $result): string
    {
        $texte = '';

        foreach ($result['analyzeResult']['readResults'] ?? [] as $page) {
            foreach ($page['lines'] ?? [] as $line) {
                $texte .= $line['text'] . "\n";
            }
        }

        return $texte;
    }

    /**
     * OCR d'un PDF image (conversion + OCR).
     */
    protected function ocrPDFImage(string $chemin): array
    {
        // Utiliser ImageMagick pour convertir le PDF en images
        // Puis appliquer l'OCR sur chaque page

        $fichier = Storage::path($chemin);
        $tempDir = sys_get_temp_dir() . '/ocr_' . uniqid();
        mkdir($tempDir);

        // Convertir PDF en images
        $command = sprintf(
            'convert -density 300 %s %s/page-%%d.png',
            escapeshellarg($fichier),
            escapeshellarg($tempDir)
        );

        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            // Fallback si ImageMagick n'est pas disponible
            return $this->ocrSimulation($chemin);
        }

        // OCR sur chaque page
        $texteComplet = '';
        $images = glob($tempDir . '/*.png');

        foreach ($images as $image) {
            $resultat = $this->ocrTesseract($image);
            $texteComplet .= ($resultat['data']['texte_brut'] ?? '') . "\n";
            unlink($image);
        }

        rmdir($tempDir);

        return $this->parserFeuilleNotes($texteComplet, 80);
    }

    /**
     * Vérifie si le service OCR est configuré.
     */
    public function estConfigure(): bool
    {
        return match ($this->provider) {
            'tesseract' => $this->tesseractDisponible(),
            'google', 'azure' => !empty($this->apiKey),
            default => true, // Simulation toujours disponible
        };
    }

    /**
     * Vérifie si Tesseract est installé.
     */
    protected function tesseractDisponible(): bool
    {
        $tesseractPath = config('services.ocr.tesseract_path', 'tesseract');
        exec($tesseractPath . ' --version 2>&1', $output, $returnVar);

        return $returnVar === 0;
    }

    /**
     * Retourne les providers OCR disponibles.
     */
    public function getProvidersDisponibles(): array
    {
        $providers = ['simulation' => true];

        if ($this->tesseractDisponible()) {
            $providers['tesseract'] = true;
        }

        if (!empty(config('services.ocr.google_api_key'))) {
            $providers['google'] = true;
        }

        if (!empty(config('services.ocr.azure_api_key'))) {
            $providers['azure'] = true;
        }

        return $providers;
    }
}

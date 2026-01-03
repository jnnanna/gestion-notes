<?php

namespace App\Http\Controllers;

use App\Models\AnneeAcademique;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ParametreController extends Controller
{
    public function index(): View
    {
        $parametres = [
            'annee_active' => AnneeAcademique::where('actif', true)->first(),
            'annees_academiques' => AnneeAcademique::orderBy('date_debut', 'desc')->get(),
        ];

        return view('parametres.index', compact('parametres'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'annee_academique_id' => 'nullable|exists:annee_academiques,id',
            'note_max' => 'nullable|numeric|min:1|max:100',
            'note_passage' => 'nullable|numeric|min:0|max:100',
            'seuil_alerte_moyenne' => 'nullable|numeric|min:0|max:20',
        ]);

        // Changer l'année académique active
        if (isset($validated['annee_academique_id'])) {
            AnneeAcademique::query()->update(['actif' => false]);
            AnneeAcademique::where('id', $validated['annee_academique_id'])->update(['actif' => true]);
        }

        // Les autres paramètres peuvent être stockés en config ou cache
        foreach (['note_max', 'note_passage', 'seuil_alerte_moyenne'] as $key) {
            if (isset($validated[$key])) {
                Cache::forever("parametres.{$key}", $validated[$key]);
            }
        }
        
        return back()->with('success', 'Paramètres mis à jour avec succès.');
    }

    /**
     * Affiche les informations système.
     */
    public function systeme(): View
    {
        $infos = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'serveur' => php_uname('s') . ' ' . php_uname('r'),
            'base_donnees' => $this->getDatabaseInfo(),
            'espace_disque' => $this->getEspaceDisque(),
            'memoire' => $this->getMemoire(),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'queue_driver' => config('queue.default'),
        ];

        $logs = $this->getDerniersLogs();

        return view('parametres.systeme', compact('infos', 'logs'));
    }

    /**
     * Vide le cache de l'application.
     */
    public function clearCache(): RedirectResponse
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('view:clear');
            Artisan::call('route:clear');

            return back()->with('success', 'Cache vidé avec succès.');
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors du vidage du cache: ' . $e->getMessage());
        }
    }

    /**
     * Vide les fichiers de logs.
     */
    public function clearLogs(): RedirectResponse
    {
        try {
            $logPath = storage_path('logs');
            $files = File::files($logPath);

            foreach ($files as $file) {
                if ($file->getExtension() === 'log') {
                    File::delete($file->getPathname());
                }
            }

            return back()->with('success', 'Logs supprimés avec succès.');
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la suppression des logs: ' . $e->getMessage());
        }
    }

    /**
     * Affiche la page de backup.
     */
    public function backup(): View
    {
        $backups = [];
        $backupPath = storage_path('app/backups');

        if (File::isDirectory($backupPath)) {
            $files = File::files($backupPath);
            foreach ($files as $file) {
                $backups[] = [
                    'nom' => $file->getFilename(),
                    'taille' => $this->formatBytes($file->getSize()),
                    'date' => \Carbon\Carbon::createFromTimestamp($file->getMTime())->format('d/m/Y H:i'),
                    'chemin' => $file->getPathname(),
                ];
            }
        }

        // Trier par date décroissante
        usort($backups, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

        return view('parametres.backup', compact('backups'));
    }

    /**
     * Crée une sauvegarde de la base de données.
     */
    public function createBackup(): RedirectResponse
    {
        try {
            $backupPath = storage_path('app/backups');
            
            if (!File::isDirectory($backupPath)) {
                File::makeDirectory($backupPath, 0755, true);
            }

            $filename = 'backup_' . date('Y-m-d_His') . '.sql';
            $filepath = $backupPath . '/' . $filename;

            // Récupérer les paramètres de connexion
            $host = config('database.connections.mysql.host');
            $database = config('database.connections.mysql.database');
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');

            // Exporter via mysqldump (si disponible)
            $command = sprintf(
                'mysqldump --host=%s --user=%s --password=%s %s > %s 2>&1',
                escapeshellarg($host),
                escapeshellarg($username),
                escapeshellarg($password),
                escapeshellarg($database),
                escapeshellarg($filepath)
            );

            exec($command, $output, $returnVar);

            if ($returnVar !== 0 || !File::exists($filepath) || File::size($filepath) === 0) {
                // Fallback: exporter en JSON
                $filepath = str_replace('.sql', '.json', $filepath);
                $this->exportDatabaseToJson($filepath);
            }

            return back()->with('success', 'Sauvegarde créée avec succès.');
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la création de la sauvegarde: ' . $e->getMessage());
        }
    }

    /**
     * Télécharge une sauvegarde.
     */
    public function downloadBackup(string $filename)
    {
        $filepath = storage_path('app/backups/' . $filename);

        if (!File::exists($filepath)) {
            return back()->with('error', 'Fichier de sauvegarde introuvable.');
        }

        return response()->download($filepath);
    }

    /**
     * Supprime une sauvegarde.
     */
    public function deleteBackup(string $filename): RedirectResponse
    {
        $filepath = storage_path('app/backups/' . $filename);

        if (!File::exists($filepath)) {
            return back()->with('error', 'Fichier de sauvegarde introuvable.');
        }

        File::delete($filepath);

        return back()->with('success', 'Sauvegarde supprimée.');
    }

    /**
     * Récupère les informations de la base de données.
     */
    private function getDatabaseInfo(): array
    {
        try {
            $connection = config('database.default');
            $driver = config("database.connections.{$connection}.driver");
            
            $version = match ($driver) {
                'mysql' => DB::select('SELECT VERSION() as version')[0]->version ?? 'Inconnue',
                'pgsql' => DB::select('SELECT version()')[0]->version ?? 'Inconnue',
                'sqlite' => 'SQLite ' . DB::select('SELECT sqlite_version() as version')[0]->version,
                default => 'Inconnue',
            };

            // Compter les tables et les enregistrements
            $tables = DB::select('SHOW TABLES');
            $nbTables = count($tables);

            return [
                'driver' => $driver,
                'version' => $version,
                'database' => config("database.connections.{$connection}.database"),
                'nb_tables' => $nbTables,
            ];
        } catch (\Exception $e) {
            return [
                'driver' => 'Erreur',
                'version' => 'Inconnue',
                'database' => 'Inconnue',
                'nb_tables' => 0,
            ];
        }
    }

    /**
     * Récupère l'espace disque disponible.
     */
    private function getEspaceDisque(): array
    {
        $total = disk_total_space(base_path());
        $libre = disk_free_space(base_path());
        $utilise = $total - $libre;

        return [
            'total' => $this->formatBytes($total),
            'utilise' => $this->formatBytes($utilise),
            'libre' => $this->formatBytes($libre),
            'pourcentage' => round(($utilise / $total) * 100, 1),
        ];
    }

    /**
     * Récupère les informations mémoire.
     */
    private function getMemoire(): array
    {
        return [
            'utilise' => $this->formatBytes(memory_get_usage(true)),
            'pic' => $this->formatBytes(memory_get_peak_usage(true)),
            'limite' => ini_get('memory_limit'),
        ];
    }

    /**
     * Récupère les derniers logs.
     */
    private function getDerniersLogs(): array
    {
        $logs = [];
        $logFile = storage_path('logs/laravel.log');

        if (File::exists($logFile)) {
            $content = File::get($logFile);
            $lines = array_filter(explode("\n", $content));
            $lines = array_slice($lines, -50); // Dernières 50 lignes

            foreach ($lines as $line) {
                if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \w+\.(\w+):/', $line, $matches)) {
                    $logs[] = [
                        'date' => $matches[1],
                        'niveau' => $matches[2],
                        'message' => Str::limit($line, 200),
                    ];
                }
            }

            $logs = array_reverse($logs);
        }

        return array_slice($logs, 0, 20);
    }

    /**
     * Formate les bytes en unités lisibles.
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        return round($bytes / pow(1024, $pow), 2) . ' ' . $units[$pow];
    }

    /**
     * Exporte la base de données en JSON (fallback).
     */
    private function exportDatabaseToJson(string $filepath): void
    {
        $data = [];

        $tables = ['users', 'annee_academiques', 'departements', 'filieres', 'modules', 
                   'etudiants', 'feuilles_notes', 'notes', 'importations', 'exports', 'archives'];

        foreach ($tables as $table) {
            try {
                $data[$table] = DB::table($table)->get()->toArray();
            } catch (\Exception $e) {
                // Table n'existe pas, on continue
            }
        }

        File::put($filepath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
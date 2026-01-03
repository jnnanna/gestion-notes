<?php

namespace App\Services;

use App\Models\FeuilleNote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Notifie les utilisateurs concernés lors de la création d'une feuille.
     */
    public function notifierCreationFeuille(FeuilleNote $feuille): void
    {
        try {
            // Notifier les gestionnaires et chefs de département
            $destinataires = User::role(['gestionnaire', 'chef-departement'])
                ->where('actif', true)
                ->get();

            $this->notificationGenerique($destinataires, 'Nouvelle feuille de notes', 
                "La feuille {$feuille->code} a été créée.");
        } catch (\Exception $e) {
            Log::warning('Erreur notification création feuille: ' . $e->getMessage());
        }
    }

    /**
     * Notifie les validateurs lors de la soumission d'une feuille.
     */
    public function notifierSoumissionFeuille(FeuilleNote $feuille): void
    {
        try {
            // Notifier les utilisateurs qui peuvent valider
            $destinataires = User::role(['gestionnaire', 'chef-departement', 'chef-filiere'])
                ->where('actif', true)
                ->get();

            $this->notificationGenerique($destinataires, 'Feuille soumise pour validation', 
                "La feuille {$feuille->code} a été soumise pour validation.");
        } catch (\Exception $e) {
            Log::warning('Erreur notification soumission feuille: ' . $e->getMessage());
        }
    }

    /**
     * Notifie le créateur lors de la validation d'une feuille.
     */
    public function notifierValidationFeuille(FeuilleNote $feuille, User $validateur): void
    {
        try {
            $createur = $feuille->creePar;

            if (!$createur) {
                return;
            }

            $this->notificationGenerique(collect([$createur]), 'Feuille de notes validée', 
                "Votre feuille {$feuille->code} a été validée par {$validateur->name}.");
        } catch (\Exception $e) {
            Log::warning('Erreur notification validation feuille: ' . $e->getMessage());
        }
    }

    /**
     * Notifie le créateur lors du rejet d'une feuille.
     */
    public function notifierRejetFeuille(FeuilleNote $feuille, User $validateur, string $motif): void
    {
        try {
            $createur = $feuille->creePar;

            if (!$createur) {
                return;
            }

            $this->notificationGenerique(collect([$createur]), 'Feuille de notes rejetée', 
                "Votre feuille {$feuille->code} a été rejetée. Motif: {$motif}");
        } catch (\Exception $e) {
            Log::warning('Erreur notification rejet feuille: ' . $e->getMessage());
        }
    }

    /**
     * Notifie l'utilisateur lorsqu'une importation est terminée.
     */
    public function notifierImportationTerminee($importation): void
    {
        try {
            $utilisateur = $importation->utilisateur;

            if (!$utilisateur) {
                return;
            }

            $statut = $importation->statut->label();
            $this->notificationGenerique(collect([$utilisateur]), 'Importation terminée', 
                "Votre importation #{$importation->id} est terminée. Statut: {$statut}");
        } catch (\Exception $e) {
            Log::warning('Erreur notification importation: ' . $e->getMessage());
        }
    }

    /**
     * Envoie une alerte système aux administrateurs.
     */
    public function alerterSysteme(string $titre, string $message, string $niveau = 'warning'): void
    {
        try {
            $admins = User::role(['super-admin', 'gestionnaire'])
                ->where('actif', true)
                ->get();

            $this->notificationGenerique($admins, "[{$niveau}] {$titre}", $message);
        } catch (\Exception $e) {
            Log::warning('Erreur alerte système: ' . $e->getMessage());
        }
    }

    /**
     * Envoie une notification générique via la base de données.
     */
    protected function notificationGenerique($destinataires, string $titre, string $message): void
    {
        foreach ($destinataires as $user) {
            $user->notifications()->create([
                'id' => Str::uuid(),
                'type' => 'App\\Notifications\\GeneralNotification',
                'data' => [
                    'titre' => $titre,
                    'message' => $message,
                    'date' => now()->toIso8601String(),
                ],
            ]);
        }
    }

    /**
     * Envoie une notification par email.
     */
    public function envoyerEmail(User $destinataire, string $sujet, string $contenu): bool
    {
        try {
            Mail::raw($contenu, function ($message) use ($destinataire, $sujet) {
                $message->to($destinataire->email)
                    ->subject($sujet);
            });

            return true;
        } catch (\Exception $e) {
            Log::error('Erreur envoi email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère les notifications non lues d'un utilisateur.
     */
    public function getNonLues(User $user, int $limit = 10): array
    {
        return $user->unreadNotifications()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => class_basename($notification->type),
                    'titre' => $notification->data['titre'] ?? 'Notification',
                    'message' => $notification->data['message'] ?? '',
                    'date' => $notification->created_at->diffForHumans(),
                    'url' => $notification->data['url'] ?? null,
                ];
            })
            ->toArray();
    }

    /**
     * Marque toutes les notifications comme lues.
     */
    public function marquerToutesLues(User $user): int
    {
        $count = $user->unreadNotifications()->count();
        $user->unreadNotifications->markAsRead();

        return $count;
    }

    /**
     * Supprime les anciennes notifications.
     */
    public function nettoyerAnciennes(int $joursRetention = 30): int
    {
        $date = now()->subDays($joursRetention);

        return DB::table('notifications')
            ->where('created_at', '<', $date)
            ->whereNotNull('read_at')
            ->delete();
    }

    /**
     * Envoie une notification à un groupe d'utilisateurs.
     */
    public function notifierGroupe(array $roleNames, string $titre, string $message, ?string $url = null): int
    {
        $users = User::role($roleNames)
            ->where('actif', true)
            ->get();

        $count = 0;

        foreach ($users as $user) {
            $user->notifications()->create([
                'id' => Str::uuid(),
                'type' => 'App\\Notifications\\GroupNotification',
                'data' => [
                    'titre' => $titre,
                    'message' => $message,
                    'url' => $url,
                    'date' => now()->toIso8601String(),
                ],
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Vérifie si un utilisateur a des notifications non lues.
     */
    public function aDesNonLues(User $user): bool
    {
        return $user->unreadNotifications()->exists();
    }

    /**
     * Compte les notifications non lues d'un utilisateur.
     */
    public function compterNonLues(User $user): int
    {
        return $user->unreadNotifications()->count();
    }
}

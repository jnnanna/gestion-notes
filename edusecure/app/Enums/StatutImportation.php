<?php

namespace App\Enums;

enum StatutImportation: string
{
    case EN_ATTENTE = 'en_attente';
    case EN_COURS = 'en_cours';
    case VERIFICATION = 'verification';
    case COMPLETE = 'complete';
    case TERMINE = 'termine';
    case ERREUR = 'erreur';
    case ECHOUE = 'echoue';
    case ANNULEE = 'annulee';

    public function label(): string
    {
        return match($this) {
            self::EN_ATTENTE => 'En attente',
            self::EN_COURS => 'En cours',
            self::VERIFICATION => 'En vérification',
            self::COMPLETE => 'Complété',
            self::TERMINE => 'Terminé',
            self::ERREUR => 'Erreur',
            self::ECHOUE => 'Échoué',
            self::ANNULEE => 'Annulée',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::EN_ATTENTE => 'secondary',
            self::EN_COURS => 'info',
            self::VERIFICATION => 'warning',
            self::COMPLETE, self::TERMINE => 'success',
            self::ERREUR, self::ECHOUE => 'danger',
            self::ANNULEE => 'dark',
        };
    }
}
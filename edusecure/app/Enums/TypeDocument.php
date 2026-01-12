<?php

namespace App\Enums;

enum TypeDocument: string
{
    case RELEVE_NOTES = 'releve_notes';
    case PV_DELIBERATION = 'pv_deliberation';
    case BULLETIN = 'bulletin';
    case LISTE_ETUDIANTS = 'liste_etudiants';
    case STATISTIQUES = 'statistiques';
    case DONNEES_BRUTES = 'donnees_brutes';

    public function label(): string
    {
        return match($this) {
            self::RELEVE_NOTES => 'Relevé de Notes',
            self::PV_DELIBERATION => 'Procès-Verbal de Délibération',
            self::BULLETIN => 'Bulletin Individuel',
            self::LISTE_ETUDIANTS => 'Liste des Étudiants',
            self::STATISTIQUES => 'Statistiques',
            self::DONNEES_BRUTES => 'Données Brutes',
        };
    }

    public function icon(): string
    {
        return match($this) {
            self::RELEVE_NOTES => 'description',
            self::PV_DELIBERATION => 'gavel',
            self::BULLETIN => 'person',
            self::LISTE_ETUDIANTS => 'groups',
            self::STATISTIQUES => 'analytics',
            self::DONNEES_BRUTES => 'table_chart',
        };
    }
}
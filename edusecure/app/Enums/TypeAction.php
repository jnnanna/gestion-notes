<?php

namespace App\Enums;

enum TypeAction: string
{
    case CREATION = 'creation';
    case MODIFICATION = 'modification';
    case SOUMISSION = 'soumission';
    case VALIDATION = 'validation';
    case REJET = 'rejet';
    case VERROUILLAGE = 'verrouillage';
    case ARCHIVAGE = 'archivage';
    case SUPPRESSION = 'suppression';
    case COMMENTAIRE = 'commentaire';

    public function label(): string
    {
        return match($this) {
            self::CREATION => 'Création',
            self::MODIFICATION => 'Modification',
            self::SOUMISSION => 'Soumission',
            self::VALIDATION => 'Validation',
            self::REJET => 'Rejet',
            self::VERROUILLAGE => 'Verrouillage',
            self::ARCHIVAGE => 'Archivage',
            self::SUPPRESSION => 'Suppression',
            self::COMMENTAIRE => 'Commentaire',
        };
    }

    public function icon(): string
    {
        return match($this) {
            self::CREATION => 'add_circle',
            self::MODIFICATION => 'edit',
            self::SOUMISSION => 'send',
            self::VALIDATION => 'check_circle',
            self::REJET => 'cancel',
            self::VERROUILLAGE => 'lock',
            self::ARCHIVAGE => 'archive',
            self::SUPPRESSION => 'delete',
            self::COMMENTAIRE => 'comment',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::CREATION => 'purple',
            self::MODIFICATION => 'blue',
            self::SOUMISSION => 'info',
            self::VALIDATION => 'green',
            self::REJET => 'red',
            self::VERROUILLAGE => 'gray',
            self::ARCHIVAGE => 'indigo',
            self::SUPPRESSION => 'red',
            self::COMMENTAIRE => 'yellow',
        };
    }
}
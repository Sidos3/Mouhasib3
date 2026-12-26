<?php

namespace App\Support;

/** Activités proposées avant l'inscription. Les libellés sont traduits à l'affichage. */
class Activites
{
    /** clé => [nom, description, icône, couleur, rôle attribué à l'inscription] */
    public const LISTE = [
        'supermarche' => ['Supermarché', 'Épicerie, alimentation générale', 'panier', 1, 'user'],
        'restaurant' => ['Restaurant ou café', 'Restauration, livraison, boissons', 'couverts', 2, 'user'],
        'pharmacie' => ['Pharmacie', 'Médicaments et parapharmacie', 'croix', 4, 'user'],
        'boutique' => ['Boutique', 'Vêtements, téléphones, matériaux…', 'boutique', 3, 'user'],
        'services' => ['Services', 'Réparation, atelier, salon…', 'outil', 5, 'user'],
        'entreprise' => ['Entreprise', 'Société commerciale ou industrielle', 'immeuble', 1, 'user'],
        'autre' => ['Autre activité', 'Tout autre commerce ou projet', 'plus', 2, 'user'],
        'cabinet' => ['Comptable ou cabinet', 'Trouvez des entreprises et tenez leurs comptes', 'calcul', 3, 'comptable'],
        'fournisseur' => ['Fournisseur', 'Vous présentez vos produits et votre stock', 'camion', 5, 'fournisseur'],
    ];

    /** Activités d'une entreprise (sans les comptables ni les fournisseurs). */
    public static function entreprises(): array
    {
        return array_filter(self::LISTE, fn ($a) => $a[4] === 'user');
    }

    public static function existe(mixed $cle): bool
    {
        return is_string($cle) && isset(self::LISTE[$cle]);
    }

    public static function nom(?string $cle): ?string
    {
        return isset(self::LISTE[$cle]) ? __(self::LISTE[$cle][0]) : null;
    }
}

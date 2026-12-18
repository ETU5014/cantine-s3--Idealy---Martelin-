<?php

namespace App;

use PDO;

final class Disponibilite
{
    public static function verifierR3(string $dateDebut, string $dateJour): bool
    {
        $minimum = new \DateTime($dateJour);
        $minimum->modify('+2 days');

        $debut = new \DateTime($dateDebut);

        return $debut >= $minimum;
    }

    public static function verifierR4(
        PDO $pdo,
        string $dateDebut,
        string $dateFin,
        int $couverts
    ): bool {
        $debut = new \DateTime($dateDebut);
        $fin = new \DateTime($dateFin);

        $requete = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
             AND date_debut <= :jour
             AND date_fin >= :jour"
        );

        while ($debut <= $fin) {
            $jour = $debut->format('Y-m-d');
            $requete->execute(['jour' => $jour]);
            $total = (int) $requete->fetchColumn();

            if ($total + $couverts > 120) {
                return false;
            }

            $debut->modify('+1 day');
        }

        return true;
    }
}
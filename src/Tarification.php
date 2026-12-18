<?php

namespace App;

final class Tarification
{
    public static function calculer(
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour,
        int $prixMenu
    ): int {
        // Nombre de jours de réservation, dates incluses.
        $debut = new \DateTimeImmutable($dateDebut);
        $fin = new \DateTimeImmutable($dateFin);
        $nombreJours = $debut->diff($fin)->days + 1;

        // R5 : calcul du prix de base.
        $repas = $couverts * $nombreJours;
        $montant = $repas * $prixMenu;

        // R5 : majoration de 10 % si l'écart est entre 2 et 4 jours.
        $jour = new \DateTimeImmutable($dateJour);
        $ecart = $jour->diff($debut)->days;

        if ($ecart >= 2 && $ecart <= 4) {
            $montant = $montant + intdiv($montant * 10, 100);
        }

        // R6 : remise de 10 % à partir de 100 repas.
        if ($repas >= 100) {
            $montant = $montant - intdiv($montant * 10, 100);
        }

        // R7 : arrondi à la centaine supérieure.
        $montant = intdiv($montant + 99, 100) * 100;

        return $montant;
    }
}
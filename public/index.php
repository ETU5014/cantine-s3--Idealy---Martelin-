<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02',
    ]);
});

// T1 : Route pour enregistrer une réservation.
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();

    // 1. Récupérer les données envoyées par le formulaire.
    $donnees = Flight::request()->data->getData();

    $client = $donnees['client'] ?? '';
    $menu = $donnees['menu'] ?? '';
    $couverts = $donnees['couverts'] ?? '';
    $dateDebut = $donnees['date_debut'] ?? '';
    $dateFin = $donnees['date_fin'] ?? '';
    $dateJour = $donnees['date_jour'] ?? '';

    // Vérification R3 : réservation au moins 2 jours à l'avance.
    if (!Disponibilite::verifierR3($dateDebut, $dateJour)) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R3 : la réservation doit être faite au moins 2 jours à l’avance.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $dateJour
        ]);
        return;
    }

    // Vérification R4 : capacité maximale de 120 couverts.
    if (!Disponibilite::verifierR4($pdo, $dateDebut, $dateFin, (int) $couverts)) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => 'R4 : la capacité maximale de 120 couverts est dépassée.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $dateJour
        ]);
        return;
    }

    // 2. Préparer l'insertion de la réservation.
    $requete = $pdo->prepare(
        'INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
        VALUES
        (:client, :menu, :couverts, :date_debut, :date_fin, 0, :statut, :date_reservation)'
    );

    // 3. Exécuter l'insertion.
    $requete->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':statut' => 'confirmee',
        ':date_reservation' => $dateJour
    ]);

    // 4. Préparer le message de résultat.
    $message = 'Réservation enregistrée avec succès.';
    $type = 'succes';

    // 5. Réafficher la page avec les données actualisées.
    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),
        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => [],
        'dateJour' => $dateJour
    ]);
});

Flight::start();
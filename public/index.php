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

    $client = trim((string) ($donnees['client'] ?? ''));
    $menu = trim((string) ($donnees['menu'] ?? ''));
    $couverts = trim((string) ($donnees['couverts'] ?? ''));
    $dateDebut = trim((string) ($donnees['date_debut'] ?? ''));
    $dateFin = trim((string) ($donnees['date_fin'] ?? ''));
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


    // T2 : Validation des règles R1 et R2.
    $messageErreur = '';
    
    // R1.1 : Le nom du client doit contenir entre 1 et 40 caractères.
    if (mb_strlen($client, 'UTF-8') < 1 || mb_strlen($client, 'UTF-8') > 40) {
        $messageErreur = 'R1.1 : Le nom du client doit contenir entre 1 et 40 caractères.';
    }
    
    // R1.2 : Le nombre de couverts doit être un entier entre 1 et 50.
    elseif (filter_var($couverts, FILTER_VALIDATE_INT) === false
        || (int) $couverts < 1
        || (int) $couverts > 50) {
        $messageErreur = 'R1.2 : Le nombre de couverts doit être un entier entre 1 et 50.';
    }
    
    // R1.3 : Le menu doit exister dans la base de données.
    else {
        $requeteMenu = $pdo->prepare(
            'SELECT COUNT(*) FROM menus WHERE code = :menu'
        );
        $requeteMenu->execute([':menu' => $menu]);
    
        if ((int) $requeteMenu->fetchColumn() === 0) {
            $messageErreur = 'R1.3 : Le menu sélectionné est invalide.';
        }
    }
    
    // R2.1 : Les deux dates doivent être au format AAAA-MM-JJ
    // et correspondre à des dates réelles.
    if ($messageErreur === '') {
        $formatDebut = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut) === 1;
        $formatFin = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFin) === 1;
    
        $debutValide = false;
        $finValide = false;
    
        if ($formatDebut) {
            $debutValide = checkdate(
                (int) substr($dateDebut, 5, 2),
                (int) substr($dateDebut, 8, 2),
                (int) substr($dateDebut, 0, 4)
            );
        }
    
        if ($formatFin) {
            $finValide = checkdate(
                (int) substr($dateFin, 5, 2),
                (int) substr($dateFin, 8, 2),
                (int) substr($dateFin, 0, 4)
            );
        }
    
        if (!$debutValide || !$finValide) {
            $messageErreur = 'R2.1 : Les dates doivent être réelles et au format AAAA-MM-JJ.';
        }
    }
    
    // R2.2 : La date de fin doit être supérieure ou égale à la date de début.
    if ($messageErreur === '' && $dateFin < $dateDebut) {
        $messageErreur = 'R2.2 : La date de fin ne peut pas précéder la date de début.';
    }
    
    // R2.3 : La durée totale ne doit pas dépasser 5 jours inclus.
    if ($messageErreur === '') {
        $debut = new DateTimeImmutable($dateDebut, new DateTimeZone('UTC'));
        $fin = new DateTimeImmutable($dateFin, new DateTimeZone('UTC'));
    
        $nombreJours = $debut->diff($fin)->days + 1;
    
        if ($nombreJours > 5) {
            $messageErreur = 'R2.3 : Une réservation ne peut pas dépasser 5 jours.';
        }
    }
    
    // Si une règle échoue, on refuse l'insertion.
    if ($messageErreur !== '') {
        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),
            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),
            'message' => $messageErreur,
            'type' => 'erreur',
            'saisie' => [
                'client' => $client,
                'menu' => $menu,
                'couverts' => $couverts,
                'date_debut' => $dateDebut,
                'date_fin' => $dateFin
            ],
            'dateJour' => $dateJour
        ]);
    
        return;
    }
    
    // Les données sont valides : convertir les couverts en entier.
    $couverts = (int) $couverts;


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
<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;
use App\Tarification;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02'
    ]);
});

// T1 + T2 + T3 + T5 : enregistrer une réservation.
Flight::route('POST /reserver', function () {

    $pdo = Database::connexion();

    // 1. Récupérer les données du formulaire.
    $donnees = Flight::request()->data->getData();

    $client = trim((string) ($donnees['client'] ?? ''));
    $menu = trim((string) ($donnees['menu'] ?? ''));
    $couverts = trim((string) ($donnees['couverts'] ?? ''));
    $dateDebut = trim((string) ($donnees['date_debut'] ?? ''));
    $dateFin = trim((string) ($donnees['date_fin'] ?? ''));
    $dateJour = $donnees['date_jour'] ?? '';

    // T2 : Validation des règles R1 et R2.
    $messageErreur = '';

    // R1.1 : Le nom doit contenir entre 1 et 40 caractères.
    if (
        mb_strlen($client, 'UTF-8') < 1
        || mb_strlen($client, 'UTF-8') > 40
    ) {
        $messageErreur = 'R1.1 : Le nom du client doit contenir entre 1 et 40 caractères.';
    }

    // R1.2 : Le nombre de couverts doit être entre 1 et 50.
    elseif (
        filter_var($couverts, FILTER_VALIDATE_INT) === false
        || (int) $couverts < 1
        || (int) $couverts > 50
    ) {
        $messageErreur = 'R1.2 : Le nombre de couverts doit être un entier entre 1 et 50.';
    }

    // R1.3 : Le menu doit exister.
    else {
        $requeteMenu = $pdo->prepare(
            'SELECT COUNT(*) FROM menus WHERE code = :menu'
        );

        $requeteMenu->execute([':menu' => $menu]);

        if ((int) $requeteMenu->fetchColumn() === 0) {
            $messageErreur = 'R1.3 : Le menu sélectionné est invalide.';
        }
    }

    // R2.1 : Vérifier le format et la validité des dates.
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

    // R2.3 : La réservation ne doit pas dépasser 5 jours inclus.
    if ($messageErreur === '') {

        $debut = new DateTimeImmutable($dateDebut, new DateTimeZone('UTC'));
        $fin = new DateTimeImmutable($dateFin, new DateTimeZone('UTC'));

        $nombreJours = $debut->diff($fin)->days + 1;

        if ($nombreJours > 5) {
            $messageErreur = 'R2.3 : Une réservation ne peut pas dépasser 5 jours.';
        }
    }

    // Si une règle R1 ou R2 échoue, refuser la réservation.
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
            'saisie' => $donnees,
            'dateJour' => $dateJour
        ]);

        return;
    }

    // Les données sont valides.
    $couverts = (int) $couverts;

    // T3 : Vérification R3.
    if (!Disponibilite::verifierR3($dateDebut, $dateJour)) {

        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),

            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),

            'message' => 'R3 : la réservation doit être faite au moins 2 jours à l’avance.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $dateJour
        ]);

        return;
    }

    // T3 : Vérification R4.
    if (!Disponibilite::verifierR4(
        $pdo,
        $dateDebut,
        $dateFin,
        $couverts
    )) {

        Flight::render('accueil', [
            'reservations' => $pdo->query(
                'SELECT * FROM reservations ORDER BY date_debut, id'
            )->fetchAll(),

            'menus' => $pdo->query(
                'SELECT code, libelle, prix FROM menus ORDER BY prix'
            )->fetchAll(),

            'message' => 'R4 : la capacité maximale de 120 couverts est dépassée.',
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $dateJour
        ]);

        return;
    }

    // T5 : Récupérer le prix du menu.
    $requeteMenu = $pdo->prepare(
        'SELECT prix FROM menus WHERE code = :menu'
    );

    $requeteMenu->execute([':menu' => $menu]);

    $prixMenu = (int) $requeteMenu->fetchColumn();

    // T5 : Calculer le montant avec R5, R6 et R7.
    $montant = Tarification::calculer(
        $couverts,
        $dateDebut,
        $dateFin,
        $dateJour,
        $prixMenu
    );

    // 2. Préparer l'insertion de la réservation.
    $requete = $pdo->prepare(
        'INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
        VALUES
        (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'
    );

    // 3. Exécuter l'insertion.
    $requete->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin,
        ':montant' => $montant,
        ':statut' => 'confirmee',
        ':date_reservation' => $dateJour
    ]);

    // 4. Préparer le message de résultat.
    $message = 'Réservation enregistrée avec succès. Montant : '
        . number_format($montant, 0, ',', ' ') . ' Ar';

    // 5. Réafficher la page avec les données actualisées.
    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => $message,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $dateJour
    ]);
});


// T6 : Route pour annuler une réservation.
Flight::route('POST /annuler/@id', function ($id) {

    $pdo = Database::connexion();

    // 1. Récupérer la date du jour envoyée par le formulaire.
    $donnees = Flight::request()->data->getData();
    $dateJour = trim((string) ($donnees['date_jour'] ?? ''));

    $message = '';
    $type = 'erreur';

    // 2. Rechercher la réservation.
    $requete = $pdo->prepare(
        'SELECT * FROM reservations WHERE id = :id'
    );
    $requete->execute([':id' => $id]);

    $reservation = $requete->fetch();

    // R8 : Refuser une réservation inexistante.
    if (!$reservation) {
        $message = 'R8 : Réservation introuvable.';
    }

    // R8 : Refuser une réservation déjà annulée.
    elseif ($reservation['statut'] === 'annulee') {
        $message = 'R8 : Cette réservation est déjà annulée.';
    }

    // Vérifier que la date du jour est valide.
    elseif (
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateJour) !== 1
        || !checkdate(
            (int) substr($dateJour, 5, 2),
            (int) substr($dateJour, 8, 2),
            (int) substr($dateJour, 0, 4)
        )
    ) {
        $message = 'R8 : La date du jour est invalide.';
    }

    // R8 : Refuser une réservation déjà commencée.
    elseif ($dateJour >= $reservation['date_debut']) {
        $message = 'R8 : Cette réservation a déjà commencé.';
    }

    else {

        // 3. Calculer le nombre de jours avant le début.
        $dateActuelle = new DateTimeImmutable(
            $dateJour,
            new DateTimeZone('UTC')
        );

        $dateDebut = new DateTimeImmutable(
            $reservation['date_debut'],
            new DateTimeZone('UTC')
        );

        $joursAvant = $dateActuelle->diff($dateDebut)->days;

        // 4. Calculer le remboursement selon R8.
        $montant = (int) $reservation['montant'];

        if ($joursAvant >= 7) {
            $remboursement = $montant;
        }
        elseif ($joursAvant >= 3) {
            $remboursement = intdiv($montant, 2);
        }
        else {
            $remboursement = 0;
        }

        // 5. Enregistrer l'annulation sans modifier le montant initial.
        $requete = $pdo->prepare(
            'UPDATE reservations
             SET statut = :statut,
                 date_annulation = :date_annulation,
                 remboursement = :remboursement
             WHERE id = :id'
        );

        $requete->execute([
            ':statut' => 'annulee',
            ':date_annulation' => $dateJour,
            ':remboursement' => $remboursement,
            ':id' => $id
        ]);

        $message = 'Annulation effectuée. Remboursement : '
            . number_format($remboursement, 0, ',', ' ') . ' Ar';

        $type = 'succes';
    }

    // 6. Réafficher la page avec les réservations actualisées.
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
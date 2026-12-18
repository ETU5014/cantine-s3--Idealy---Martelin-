# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | DESY-Tam Martelin| ETU | 5025|
| Étudiant B | ANDRIANARINIAVO Tojotiana Idéalinirina| ETU |5014 |

Adresse du dépôt public : 

--- https://github.com/ETU5014/cantine-s3--Idealy---Martelin-.git 

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur peuvent être contournés ou désactivés. Un utilisateur peut envoyer directement des valeurs incorrectes au serveur. Il faut donc vérifier les données en PHP avant de les enregistrer.
2. Cette règle est appliquée dans la requête SQL de disponibilité, qui compte uniquement les réservations ayant le statut `confirmee`. Si on l'oubliait, les réservations annulées continueraient à occuper des places inutilement.
3. Un ordre fixe permet d'afficher uniquement la première erreur rencontrée. Par exemple, un formulaire avec un nom vide et une date invalide affiche d'abord l'erreur R1, car R1 est vérifiée avant R2.

### Niveau 2

1. On utilise des nombres entiers pour représenter les montants en Ariary, car les nombres à virgule peuvent provoquer des erreurs de précision dans les calculs. Les entiers permettent d'effectuer les calculs et les arrondis sans imprécision.
2. On conserve une réservation annulée pour garder son historique, notamment le client, les dates et le montant initial. On peut également enregistrer la date d'annulation et le remboursement. Une réservation annulée ne doit plus être comptée dans la capacité disponible.
3. On transmet `dateJour` en paramètre pour rendre les tests reproductibles. Ainsi, les mêmes données donnent le même résultat, indépendamment de la date réelle et du réglage horaire de l'ordinateur. 

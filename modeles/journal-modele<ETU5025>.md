# Journal de travail : ETU<5025>

> Copiez ce fichier dans `journal/` sous le nom `journal-ETU<numéro>.md` (avec votre numéro d'étudiant), puis remplissez-le au fil du travail.

- **Nom et prénom** : DESY-Tam Martelin 
- **Numéro d'étudiant** : ETU5025
- **Rôle dans le binôme** : A
- **Dépôt** : https://github.com/ETU5014/cantine-s3--Idealy---Martelin-.git
- **Binôme** : ETU5014-ETU5025

## Journal des tâches

Une ligne par tâche (ou par correction importante).

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 18/12/2026 | T1 – Création de la route POST /reserver : récupération des données du formulaire, insertion dans SQLite avec montant 0 et statut confirmee, affichage du message de résultat. | À compléter après le commit | Test manuel : réservation valide, message « Réservation enregistrée avec succès. » affiché. Aucun numéro officiel N1 validé à ce stade. | À faire par ETU5014 : vérifier la route et l'enregistrement. |
| | | | | |
| | | | | |

## Difficultés rencontrées

Lors de cette première tâche, il a fallu comprendre comment récupérer les données envoyées par le formulaire avec FlightPHP et comment les enregistrer dans la base SQLite. La route a ensuite été testée et le message de confirmation s'est affiché correctement. Aucune difficulté bloquante n'a été rencontrée pendant ce premier test.

## Apprentissages

J'ai appris comment créer une route POST avec FlightPHP pour recevoir les informations d'un formulaire. J'ai également travaillé avec PDO et une requête préparée pour insérer les informations dans SQLite. J'ai compris qu'après l'enregistrement, il faut réafficher la page avec les données actualisées et un message de résultat.

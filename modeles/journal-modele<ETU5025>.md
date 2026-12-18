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
| 18/12/2026 | T1 : création de la route POST /reserver. | d7356b5 | Réservation valide enregistrée. | À relire par ETU5014. |
| 18/12/2026 | T2 : validation des règles R1 et R2 (client, couverts, menu et dates). | ce7f6bc | Test manuel : R1.1 refusé correctement. |
| 18/12/2026 | T4 : tests de niveau 1. | À renseigner après commit T4 | N1-01 à N1-24 : 24/24 réussis. | Relecture croisée à confirmer avec ETU5014. |


## Difficultés rencontrées

Lors de cette première tâche, il a fallu comprendre comment récupérer les données envoyées par le formulaire avec FlightPHP et comment les enregistrer dans la base SQLite. La route a ensuite été testée et le message de confirmation s'est affiché correctement. Aucune difficulté bloquante n'a été rencontrée pendant ce premier test.Difficulté lors du push de T2 : le dépôt distant contenait de nouveaux commits du binôme. Solution : récupérer les modifications avec `git pull --rebase origin main` avant de refaire le push.

## Apprentissages

J'ai appris comment créer une route POST avec FlightPHP pour recevoir les informations d'un formulaire. J'ai également travaillé avec PDO et une requête préparée pour insérer les informations dans SQLite. J'ai compris qu'après l'enregistrement, il faut réafficher la page avec les données actualisées et un message de résultat.
J'ai appris à valider les données du formulaire avant leur insertion dans SQLite.
J'ai compris l'importance de vérifier les règles métier et de synchroniser les commits avec ceux du binôme.
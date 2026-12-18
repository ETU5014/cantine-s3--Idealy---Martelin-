# Journal IA : ETU<5025>

> Copiez ce fichier dans `journal/` sous le nom `journal-ia-ETU<numéro>.md`.
> L'IA est autorisée **à condition d'être déclarée ici**. Un usage non déclaré est sanctionné par une note négative.
> Aucun usage d'IA ? Écrivez « Aucun usage d'IA » dans la section ci-dessous et gardez le fichier.

- **Nom et prénom** : DESY-Tam Martelin
- **Numéro d'étudiant** : ETU5025

## Usages de l'IA

Une ligne par demande.

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026 | ChatGPT | Vérifier si la répartition de toutes les tâches du projet respecte les consignes de ENONCE.md. | Modifiée : la répartition proposée a été utilisée comme base, puis comparée aux consignes officielles. |Comparaison avec les tâches et les responsabilités indiquées dans ENONCE.md. | À compléte |
| 2 | 18/12/2026 | chatGPT | Demander de l'aide pour créer la route POST /reserver (T1), avec les explications et les modifications à apporter dans public/index.php. | Gardée et adaptée : le code proposé a été ajouté au fichier existant sans remplacer la route GET /. | Test manuel dans le navigateur : le message « Réservation enregistrée avec succès. » s'est affiché. | À compléter |
| 3 | 18/12/2026 | ChatGPT | Aide à la création de la route POST /annuler/@id (T6). | Gardée et adaptée. | Syntaxe PHP vérifiée et trois remboursements testés. | dfceac7 |
| 4 | 18/12/2026 | ChatGPT | Préparer un script PHP pour tester les 24 cas officiels du Niveau 1. | Gardée et exécutée. | N1-01 à N1-24 : 24/24 réussis. | À renseigner après commit T4 |

## Bilan personnel

- Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vu :La répartition des tâches proposée par l'IA doit encore être vérifiée avec les consignes officielles de ENONCE.md. Je dois comparer chaque tâche avec le document avant de commencer le développement.
- Une partie de mon code que je sais expliquer sans l'aide de l'IA :À compléter après le développement de ma première tâche (T1). Je présenterai une partie du code que j'ai personnellement écrite et que je suis capable d'expliquer
J'ai appris à calculer un remboursement selon le nombre de jours avant une réservation. J'ai aussi appris à conserver le montant initial lors de l'annulation.
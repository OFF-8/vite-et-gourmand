# Suivi de projet

## Outils

- Trello : https://trello.com/b/6aed087b01e731d85fcc1ae6
- Git : branches `main` et `develop`
- Une branche `feature/VG-…` par ticket (ou par petit lot), puis merge

## Comment j’ai découpé

Les tickets viennent du backlog (VG-01, VG-02…). L’idée c’était de livrer des trucs testables un par un, pas tout le site d’un coup.

Exemples :

- d’abord l’environnement, le SQL, l’inscription / connexion
- ensuite le catalogue et la commande
- puis l’espace client, l’employé, l’admin
- à la fin RGAA, sécu, déploiement, dossier

Sur Trello je faisais avancer les cartes au fur et à mesure. Sur Git, les messages de commit rappellent souvent le numéro du ticket (ex. VG-26, VG-32).

## Branches

Il y a bien `main` et `develop` sur le dépôt. Les features sont nommées du genre :

- `feature/VG-06-environnement`
- `feature/VG-10-inscription`
- `feature/VG-23-modifier-annuler`
- etc.

Ce n’est pas toujours un ticket = une branche nickel (parfois j’ai regroupé), mais le principe reste le même : isoler le travail puis fusionner.

## Ce que je remets dans le dossier

- manuel utilisateur (`manuel.html` → PDF)
- charte (`charte.html` → PDF + mes maquettes)
- cette note + la doc technique
- sécu / accessibilité / déploiement en annexes

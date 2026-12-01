# Doc technique — Vite & Gourmand

## Stack

J’ai fait le site en **PHP** avec **PDO** pour MySQL, comme dans l’exemple de l’annexe Studi.

- Front : HTML, CSS, un peu de JS (filtres menus + Chart.js pour le graphique)
- MySQL : commandes, menus, comptes, avis…
- MongoDB Atlas : copie des commandes pour les stats de José
- Mails : PHPMailer (Mailpit en local)

Pas de framework. Les pages sont des fichiers `.php` à la racine, et les trucs partagés sont dans `includes/` (connexion BDD, auth, CSRF, mail, Mongo).

## Install en local

C’est dans le README. En gros :

1. `composer install`
2. créer la base, lancer `sql/schema.sql` puis `sql/seed.sql`
3. copier `.env.example` en `.env` (surtout `MONGODB_URI`)
4. `php -S localhost:8000`
5. Mailpit pour voir les mails

## Écarts avec le MCD de l’annexe

Le schéma de l’annexe ne couvrait pas tout le sujet (annulation, historique, reset mdp, etc.). J’ai adapté :

- `utilisateur` : j’ai mis `nom`, `actif`, et le `role` en texte (`utilisateur` / `employe` / `administrateur`) au lieu d’une table `role` à part — plus simple pour l’ECF
- `menu` : `conditions`, `precautions`, `stock` ; thème et régime en clés étrangères (pas en texte libre)
- `plat.type` : entrée / plat / dessert
- photos : chemin de fichier (`image_menu`), pas un BLOB
- `historique_statut` pour le suivi
- sur la commande : ville, adresse, km, motif d’annulation, contact
- `avis` lié à une seule commande (`commande_id` unique) + `etat` pour la modération
- table `reinitialisation` pour le mot de passe oublié
- mots de passe en `VARCHAR(255)` avec `password_hash`
- prix en `DECIMAL(10,2)`

## Diagrammes

Voir `docs/diagrammes/` :

- cas d’utilisation (`cas-utilisation.mmd`)
- séquence d’une commande (`sequence-commande.mmd`)

Je les ai faits en Mermaid. Pour le dossier papier / PDF, il faudra les exporter en image si le jury le demande.

## Déploiement

Voir `docs/deploiement.md`. En résumé : hébergeur PHP + MySQL, HTTPS, `.env` en production, Mongo Atlas, SMTP réel, dossier `uploads` en écriture.

# Doc technique

## Stack

- PHP + PDO / MySQL (comme dans l’annexe)
- HTML, CSS, un peu de JS
- Chart.js pour le graphique des stats
- MongoDB Atlas pour les stats (copie des commandes)
- PHPMailer pour les mails (Mailpit en local)

Pas de framework. Les pages sont des `.php` à la racine.  
Le commun (BDD, auth, CSRF, mail, Mongo) est dans `includes/`.

## En local

1. `composer install`
2. Créer la base, importer `sql/01_schema.sql` puis `sql/02_donnees.sql`
3. Copier `.env.example` → `.env` (surtout `MONGODB_URI`)
4. `php -S localhost:8000`
5. Lancer Mailpit pour voir les mails

## Base de données

J’ai repris le MCD de l’annexe et j’ai ajouté ce qu’il manquait pour le sujet  
(historique des statuts, avis liés à une commande, suivi d’annulation…).

Le SQL est dans `sql/01_schema.sql`.  
Le MCD en image : `docs/diagrammes/mcd.png` (Draw.io).

## Diagrammes

Tous faits sous Draw.io, dans `docs/diagrammes/` :

- `cas-visiteur.png`
- `cas-utilisateur.png`
- `cas-employe.png`
- `cas-administrateur.png`
- `mcd.png`

## Déploiement

Voir `deploiement.md`.  
Site : https://veg-ecf.alwaysdata.net
# Doc technique

## Ce que j’ai utilisé

PHP + PDO pour MySQL (comme dans l’annexe).  
HTML / CSS / un peu de JS. Chart.js pour le graphique des stats.  
MongoDB Atlas pour les stats de José (copie des commandes).  
PHPMailer pour les mails (Mailpit quand je travaille en local).

Pas de framework. Les pages sont des `.php` à la racine.  
Ce qui est partagé (BDD, auth, CSRF, mail, Mongo) est dans `includes/`.

## En local

1. `composer install`
2. créer la base, lancer `sql/01_schema.sql` puis `sql/02_donnees.sql`
3. copier `.env.example` → `.env` (surtout Mongo)
4. `php -S localhost:8000`
5. Mailpit ouvert pour voir les mails

## Base de données

J’ai repris le MCD de l’annexe et j’ai ajouté ce qu’il manquait pour le sujet (historique des statuts, avis liés à une commande, suivi d’annulation…).
Le détail est dans `sql/01_schema.sql`.  
Le MCD est aussi en image : `docs/diagrammes/mcd.png` (fait sous Draw.io).

## Diagrammes

Faits sous Draw.io, dans `docs/diagrammes/` :
- cas d’utilisation visiteur
- cas d’utilisation utilisateur (client)
- cas d’utilisation employé
- cas d’utilisation administrateur
- MCD

## Déploiement

Voir `deploiement.md`.  
Site en ligne : https://veg-ecf.alwaysdata.net

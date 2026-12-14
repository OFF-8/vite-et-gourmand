# Vite & Gourmand

Projet ECF — site de commande de menus traiteur.

Site en ligne : https://veg-ecf.alwaysdata.net  
Trello : https://trello.com/b/6aed087b01e731d85fcc1ae6  
Dossier à rendre : dans `docs/` (manuel, charte, technique, etc.)

## Stack
PHP + MySQL (PDO), un peu de JS, Chart.js pour les stats.  
MongoDB Atlas pour les statistiques.  
Mails avec PHPMailer (Mailpit en local).

## Lancer en local
Besoin de : PHP, Composer, XAMPP (MySQL), Mailpit, compte Mongo Atlas.
1. `composer install`
2. Créer la base `vite_et_gourmand`
3. Importer `sql/01_schema.sql` puis `sql/02_donnees.sql`
4. Copier `.env.example` → `.env` (surtout `MONGODB_URI`)
5. `php -S localhost:8000`
6. Mailpit : http://127.0.0.1:8025
En local : `APP_ENV=local`, SMTP vers `127.0.0.1:1025`.  
Ne pas committer le `.env`.

## Comptes de test
Mot de passe pour tous : `Admin1234!`
Rôle  Email 

Admin (José) jose.garcia@example.com |
Employée (Julie) julie.martin@example.com 
Client (Pierre) pierre.dubois@example.com 
Cliente (Marie) marie.durand@example.com 

## Déploiement
Détail dans `docs/deploiement.md`.  
Hébergé sur Alwaysdata (PHP + MySQL), Mongo sur Atlas, mails via SMTP Alwaysdata.

# Vite & Gourmand

Projet ECF — site de commande de menus traiteur.

Site en ligne : https://veg-ecf.alwaysdata.net  
Trello : https://trello.com/b/6aed087b01e731d85fcc1ae6  
Dossier à rendre : dans `docs/` (manuel, charte, technique, etc.)

## En local

Il faut PHP, Composer, XAMPP (MySQL), Mailpit, et un compte Mongo Atlas.

1. `composer install`
2. Créer la base `vite_et_gourmand`, importer `sql/01_schema.sql` puis `sql/02_donnees.sql`
3. Copier `.env.example` en `.env` (surtout `MONGODB_URI`)
4. `php -S localhost:8000`
5. Mailpit sur http://127.0.0.1:8025 pour voir les mails

En local : `APP_ENV=local`, MySQL XAMPP, SMTP vers Mailpit (`127.0.0.1:1025`).  
Ne pas committer le `.env`.

## Comptes de test

Mot de passe pour tous : `Admin1234!`

- José (admin) : jose.garcia@example.com
- Julie (employée) : julie.martin@example.com
- Pierre (client) : pierre.dubois@example.com
- Marie (cliente) : marie.durand@example.com

## Déploiement

J’ai mis le détail dans `docs/deploiement.md`.  
Alwaysdata (PHP + MySQL), `.env` sur le serveur, Mongo Atlas, SMTP Alwaysdata, puis tests (commande, mail, stats).

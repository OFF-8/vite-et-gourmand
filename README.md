# Vite & Gourmand

Application web de commande de menus traiteur (ECF).  
Trello : https://trello.com/b/6aed087b01e731d85fcc1ae6

## Dossier jury

Sommaire : [`docs/README.md`](docs/README.md) (manuel, charte, technique, gestion de projet, sécurité, déploiement).

## Installation locale

### Prérequis
- PHP 8.2+, Composer
- XAMPP (`C:\Env\xamp`) : Apache + MySQL démarrés
- Mailpit (`mailpit.exe`) → http://127.0.0.1:8025
- Compte MongoDB Atlas

### Étapes
1. Cloner / ouvrir le projet, puis `composer install`
2. Créer la base `vite_et_gourmand` et importer `sql/01_schema.sql` puis `sql/02_donnees.sql`
3. Copier `.env.example` vers `.env` et renseigner au minimum `MONGODB_URI`
4. Lancer : `php -S localhost:8000`
5. (Optionnel) synchroniser Mongo : `php bin/sync-mongo.php`

### Variables d’environnement (local)

Voir `.env.example`. En local, laisser :
- `APP_ENV=local`
- `APP_URL=http://localhost:8000`
- `DB_*` vers MySQL XAMPP (souvent `root` / mot de passe vide)
- `SMTP_HOST=127.0.0.1` et `SMTP_PORT=1025` (Mailpit, sans `SMTP_USER`)

Ne jamais committer le fichier `.env`.

### Comptes de test (mot de passe `Admin1234!`)
| Rôle | E-mail |
|------|--------|
| Administrateur | jose.garcia@example.com |
| Employé | julie.martin@example.com |
| Utilisateur | pierre.dubois@example.com |
| Utilisateur | marie.durand@example.com |

## Déploiement (production)

Voir le détail dans `docs/deploiement.md`.

Résumé :
1. Hébergeur PHP + MySQL (ex. Alwaysdata, o2switch) en **HTTPS**
2. Déposer le code (sans `.env`, sans `vendor` si Composer est disponible sur l’hébergeur — sinon uploader `vendor/`)
3. `composer install --no-dev` sur le serveur si possible
4. Créer la base, importer `sql/01_schema.sql` et `sql/02_donnees.sql`
5. Créer un `.env` **sur le serveur uniquement** avec `APP_ENV=production`, `APP_URL=https://ton-domaine…`, `DB_*`, `MONGODB_URI`, SMTP réel
6. Dossier `uploads/` inscriptible
7. `php bin/sync-mongo.php`
8. Vérifier : inscription → commande → mail reçu → stats José

Les mots de passe et URI réels ne figurent **pas** dans ce README.

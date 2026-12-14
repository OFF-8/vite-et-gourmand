# Sécurité / RGPD

Ce que j’ai mis en place sur le projet.

## SQL

Requêtes préparées (`prepare` / `execute`).  
Pas de `$_POST` collé direct dans les requêtes.

## Mots de passe

Hash avec `password_hash`, vérif avec `password_verify`.  
Les mails ne contiennent jamais le mot de passe en clair.

## CSRF

Fichier `includes/csrf.php`.  
Sur chaque formulaire en POST il y a un jeton ; s’il est faux, la page refuse.

## Droits

`exigeRole()` sur les pages privées (client, employé, admin).  
Un compte désactivé (`actif = 0`) ne peut plus se connecter.

## Uploads

Uniquement JPEG / PNG / WebP, max 2 Mo (`includes/upload.php`).

## RGPD

- page mentions légales
- case à cocher sur le formulaire de contact
- export des données depuis Mon espace (`export-donnees.php`) — seulement pour le compte connecté
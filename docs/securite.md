# Sécurité et RGPD

Petit point sur ce qui est en place dans le code.

## SQL

Les requêtes qui utilisent des données du formulaire passent par `prepare` / `execute`. Je n’ai pas collé du `$_POST` dans une requête en clair.

## Mots de passe

`password_hash` à l’inscription, à la création d’employé et au reset. Vérif avec `password_verify`.  
Les mails ne contiennent **pas** le mot de passe (même pour un nouvel employé : José le donne à part).

## CSRF

Fichier `includes/csrf.php`. Chaque formulaire en POST envoie un jeton, et le PHP vérifie avant de traiter.  
Si le jeton est faux → message d’erreur / refus.

## Droits

`exigeRole()` sur les pages privées (client, employé, admin).  
Un compte avec `actif = 0` ne peut plus se connecter.

## Uploads

Fonction dans `includes/upload.php` : uniquement JPEG / PNG / WebP, max 2 Mo, sinon le fichier n’est pas enregistré.

## RGPD

- Mentions légales : à quoi servent les données, droits
- Case à cocher sur le contact
- Export JSON depuis « Mon espace » (`export-donnees.php`) : profil + commandes + avis du compte connecté seulement

## À retester avant de rendre

- un POST sans jeton CSRF
- un hash en base qui commence bien par `$2y$`
- l’export en tant que Pierre (pas les données de Marie)

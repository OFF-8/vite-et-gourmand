# Sécurité / RGPD

Ce que j’ai mis en place.

**SQL**  
Les formulaires passent par des requêtes préparées (`prepare` / `execute`).  
Je n’ai pas mis du `$_POST` direct dans les requêtes.

**Mots de passe**  
Hash avec `password_hash`, vérif avec `password_verify`.  
Les mails ne contiennent jamais le mot de passe.

**CSRF**  
Fichier `includes/csrf.php`. Sur chaque POST il y a un jeton, sinon ça refuse.

**Droits**  
`exigeRole()` sur les pages privées.  
Si le compte est désactivé (`actif = 0`), plus de connexion.

**Uploads**  
Que JPEG / PNG / WebP, max 2 Mo (`includes/upload.php`).

**RGPD**  
- mentions légales
- case à cocher sur le contact
- export des données depuis Mon espace (`export-donnees.php`) — uniquement le compte connecté

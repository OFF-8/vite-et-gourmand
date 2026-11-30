# Sécurité et RGPD — relecture VG-32

## Requêtes SQL (PDO)

- Toutes les écritures et lectures paramétrées passent par `PDO::prepare` + `execute` avec des placeholders `?`.
- Aucune concaténation de `$_POST` / `$_GET` dans une requête SQL.
- Les `query()` sans paramètre (listes fixes : menus, ids pour sync) ne reçoivent pas d’entrée utilisateur.

## Mots de passe

- Création / réinitialisation / compte employé : `password_hash(..., PASSWORD_DEFAULT)` (préfixe `$2y$`).
- Vérification : `password_verify`.
- Les mails (bienvenue, reset, confirmation commande, compte employé) **ne contiennent jamais** le mot de passe en clair. Le reset envoie uniquement un lien à usage unique.

## CSRF

- Jeton en session (`includes/csrf.php`) : `csrfField()` dans chaque formulaire POST, `exigeCsrf()` au début de chaque traitement POST.
- Pages couvertes : connexion, inscription, contact, mot de passe oublié / réinitialisation, commande, détail client, détail employé, modération avis, admin employés.

## Sessions et rôles

- `includes/auth.php` → `exigeRole([...])` sur les pages privées (espace client, employé, admin, détail commande, stats, export).
- Accès refusé via `acces-refuse.php` si le rôle ne correspond pas.
- Compte `actif = 0` : connexion refusée (`connexion.php`).

## Uploads

- Helper `includes/upload.php` → `enregistrerImageUpload()` :
  - types MIME réels : JPEG, PNG, WebP uniquement ;
  - taille max 2 Mo ;
  - nom de fichier aléatoire ;
  - destination sous `uploads/` ;
  - refus sans écriture disque si contrôle échoué.
- À utiliser pour tout futur upload de plat / menu (pas d’écriture directe de `$_FILES`).

## MongoDB

- URI dans `.env` (hors Git). Échec Mongo après succès MySQL : message utilisateur + script `php bin/sync-mongo.php`.

## RGPD

- Mentions légales : finalités, base légale, durée, droits.
- Contact : case de consentement obligatoire.
- Portabilité : `export-donnees.php` (JSON profil + commandes + avis du compte connecté uniquement), lien depuis « Mon espace ».

## À vérifier avant la soutenance

1. Soumettre un formulaire sans jeton CSRF (devrait échouer).
2. Contrôler en base qu’un hash commence par `$2y$`.
3. Tester l’export JSON en tant que Pierre : aucune donnée d’un autre compte.
4. Appeler `enregistrerImageUpload` avec un `.txt` ou un fichier &gt; 2 Mo : refus.

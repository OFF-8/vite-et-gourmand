# Déploiement — VG-33

## Objectif

Site accessible en **HTTPS**, mails réels, MongoDB Atlas, statistiques admin.

## Hébergeur

Choisir un hébergeur PHP 8.2+ avec MySQL (ex. Alwaysdata, o2switch, Hostinger selon consignes ECF).

## Checklist

### 1. Préparer le code
- [ ] `composer install --no-dev` (ou uploader le dossier `vendor/`)
- [ ] Vérifier que `.env` n’est **pas** dans le dépôt (présent dans `.gitignore`)
- [ ] Garder `.env.example` comme modèle

### 2. Base MySQL
- [ ] Créer une base et un utilisateur MySQL sur l’hébergeur
- [ ] Importer `sql/01_schema.sql`
- [ ] Importer `sql/02_donnees.sql`

### 3. Fichier `.env` sur le serveur (ne pas le committer)

```env
APP_ENV=production
APP_URL=https://VOTRE-DOMAINE.tld

DB_HOST=…          # fourni par l’hébergeur
DB_NAME=…
DB_USER=…
DB_PASS=…

MONGODB_URI=mongodb+srv://…

SMTP_HOST=…        # SMTP hébergeur ou service (Brevo, Mailgun…)
SMTP_PORT=587
SMTP_USER=…
SMTP_PASS=…
SMTP_SECURE=tls
MAIL_FROM=noreply@VOTRE-DOMAINE.tld
MAIL_FROM_NAME=Vite & Gourmand
CONTACT_EMAIL=votre.vraie@adresse.fr
```

`APP_ENV=production` masque l’affichage des erreurs PHP (`display_errors=0`).

### 4. Fichiers et droits
- [ ] Uploader le projet à la racine web (ou pointer le vhost vers le dossier)
- [ ] Créer / rendre inscriptible `uploads/`
- [ ] Activer HTTPS (Let’s Encrypt / certificat hébergeur)

### 5. MongoDB
- [ ] Autoriser l’IP du serveur (ou `0.0.0.0/0` le temps du jury, puis restreindre)
- [ ] Lancer `php bin/sync-mongo.php` en SSH ou équivalent

### 6. Tests de recette (critères d’acceptation)
- [ ] L’accueil s’ouvre en `https://…`
- [ ] Création d’un compte avec une **vraie** adresse mail
- [ ] Commande d’un menu → mail de confirmation reçu
- [ ] Connexion José → page Statistiques à jour après sync / nouvelle commande

## URL publique

À renseigner ici après mise en ligne :

- **URL** : _https://…_
- **Date de mise en ligne** : _…_

## Notes

- Mailpit ne s’utilise qu’en local.
- Les identifiants de production ne doivent figurer que dans le `.env` du serveur et le dossier jury hors Git si exigé.

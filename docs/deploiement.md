# Déploiement

## But

Avoir le site en **HTTPS**, avec de vrais mails, MySQL et Mongo Atlas.

## Hébergeur

L’annexe cite plusieurs exemples (fly.io, Heroku, Azure, Vercel…).  
Mon appli est en **PHP + MySQL**, donc je parte plutôt sur un hébergeur PHP classique (Alwaysdata, o2switch, etc.) ou Azure App Service.  
Vercel est surtout pensé pour du JS/Node : je ne l’utilise pas pour ce projet.

Mongo reste sur **Atlas**. Les mails en prod passent par un SMTP réel (plus Mailpit).

## Étapes prévues

1. Créer l’hébergement + la base MySQL  
2. Envoyer le code (`composer install --no-dev` si possible)  
3. Importer `sql/schema.sql` puis `sql/seed.sql`  
4. Créer un `.env` **sur le serveur** (pas sur GitHub) :

```env
APP_ENV=production
APP_URL=https://MON-DOMAINE

DB_HOST=...
DB_NAME=...
DB_USER=...
DB_PASS=...

MONGODB_URI=...

SMTP_HOST=...
SMTP_PORT=587
SMTP_USER=...
SMTP_PASS=...
SMTP_SECURE=tls
MAIL_FROM=...
CONTACT_EMAIL=...
```

5. Droits d’écriture sur `uploads/`  
6. `php bin/sync-mongo.php`  
7. Tester : créer un compte, commander, recevoir le mail, voir les stats José  

## URL

À remplir une fois en ligne :

- URL : _______________________________  
- Date : _______________________________  

Les mots de passe et clés ne sont **pas** dans ce fichier.

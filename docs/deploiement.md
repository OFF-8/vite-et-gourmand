# Déploiement

## Hébergeur

L’énnoncer parlait de fly.io / Vercel. Mon projet c’est du PHP + MySQL, donc j’ai pris **Alwaysdata** (offre gratuite, HTTPS inclus).  
Mongo reste sur Atlas. Les mails partent via le SMTP Alwaysdata.

Compte : `VEG-ECF`  
URL : https://veg-ecf.alwaysdata.net

## Ce que j’ai fait

1. Compte Alwaysdata Free + site PHP, racine `/www/`, HTTPS forcé
2. Base MySQL créée, import de `01_schema.sql` puis `02_donnees.sql` dans phpMyAdmin  
   (j’ai enlevé les lignes `CREATE DATABASE` / `USE` parce qu’Alwaysdata refuse ça)
3. Envoi du code en FTP (FileZilla) — avec `vendor/`, sans mon `.env` local
4. `.env` créé **directement sur le serveur** (DB, Mongo, SMTP, `APP_URL`)
5. Tests : connexion, commande, espace employé, stats

## .env (exemple — pas les vrais mots de passe)

```env
APP_ENV=production
APP_URL=https://veg-ecf.alwaysdata.net
DB_HOST=...
DB_NAME=...
DB_USER=...
DB_PASS=...
MONGODB_URI=...
SMTP_HOST=...
SMTP_PORT=587
```

Le vrai fichier n’est pas dans le dépôt.

## Mongo (Alwaysdata Free)

L’extension PHP mongodb ne compile pas (pas assez de RAM).  
J’utilise Node.js à la place (`bin/mongo-cli.js` + `npm install`).

En SSH :

```bash
cd ~/www
npm install
php bin/sync-mongo.php
```

## URL

https://veg-ecf.alwaysdata.net  
(déployé le 9 décembre 2026)

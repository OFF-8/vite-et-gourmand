# Documentation technique — Vite & Gourmand

## 1. Stack

| Couche | Choix |
|--------|--------|
| Langage | PHP 8.2+ |
| BDD relationnelle | MySQL / MariaDB (PDO, requêtes préparées) |
| BDD documentaire | MongoDB Atlas (statistiques / CA) |
| Front | HTML, CSS, JS (Chart.js en local) |
| Mail | PHPMailer — Mailpit en local, SMTP en production |
| Dépendances | Composer (`mongodb/mongodb`, `phpmailer/phpmailer`) |

Pas de framework MVC : pages PHP à la racine + `includes/` (auth, csrf, db, mailer, mongo, upload).

## 2. Installation

Voir le `README.md` à la racine (local) et `docs/deploiement.md` (production).

Fichiers SQL livrés :
- `sql/schema.sql` (alias de `01_schema.sql`)
- `sql/seed.sql` (alias de `02_donnees.sql`)

## 3. Modèle de données réel et écarts (justification PROJ-02 / VG-08)

Tables principales : `theme`, `regime`, `utilisateur`, `menu`, `plat`, `allergene`, `menu_plat`, `plat_allergene`, `image_menu`, `horaire`, `commande`, `historique_statut`, `avis`, `message_contact`, `reinitialisation`.

### Écarts par rapport à l’annexe

| Besoin métier | Choix retenu | Pourquoi |
|---------------|--------------|----------|
| Identité complète | `utilisateur.nom`, adresse, GSM, etc. | Inscription et facturation |
| Désactivation | `utilisateur.actif` | Compte employé / RGPD |
| Conditions menu | `menu.conditions`, `precautions`, `stock` | Affichage fiche + commande |
| Type de plat | `plat.type` (`entree` / `plat` / `dessert`) | Ordre d’affichage |
| Galerie | `image_menu.chemin` (pas de BLOB) | Perf, déploiement simple |
| Thème / régime | FK `theme_id`, `regime_id` (pas de texte libre) | Filtres cohérents |
| Suivi | `historique_statut` | Parcours employé / client |
| Annulation | `motif_annulation`, `mode_contact_annulation` | Preuve de contact |
| Livraison | `ville`, `adresse_prestation`, `kilometres` | Calcul prix |
| Avis | `avis.commande_id` UNIQUE, `note`, `etat` | Un avis / commande, modération |
| Mot de passe | `VARCHAR(255)` + `password_hash` | Sécurité |
| Prix | `DECIMAL(10,2)` | Exactitude monétaire |
| Reset MDP | table `reinitialisation` (jeton, expiration) | Flux « oublié » |

Rôle : stocké en `VARCHAR` sur `utilisateur` (`utilisateur` / `employe` / `administrateur`) plutôt qu’une table `role` séparée — suffisant pour l’ECF, moins de jointures.

## 4. Diagramme de cas d’utilisation

```mermaid
flowchart LR
  Visiteur --> ConsulterMenus
  Visiteur --> VoirFiche
  Visiteur --> Contacter
  Visiteur --> SInscrire
  Client --> SeConnecter
  Client --> Commander
  Client --> SuivreCommande
  Client --> ModifierAnnuler
  Client --> DeposerAvis
  Client --> ExporterDonnees
  Employe --> ListerCommandes
  Employe --> ChangerStatut
  Employe --> ModerAvis
  Admin --> GererEmployes
  Admin --> VoirStats
```

Fichier source : `docs/diagrammes/cas-utilisation.mmd` (à exporter en PNG pour le PDF jury si besoin).

## 5. Diagramme de séquence — passer une commande

```mermaid
sequenceDiagram
  actor Client
  participant Page as commander.php
  participant MySQL
  participant Mongo as MongoDB
  participant Mail as SMTP/Mailpit

  Client->>Page: POST formulaire (+ CSRF)
  Page->>Page: Contrôle rôle + stock + personnes
  Page->>MySQL: BEGIN
  Page->>MySQL: INSERT commande (en attente)
  Page->>MySQL: INSERT historique_statut
  Page->>MySQL: UPDATE menu.stock - 1
  Page->>MySQL: COMMIT
  Page->>Mongo: upsert document commandes
  Page->>Mail: confirmation
  Page-->>Client: Message succès
```

Fichier source : `docs/diagrammes/sequence-commande.mmd`.

## 6. Déploiement

Étapes résumées (détail : `docs/deploiement.md`) :

1. Hébergeur PHP 8.2 + MySQL, HTTPS  
2. Import `schema.sql` + `seed.sql`  
3. `.env` production (`APP_ENV`, `APP_URL`, `DB_*`, `MONGODB_URI`, SMTP)  
4. `composer install --no-dev`, dossier `uploads/` inscriptible  
5. `php bin/sync-mongo.php`  
6. Recette : inscription → commande → mail → stats admin  

## 7. Sécurité et accessibilité

- `docs/securite.md` — PDO, CSRF, hash, rôles, uploads, RGPD  
- `docs/accessibilite.md` — parcours RGAA vérifiés  

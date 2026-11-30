# Gestion de projet — découpage tickets et branches

## Organisation

- **Suivi** : [tableau Trello Vite & Gourmand](https://trello.com/b/6aed087b01e731d85fcc1ae6)
- **Dépôt** : branches `main` (stable) et `develop` (intégration)
- **Convention** : une branche `feature/VG-XX-…` (ou ticket équivalent) par livraison, fusionnée après test

## Découpage en tickets (vue d’ensemble)

| Lot | Tickets | Contenu |
|-----|---------|---------|
| Cadrage | VG-01 → VG-05 | Backlog, règles métier, maquettes, diagrammes |
| Socle | VG-06 → VG-09 | Env, coquille, SQL, Mongo test |
| Comptes | VG-10 → VG-12 | Inscription, connexion / reset, droits |
| Public | VG-13 → VG-17 | Accueil, menus, fiche, contact, mentions/CGV |
| Commande | VG-18 → VG-20 | Tunnel commande, prix, mail |
| Client | VG-21 → VG-24 | Espace, détail, modif/annulation, avis |
| Employé | VG-25 → VG-28 | Liste, statut, modif après contact, modération |
| Admin / data | VG-29 → VG-30 | Employés, sync Mongo, stats / CA |
| Qualité | VG-31 → VG-32 | RGAA, sécurité / RGPD |
| Remise | VG-33 → VG-34 | Déploiement, dossier jury |

Chaque ticket vise une **fonctionnalité testable** (critères d’acceptation type « Étant donné / quand / alors »), pour limiter les branches trop larges et faciliter la démo.

## Branches (extrait réel du dépôt)

Exemples de branches créées puis intégrées :

- `feature/VG-06-environnement` … `feature/VG-13-accueil`
- `feature/VG-15-fiche-menu`, `feature/VG-16-contact`, `feature/VG-17-mentions-cgv`
- `feature/VG-18` → `feature/VG-24` (commande et espace client)
- `feature/VG-23-modifier-annuler` (lot employé / suite)
- Commits récents sur la qualité et la remise : VG-29 à VG-33 (admin, Mongo, stats, RGAA, sécu, déploiement)

`main` et `develop` existent sur le dépôt distant.

## Méthode de travail

1. Ticket Trello → branche `feature/…` depuis `develop`  
2. Développement + test manuel avec les comptes de démo  
3. Commit message préfixé par le numéro de ticket  
4. Fusion vers `develop`, puis `main` pour une version « remise »

## Livrables dossier

| Fichier | Rôle |
|---------|------|
| `docs/manuel.html` | Manuel utilisateur (imprimer en PDF) |
| `docs/charte.html` | Charte graphique (imprimer en PDF) |
| `docs/technique.md` | Stack, modèle, diagrammes, déploiement |
| `docs/gestion-projet.md` | Ce document |
| `docs/securite.md` / `accessibilite.md` / `deploiement.md` | Annexes |

**À faire avant la soutenance** : ouvrir `manuel.html` et `charte.html` dans le navigateur → Imprimer → « Enregistrer au format PDF » vers `docs/manuel.pdf` et `docs/charte.pdf`. Joindre 3 maquettes desktop + 3 mobile dans la charte (exports Figma / captures).

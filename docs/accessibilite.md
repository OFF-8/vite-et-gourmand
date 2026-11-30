# Accessibilité (RGAA) — parcours vérifiés

Couleurs des contenus courants :
- texte `#1F1A17` sur fond `#F7F3EB`
- texte blanc sur `#8C2F39` (header, footer, boutons)

Focus clavier : contour visible (`:focus-visible`). Lien d’évitement « Aller au contenu » vers `#contenu`.

## 1. Accueil (`index.php`)

- Un seul `h1` (« Vite & Gourmand »)
- Navigation au clavier dans l’ordre visuel
- Sections équipe / avis avec titres `h2` / `h3`
- Résultat : OK

## 2. Liste des menus (`menus.php`)

- Un seul `h1` (« Nos menus »)
- Chaque filtre a un `label` lié (`for` / `id`)
- Cartes avec `h2` pour le titre du menu
- Résultat : OK

## 3. Fiche menu (`fiche-menu.php`)

- Un seul `h1` (titre du menu)
- Galerie : chaque image a un `alt` identique à la `figcaption` (légende)
- Résultat : OK

## 4. Commande (`commander.php`)

- Un seul `h1`
- Labels liés à tous les champs
- Erreur « nombre de personnes » affichée à côté du champ avec `aria-invalid` et `aria-describedby`
- Résultat : OK

Vérification effectuée au clavier (Tab / Shift+Tab / Entrée), sans souris, sur les quatre pages.

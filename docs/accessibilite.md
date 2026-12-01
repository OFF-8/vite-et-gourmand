# Accessibilité (RGAA)

J'ai surtout travaillé les parcours visiteur / client : accueil, liste des menus, fiche menu, page commander.

## Ce que j'ai corrigé

- couleurs : texte `#1F1A17` sur fond `#F7F3EB`, blanc sur `#8C2F39` pour le bandeau / boutons
- un seul `h1` par page sur ces parcours
- labels reliés aux champs (`for` / `id`)
- focus clavier visible
- lien « Aller au contenu »
- sur la commande : si le nombre de personnes est trop bas, l'erreur est à côté du champ avec `aria-invalid`
- images de la galerie : `alt` = même texte que la légende sous l'image

## Comment j'ai vérifié

Au clavier (Tab), sans souris, sur les 4 pages.
Menu responsive : bouton Menu avec `aria-expanded`.

Ce n'est pas un audit RGAA complet de tout le site, mais les parcours demandés sont couverts.

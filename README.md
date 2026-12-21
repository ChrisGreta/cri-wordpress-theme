# Thème WordPress du CRI

Thème classique en PHP pour le nouveau site WordPress (new.conseil-recherche-innovation.net), qui remplace le site Drupal 7 conseil-recherche-innovation.net.

## Parti pris

- **Gabarits PHP classiques** : le squelette des pages reste dans le thème (header.php, footer.php, single-*.php, archive-*.php, search.php, 404.php), versionné ici. Pas de thème par blocs : l'éditeur sert à rédiger le contenu, pas à décider de la mise en page.
- **Héritage d'Ipsum** (thème WordPress.org, GPLv2) pour le système de design : échelle typographique fluide, échelle d'espacement, tons neutres, base accessible et responsive sans bibliothèque externe.
- **theme.json** pour les préréglages (palette, tailles de police, espacements), et réglages d'apparence dans le personnaliseur (couleur d'accent, options d'affichage) pour garder des facilités d'apparence sans lâcher le rendu.
- **Champs ACF** pour les données métier de chaque type de contenu, avec des gabarits dédiés.

## Contenu attendu (provisoire, à confirmer avec le dump Drupal 7)

- Types de contenu : article, projet, actualité, création, page.
- Taxonomies : thème, co-financement.
- Fichiers joints sur les créations et les actualités.

## Déploiement

o2switch : clone du dépôt dans `wp-content/themes/cri-wordpress-theme`, mis à jour par une tâche cron `git pull --ff-only` toutes les cinq minutes, journal dans le dossier `deploy` du site.

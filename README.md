# Thème CRI — Conseil Recherche Innovation

Thème WordPress **classique PHP** (non bloc) pour le site https://new.conseil-recherche-innovation.net/, migré depuis Drupal 7. Le design system est hérité du thème Ipsum : typographie fluide, échelle d'espacement, tons neutres, complété par une palette CRI × Greta Auvergne.

Version courante : **1.7.55** — voir CHANGELOG.md.

Le pied de page comporte une section « Navigation utile » en trois colonnes verticales : le menu ou les liens du site et « Accès rapide » à gauche, « Ailleurs sur le net... » au centre, et « Par thèmes » à droite (10 thèmes tirés aléatoirement à chaque affichage). Deux zones de widgets dans Apparence > Widgets — « Pied de page — Accès rapide » et « Pied de page — Par thèmes » — permettent de les personnaliser ; les liens suivent automatiquement les archives, les pages importées et le flux RSS. Le logo République française / Greta Auvergne, Agence 43 est affiché sur fond blanc dans le pied de page. Les articles sans image à la une reprennent automatiquement l’image à la une de leur projet lié. Les outils d’accessibilité s’ouvrent depuis un bouton flottant à l’icône fauteuil roulant, avec fermeture par Échap, bouton dédié ou clic extérieur. Un bandeau met en avant les productions pédagogiques du Greta Auvergne — Agence 43 sous « Outils et créations » sur l’accueil et en tête des résultats de recherche.

Sur la fiche d’un projet, la section « Ces projets pourraient vous intéresser également » présente quatre cartes de projets tirées aléatoirement parmi ceux qui partagent au moins un thème avec le projet consulté, à l’exclusion du projet courant. L’ancien bloc latéral « Projets » est supprimé. Le bouton « Site web » est agrandi et précédé d’une icône de lien externe ; il s’ouvre dans un nouvel onglet avec une mention pour les lecteurs d’écran. Sur les cartes de partenaires, le titre est aligné sur la ligne du drapeau et l’étiquette d’année ou de période de participation est placée juste en dessous.

## Logo et icône

Le logo complet est livré dans `assets/images/cri-logo.png` (fond transparent) et s’affiche par défaut dans l’en-tête si aucun logo personnalisé n’est choisi. Sur mobile (largeur inférieure ou égale à 860 px), l’en-tête passe en colonne : le logo est centré et agrandi, le menu principal s’affiche verticalement avec des cibles tactiles pleine largeur, et le logo ne peut plus être glissé ni ouvert par appui long, ce qui empêche l’affichage de son chemin. La variante sans texte est déclinée en icône `assets/images/cri-icon-64.png` pour le favicon, avec les tailles 180 et 512 px ; le thème les utilise automatiquement si aucun site icon WordPress n’est défini. Le logo sert aussi d’image de partage par défaut en SEO.

## Bannière et parallaxe

La bannière d’accueil associe le texte de présentation à l’illustration `assets/images/accueil-illustration.jpg` (déclinée en WebP 800, 1200 et 1600 px). Le titre s’affiche sur une seule ligne sur écran large et quatre icônes SVG illustrent les axes réflexion (cerveau), création (crayon), innovation (ampoule) et éducation (cahier). Un script local, chargé uniquement sur la page d’accueil, applique un léger parallaxe au visuel ; il est désactivé automatiquement si le visiteur demande de réduire les animations.

## Carte des partenaires

La page Partenaires présente la section « Nos partenaires en Europe » avant l’annuaire. Sa carte est un SVG statique `assets/images/carte-partenaires.svg` généré hors ligne avec D3.js 7.9 et le jeu GeoJSON Natural Earth 1:110m, puis intégré directement au thème sans JavaScript côté visiteur. La carte est cadrée sur l’Europe, du Portugal à la Turquie et de la Scandinavie à la Méditerranée ; les pays sont colorés par nombre de partenaires et la répartition détaillée par pays, États-Unis compris, est proposée dans un bloc dépliable accessible.

## Page Contact et formulaire sécurisé

La page Contact utilise le gabarit `page-contact.php` (repéré par le slug `contact` ou le nid Drupal 76). Elle affiche le courriel `cri@greta-auvergne.fr` et l’adresse du CRI au Lycée Lafayette, 21 boulevard Robert Schuman, 63000 Clermont-Ferrand, avec un formulaire de contact intégré au thème, sans extension. Le traitement dans `inc/contact-form.php` vérifie un jeton WordPress, un piège à robots, limite les envois à trois par quart d’heure et par adresse IP, assainit et valide les champs, exige le consentement, puis envoie le message par `wp_mail` vers `cri@greta-auvergne.fr` avec une adresse de réponse vers l’expéditeur. Aucune donnée n’est enregistrée sur le site. L’adresse destinataire peut être modifiée par le filtre `cri_contact_recipient`.

## Palette et design

La palette est inspirée du nouveau logo CRI et déclarée dans `theme.json` puis reprise dans `assets/css/main.css` : bleu profond `#067BA8` (décliné du bleu `#0098D7` du logo pour garantir le contraste), bleu ciel `#7FD3F2`, orange CRI `#E76400`, bordeaux CRI `#8C1829`, bordeaux nuit `#5C1325` et fond ivoire `#FAF6F3`, avec leurs déclinaisons profondes et voilées. Le bandeau supérieur, le hero, les cartes par type, les boutons d’action et le pied de page combinent ces couleurs.

Dans Apparence > Personnaliser > « Palette CRI — logo (6 couleurs) », les six couleurs de base sont modifiables ; les nuances profondes, voilées, le sable et la bordure sont recalculés automatiquement en CSS. Le même panneau comporte une section « En-tête et pied de page » pour le logo, le titre, l’accroche, le bouton facultatif, le texte, l’adresse, le courriel, le téléphone, les liens, les réseaux et le copyright. Les menus sont dynamiques dans Apparence > Menus : **Menu principal** dans l’en-tête, **Menu pied de page** et **Ailleurs sur le net...** dans le pied de page. Deux menus par défaut sont créés une seule fois si ils n’existent pas. Le pied de page affiche aussi une année 2027 par défaut et une ligne de crédits modifiable.

## Prérequis

- WordPress 6.4+ (testé jusqu'à 6.8), PHP 8.1+.
- Extension PHP DOM pour le nettoyage HTML de l'import (activée par défaut sur o2switch).
- Advanced Custom Fields (gratuit ou pro) conseillé pour éditer confortablement les types, taxonomies et champs ; ils sont synchronisés par Local JSON dans `acf-json/`. Sans ACF, le repli PHP du thème et l’import continuent de fonctionner avec des métadonnées.
- SEOPress (gratuit ou Pro) conseillé pour gérer titres, métas, Open Graph, X, sitemap XML et données structurées. Le thème prépare les métadonnées natives _seopress_* même avant l'installation du plugin et assure un affichage de repli.
- WP-CLI facultatif : l'outil d'import existe aussi dans l'administration.

## Installation et déploiement

Le dépôt GitHub ChrisGreta/cri-wordpress-theme est cloné dans wp-content/themes/cri-wordpress-theme sur o2switch. Un cron toutes les 5 minutes exécute git pull --ff-only et journalise dans /home/dstj2742/deploy-cri.log. Ne jamais modifier ces fichiers depuis l'éditeur WordPress : toute évolution passe par le dépôt.

## Activation

Apparence > Thèmes > « CRI — Conseil Recherche Innovation » > Activer. À l'activation, le thème crée la table de correspondance de l'import et enregistre les permaliens ; ouvrir Réglages > Permaliens une fois si les archives renvoient une 404.

## Modèle de contenu

Le type **Collaborateur** dispose de ses fichiers ACF synchronisables (`post_type_collaborateur.json` et `group_cri_collaborateur.json`) et regroupe les six portraits de l’équipe, accessibles individuellement sous `/collaborateurs/<slug>/`. Chaque vignette du trombinoscope reprend l’image à la une (repli sur les initiales si absente), le nom et une description courte. Les pages Drupal correspondantes sont classées automatiquement à l’import et leurs anciennes URL, y compris les anciennes URL racine WordPress, sont redirigées en 301. Le trombinoscope n’a plus d’archive publique : il s’affiche dans une page avec le shortcode `[cri_trombi]` (attributs facultatifs `nombre`, `slugs`, `niveau`, `classe`), utilisé sur la page du laboratoire. Trois collaborateurs peuvent être choisis avec le bouton « Mettre en avant » dans la liste ou la fiche collaborateur ; la page d’accueil affiche jusqu’à trois portraits. La fiche collaborateur présente le contenu sur deux tiers à gauche et la photo sur un tiers à droite.

| Type | Slug WordPress | Préfixe URL | Taxonomies |
|---|---|---|---|
| Article | article | /articles/ | thème |
| Projet | projet | /projets/ | thème, co-financement |
| Création | creation | /outils/ | thème, type de création |
| Partenaire | partenaire | /partenaires/ | pays, nature, langue |
| Page | page | racine | — |

Le type Drupal « invention » devient « creation ». Le type Drupal « actualite » est fusionné dans « article » : les actualités importées deviennent automatiquement des articles, les anciennes URL `/actus/<slug>` redirigent en 301 vers `/articles/<slug>` et l’ancienne archive `/actus` vers `/articles`. Le type natif « Posts » de WordPress, inutilisé, est masqué dans l’administration pour laisser un seul menu « Articles ».

Dans l’éditeur de blocs, le panneau latéral **Site actuel** propose le lien vers la fiche correspondante sur l’ancien site Drupal afin de comparer avant et après migration.

Les archives /articles/, /projets/ et /outils/ proposent des filtres GET cumulables, dans le même style que l’annuaire des partenaires : thématique (taxonomie theme) pour les trois, co-financement pour les projets, type de création pour les outils, plus une recherche par mot-clé. Les paramètres sont `f_theme`, `f_cofinancement`, `f_type_creation` et `recherche`. La sélection est conservée dans la pagination et un lien Réinitialiser efface les critères.

## Champs ACF

- Tous types : description_courte (chapo, aussi copié dans l'extrait), logo en image mise en avant.
- Projet : logo_explicite (logo_explicite / logo_nonexplicite / logo_absent), statut (en_cours / termine), periode, site_web, credit, partenaires (relation vers Partenaire), fichiers (répéteur : fichier + description).
- Création : credit, site_web, projet_lie (relation vers Projet), fichiers.
- Article : date_actu et date_fin (dates d’article ou d’événement), credit, site_web, projet_lie, fichiers.
- Partenaire : description, account, contact-name, function, contact_mail, website, facebook_page, flag-svg ; pays, nature et langue en taxonomies.

Les types de publication, taxonomies et groupes de champs sont versionnés en Local JSON dans `acf-json/` : `post_type_*.json`, `taxonomy_*.json` et `group_cri_*.json`. ACF charge ces fichiers automatiquement et les réenregistre à chaque synchronisation ou modification depuis son interface (filtres `acf/settings/load_json` et `acf/settings/save_json` dans `inc/acf-fields.php`). Le PHP reste un repli si les JSON ne sont pas chargés. Les clés de champs existantes sont conservées.

Sur les fiches, le répéteur `fichiers` est restitué en boutons de téléchargement avec icône SVG selon le format du fichier (ZIP, PDF, ODT, DOCX, XLSX, PPTX, images, audio, vidéo, etc.), le nom du fichier, son format et sa taille. La lecture utilise le champ ACF formaté et, à défaut, les métadonnées indexées du répéteur.

## Annuaire des partenaires et API

La page /partenaires/ liste les partenaires classés par année de participation la plus récente, puis par ordre alphabétique, avec filtres GET pays, nature, année (slug, code pays ISO ou année) et recherche libre par le paramètre `recherche` (les anciennes URL utilisant `s` sont redirigées vers l’annuaire). Chaque carte et chaque fiche affichent la période de participation sous la forme `2019-2028` : année de début la plus ancienne (`_cri_partner_start_year`) et année de fin la plus récente (`_cri_partner_end_year`) parmi les projets liés. Ces deux bornes sont recalculées à l’import, à l’enregistrement d’un projet et à la mise à jour du thème ; le filtre par année retient les partenaires dont la période englobe l’année choisie. Les partenaires sans projet sont placés en fin de liste. Chaque carte affiche un petit drapeau SVG en haut à droite, sans nom de pays : le champ ACF « Drapeau (SVG) » (flag-svg) est prioritaire, avec le drapeau local du pays (paquet flag-icons, aucun appel externe) en repli lorsqu’il est vide. Le pays est renseigné par import/partner-profiles.json : codes pays de l’ancienne liste Drupal et repli sur le ccTLD du site officiel. Une migration automatique à la mise à jour du thème crée les termes et rattache les fiches existantes sans écraser un pays déjà saisi. Le filtre Nature n’est affiché que si la taxonomie contient des termes.

Le même fichier contient une présentation très courte en français pour 180 partenaires dont le site officiel a pu être lu. Elle est enregistrée dans description_courte à l’import et sur les fiches existantes si ce champ est vide, afin de respecter les corrections manuelles.

Ces profils ne viennent pas du dump SQL et ne sont donc pas supprimés avec les contenus : ils restent dans le thème. Après une purge, un import recrée les partenaires et réapplique automatiquement pays et descriptions. Le bouton « Recharger les profils des partenaires », dans Apparence > Guide & import CRI, permet aussi de les réappliquer à tout moment aux fiches présentes.

API publique en lecture :

- GET /wp-json/cri/v1/partenaires — paramètres pays, nature, search, page, per_page (max 100).
- GET /wp-json/cri/v1/partenaires/{slug}.

Chaque fiche renvoie id, title, slug, url, logo, site_web, description, excerpt, pays, nature, projets liés et flag_code.

## Drapeaux

Paquet local flag-icons (https://flagicons.lipis.dev/, licence MIT), 278 drapeaux 4x3 embarqués dans inc/flags-pack.php. Helper PHP cri_flag_svg('fr'), détection depuis un terme pays avec cri_country_code_from_term(), shortcode [drapeau pays="fr"]. Aucune requête vers un CDN.

## Import Drupal 7 réversible

L’écran Apparence > Guide & import CRI propose **Purger les contenus (hors médias)** : l’action supprime les posts, partenaires, termes et correspondances du lot `drupal7` pour reprendre l’import depuis zéro, tout en conservant les médias, leurs correspondances et les taxonomies médias. Équivalent WP-CLI : `wp cri-import purge-content`.

Accès : Apparence > Guide & import CRI (ou Outils). Le guide affiche ce README et le journal des versions.

1. Activer le thème.
2. Installer et activer SEOPress (recommandé) : l’import remplira ses champs natifs ; sinon les métadonnées sont tout de même préparées pour une activation ultérieure.
3. Déposer le dossier des médias à la racine du site : /home/dstj2742/new.conseil-recherche-innovation.net/cri-import-media/ en conservant l'arborescence public/... (ex. public/projets/logos/logo.png). Le dossier est protégé par .htaccess et à supprimer après import.
4. Cliquer « Lancer l'import » ou exécuter wp cri-import run. Les métadonnées SEO sont générées dans la foulée. À la fin, l’écran affiche un résumé par type de contenu (pages, articles, projets, créations, collaborateurs, partenaires) et pour les médias, avec le détail technique repliable.

La carte import/cri-media-map.json recense 627 fichiers publics et aequus : chaque entrée donne l'ancien nom (éventuellement mojibake), l'ancien chemin relatif, le fid, le type MIME, la taille et le nouveau chemin ASCII sans accent, espace ni parenthèse. L'importeur retrouve le fichier source sous son nom correct, sous sa variante mojibake ou sous une variante Unicode, puis le copie dans wp-content/uploads/cri-import/ avec le nom assaini. Les collisions sont résolues par suffixe de fid (ex. logo-714.png). Les liens src et href internes vers /sites/default/files/ sont réécrits vers les nouveaux attachments.

L'import lit le paquet complet import/cri-content.json reconstruit depuis le dump fourni (411 nœuds : 260 articles — 177 articles, 74 actualités et 9 contenus Aequus/JEM —, 84 projets, 52 créations dont 10 brouillons, et 15 pages éditoriales dont 6 collaborateurs). Les pages système Drupal, doublons de la page d’accueil et alias de sections `/projets`, `/partenaires` et `/` sont exclus et redirigés. Chaque objet créé porte la méta _cri_import_batch (défaut drupal7) et une ligne de la table wp_cri_import_map (nid → post_id, fid → attachment_id, terme → term_id). Relancer met à jour au lieu de dupliquer. Le HTML d'origine est conservé dans _cri_original_html.

Annulation : wp cri-import rollback --batch=drupal7 ou le bouton « Annuler l'import » supprime posts, médias et termes créés par le lot. Faire une sauvegarde de la base avant tout import.

Commandes WP-CLI :

- wp cri-import status
- wp cri-import run [--batch=drupal7] [--dry-run] [--skip-media]
- wp cri-import media [--source=/chemin] [--all] [--dry-run]
- wp cri-import rollback --batch=drupal7
- wp cri-import seo [--batch=drupal7]

Par défaut l'import média parcourt les 627 entrées de la carte. L'option --all ajoute les fichiers supplémentaires trouvés sur le disque et les nettoie à la volée. Si une version antérieure du thème a déjà importé des médias sous leurs anciens noms, utiliser « Annuler l’import » puis relancer l'import pour appliquer les nouveaux chemins.

Limites connues du dump : 23 logos et 26 documents référencés par des fid absents de file_managed ne peuvent pas être rapprochés automatiquement ; les fichiers de la carte absents du dossier média sont signalés dans le rapport et ignorés. Les 33 partenaires distincts cités dans 7 projets sont créés et reliés aux projets ; pays et nature restent à renseigner.

## Structure

- style.css, theme.json, functions.php, header.php, footer.php
- front-page.php, page.php, single.php, single-projet.php, single-creation.php, single-article.php, single-partenaire.php
- archive.php, archive-projet.php, archive-creation.php, archive-article.php, archive-partenaire.php, search.php, 404.php
- template-parts/card.php, template-parts/content-single.php
- inc/post-types.php, inc/acf-fields.php, inc/theme-options.php, inc/site-pages.php, inc/media-library.php, inc/seo.php, inc/rest.php, inc/flags.php, inc/flags-pack.php, inc/importer.php
- acf-json/post_type_*.json, acf-json/taxonomy_*.json, acf-json/group_cri_*.json
- import/cri-content.json, import/cri-media-map.json, import/redirections-301.csv, import/plan-redirections-301.csv
- assets/css/main.css, assets/css/flags.css

## Médiathèque et Media Library Assistant

Les médias restent rangés dans wp-content/uploads/cri-import/ selon l'arborescence Drupal, sans déplacement de fichiers. Cinq taxonomies sont attachées aux médias et exploitées par Media Library Assistant (MLA) :

- **Projet média** (hiérarchique) : les projets sont rangés sous leur quinquennat de début — 2001-2005, 2006-2010, 2011-2015, 2016-2020, 2021-2025, 2026-2030, etc. Un média rattaché à un projet hérite du terme du projet via logo, fichier ou relation projet lié.
- **Période quinquennale** : calculée pour chaque fichier depuis l'année du document (segment de chemin, nom de fichier ou date Drupal).
- **Année** : année exacte de 2001 à l'année courante.
- **Format** : PDF, Image, Audio, Vidéo, Document, Archive, Autre.
- **Banque d’images libres** : Pixabay, Unsplash, Pexels, Wikimedia Commons, StockSnap, Burst, Kaboompics, Autre banque libre. Cette taxonomie qualifie les visuels libres ajoutés à la mise en page ; les crédits et licences sont à consigner dans la légende ou la description du média. Aucune image libre n’est encore embarquée dans le thème.

À l'activation de la version 1.2.0 ou à la première visite d'administration, les 627 médias déjà importés sont réindexés automatiquement. Le bouton « Réindexer les taxonomies des médias » permet de relancer l'opération. Si Media Library Assistant est actif, ses options de taxonomie sont configurées automatiquement : colonnes, édition en masse, recherche de termes et filtre de liste sur Projet média. La médiathèque native propose aussi cinq filtres combinables (Projet, Période, Année, Format, Banque d’images libres) et les colonnes correspondantes. Aucune URL de fichier n'est modifiée : le plan de redirections reste inchangé.

## SEO, SEOPress et enrichissement des métadonnées

Le thème écrit les métadonnées directement dans les clés natives de SEOPress, tout en restant lisible et modifiable dans l’administration du plugin :

- `_seopress_titles_title` et `_seopress_titles_desc` : titre et meta description ;
- `_seopress_social_fb_title`, `_seopress_social_fb_desc`, `_seopress_social_fb_img` et dimensions/pièce jointe : Open Graph ;
- `_seopress_social_twitter_title`, `_seopress_social_twitter_desc`, `_seopress_social_twitter_img` : carte X/Twitter ;
- `_seopress_analysis_target_kw` : mots-clés de travail pour l’analyse de contenu.

À chaque import, `cri_seo_sync_all()` traite les 411 contenus, les partenaires créés et les termes des taxonomies thème, cofinancement, type de création, pays, nature et langue. Les titres suivent `Titre — Type | CRI` lorsque la longueur le permet (sinon `Titre | CRI`, puis le titre seul). Les descriptions reprennent la description courte importée, puis l’extrait ou le contenu nettoyé, avec une phrase de repli par type. L’image de partage est l’image mise en avant ; le logo personnalisé ou l’icône du site sert d’image par défaut.

Les valeurs générées sont mémorisées dans `_cri_seo_generated`. Si une valeur est modifiée à la main dans SEOPress, elle diffère de cet instantané : le thème la conserve et ne la réécrit plus. Le bouton « Régénérer les métadonnées SEO » (ou `wp cri-import seo`) complète uniquement les champs vides ou encore automatiques. L’ancien réglage Drupal est repris pour l’accueil : titre de marque et description historique « Le CRI (Conseil, Recherche, Innovation) est le laboratoire pédagogique du Greta du Velay spécialisé en ingénierie de formation. ».

Après l’import, dans SEOPress : terminer l’assistant, vérifier que titres/métas, Open Graph, X et sitemap XML sont activés, puis renseigner l’identité Organisation (nom, logo, réseaux) pour les données structurées. Le thème ne modifie pas les réglages globaux du plugin. Si SEOPress n’est pas encore actif, le thème affiche lui-même les balises meta description, Open Graph et X de base à partir des mêmes métadonnées.

## Redirections 301

Le dossier import/ contient deux fichiers versionnés avec le thème :

- redirections-301.csv — 1 430 règles prêtes à importer dans le plugin Redirection (format source,target,regex,code,type,hits,title,status) : contenus, pages, taxonomies et médias Drupal. Toutes les anciennes URL des articles, projets, créations et pages importés sont redirigées vers leur nouvelle URL WordPress (ou l’archive pour les créations brouillons) ; les anciennes URL racine des six collaborateurs redirigent vers `/collaborateurs/<slug>/` et l’ancienne archive `/collaborateurs` vers la page du laboratoire.
- plan-redirections-301.csv — audit complet de 1 600 lignes (ancienne URL, nouvelle URL, code, type de contenu, statut de la source, identifiant, motif).

Depuis WordPress, ouvrir Apparence > Guide & import CRI puis cliquer « Télécharger les redirections 301 (CSV) » (ou « Télécharger l’audit complet (CSV) »). Les téléchargements passent par admin-post.php, exigent la capacité manage_options et un nonce. Le même CSV reste accessible dans le dépôt GitHub.

Les cibles pointent vers https://new.conseil-recherche-innovation.net ; les sources sont des chemins relatifs. Les pages absentes ou hors périmètre sont dirigées vers l’accueil, le contact ou l’archive pertinente ; les liens vers d’anciens projets absents pointent vers l’archive Projets.

Pour les médias, chaque ancienne URL /sites/default/files/<ancien chemin> est encodée (espaces en %20, accents UTF-8 en hexadécimal minuscule, parenthèses conservées), par exemple /sites/default/files/public/In%20Diversity%20Lettre%20n%c2%b02%20Nov.%202011%20(FR).pdf, et redirigée vers /wp-content/uploads/cri-import/<nouveau chemin ASCII>. Le plan doit être mis à jour et commité à chaque évolution du thème ou de l’import. Si Search Console signale des variantes d’encodage ou des paramètres de requête non couverts, ajouter les règles regex correspondantes.

## Accessibilité

Le thème vise le niveau RGAA 4.1 AA / WCAG 2.1 AA : lien d’évitement vers le contenu principal, points de repère HTML5 nommés, un seul `h1` par page, hiérarchie de titres continue, focus visible à contraste élevé, menus et sous-menus utilisables au clavier, formulaires étiquetés, messages de résultats annoncés, cibles tactiles d’au moins 24 px et respect de `prefers-reduced-motion`, `prefers-contrast:more` et `forced-colors`. Une barre d’accessibilité en haut de page propose aussi d’agrandir ou réduire le texte (90 % à 140 %), d’activer un contraste élevé, de souligner les liens et de réduire les animations ; les choix sont mémorisés dans le navigateur. Les images importées conservent leur texte alternatif Drupal ; il reste à vérifier les contenus éditoriaux et à publier la déclaration d’accessibilité du site.

## Vérifier Liens 🖇️

Chaque type de contenu (pages, articles, projets, outils et créations, partenaires, collaborateurs) dispose dans son sous-menu d’administration de « Vérifier Liens 🖇️ ». L’écran analyse les liens des contenus et les champs de site web (site web, site web du projet, page Facebook) : il signale les liens cassés ou invalides en rouge, les redirections en orange, les liens valides en vert, et permet de filtrer les contenus (tous, à vérifier, délais dépassés, redirections, corrigés, non vérifiés, valides, sans lien) puis de lancer l’analyse d’un contenu ou des contenus à contrôler du type ; la revérification de lot exclut les contenus sans lien, valides et déjà corrigés. Une colonne « Liens » indique le statut dans chaque liste d’administration ; toute modification du contenu réinitialise son contrôle. Une redirection HTTP 301 vers la même adresse en HTTPS (même hôte, même chemin et même requête) entraîne la réécriture automatique de l’URL en HTTPS dans le contenu ou le champ « Site web ». Le bouton « Corriger les liens » (par contenu ou par type de contenu) et la fonction PHP `cri_link_checker_fix_all()` enchaînent le remplacement des liens redirigés vers une page valide et la récupération des anciens fichiers Drupal (`/sites/default/files/…`). Le vérificateur cherche un média déjà importé, sinon le fichier dans les dossiers locaux copiés par FTP à la racine (`cri-import-media`, `files`, `files/public`, `public`, `sites/default/files`, variantes mojibake et Unicode comprises), puis en secours sur l’ancien site. Le fichier est copié dans `wp-content/uploads/cri-import/`, ajouté à la médiathèque avec ses métadonnées d’import (Word, ODT, PDF, tableurs, images, archives, audio…), puis le lien est remplacé et le contenu révisionné. Après traitement, le contenu passe au statut « Corrigé » ; si des erreurs persistent, il reste « À vérifier ». Les contenus déjà marqués « Corrigé » sont ignorés par une nouvelle passe de correction ; un appel explicite avec `$force = true` permet de forcer une reprise. Lorsque le domaine d’un lien externe est introuvable ou expiré, la correction remplace la balise `<a>` par un encart grisé « Lien obsolète », sans `href`, avec l’explication affichée au survol ; le même état est conservé pour les champs de site web et de page Facebook, rendus sous forme d’encart. Un délai de réponse dépassé (cURL 28) n’est plus assimilé à un lien cassé : le vérificateur relance une fois la requête avec un délai porté à 20 secondes, puis classe le lien en « Délai dépassé » s’il ne répond toujours pas ; les anciens résultats concernés sont reclassés automatiquement et revérifiés en arrière-plan. Lorsqu’un lien aboutit à une page 404, le vérificateur teste la racine du site d’origine (schéma, hôte et port, avec « / ») : si elle répond correctement, la correction remplace l’adresse du lien ou du champ de site web par cette racine. L’erreur « Bad hostname » est assimilée à un domaine introuvable ou expiré et le lien est converti en encart grisé « Lien obsolète » lors de la correction. Chaque URL peut être validée ou invalidée manuellement depuis la liste ou le détail : « Valider » ouvre une boîte permettant de conserver l’URL ou de saisir une URL de remplacement ; l’ancienne adresse est remplacée dans le contenu et les champs, la nouvelle est mémorisée comme validée manuellement et conservée lors des revérifications. Un filtre « ✋ Validés manuellement » regroupe les contenus concernés. « Invalider » convertit immédiatement le lien en encart grisé obsolète et l’enregistre comme correction. La page d’accueil présente aussi un appel à l’action « Le laboratoire pédagogique du Greta du Velay » renvoyant vers la page de présentation du CRI, suivi de trois portraits de collaborateurs. Un tableau de bord dédié, « Liens corrigés » dans le menu d’administration, présente la vue globale : nombre de liens en erreur au départ, corrections effectuées, reste à vérifier, taux de correction, redirections 301/HTTPS, erreurs 404 remplacées par la racine, liens grisés (obsolètes) et médias Drupal récupérés, avec un filtre par type de contenu ou pour tous les contenus. Depuis cet écran uniquement, les boutons d’export Excel téléchargent un classeur `.xlsx` des corrections enregistrées : une feuille « Corrections » détaille le type de contenu, l’identifiant et le titre du contenu, son statut, la date, l’URL en erreur, le diagnostic initial, l’action corrective, la nouvelle URL et la source du lien ; une feuille « Synthèse par type » compte les corrections, les contenus concernés, les médias Drupal, les redirections, les liens obsolètes et les autres corrections.

# Journal des versions — thème CRI

## 1.7.63 — 22 décembre 2026

- Projets : lorsqu’une URL `site_web_projet` existe, elle est désormais toujours retenue comme site officiel, même si `site_web` contient un autre lien non social (Oculus, Play Store, formulaire ou ressource). Ce lien secondaire est conservé dans le nouveau champ « Lien du livrable » (`lien_livrable`).
- ViRTI : le bouton « Site web » pointe vers `https://virtual.reality.for.inmates.training/` et le lien Oculus est conservé comme lien du livrable.
- API projets : exposition de `lien_livrable`.

## 1.7.62 — 22 décembre 2026

- Projets : ajout des champs ACF « Page LinkedIn » et « Chaîne YouTube », détectés aussi à l’import lorsqu’une URL sociale figure dans `site_web`.
- Fiche projet : les réseaux sociaux sont affichés en icônes seules (Facebook, LinkedIn, YouTube), accessibles au clavier et au lecteur d’écran ; aucune icône si le lien est signalé obsolète.
- Site web obsolète : le bouton reste grisé sans lien et son infobulle indique l’URL d’origine conservée par le vérificateur.

## 1.7.61 — 22 décembre 2026

- Projets : ajout du champ ACF « Page Facebook » à côté du « Site web ». L’import distingue désormais le site officiel de la page Facebook lorsque les données Drupal contiennent les deux, et reporte une fois les URLs des projets déjà importés.
- Fiche projet : la page Facebook, lorsqu’elle existe, s’affiche avec un bouton et un logo Facebook accessibles.
- API projets : exposition du champ `facebook_page`.

## 1.7.60 — 22 décembre 2026

- Projets : le champ ACF « Site web » reprend désormais l’URL stockée dans la méta historique `website` lorsqu’il est vide, afin que les sites importés de Drupal réapparaissent dans l’édition. Lors de l’enregistrement, la méta `website` est mise à jour pour garder l’affichage public et l’API cohérents.
- Import : les URL des projets sont enregistrées dans `site_web` et `website`.

## 1.7.59 — 22 décembre 2026

- Administration des projets : ajout d’un filtre « Hébergés par le CRI / Non hébergés par le CRI » dans la liste des projets du backoffice, fondé sur le champ ACF `heberge_cri`. Aucun changement sur les archives publiques.

## 1.7.58 — 22 décembre 2026

- API projets : ajout du paramètre `include_private=1`, réservé aux utilisateurs WordPress authentifiés disposant de la capacité `edit_posts`, pour renvoyer aussi les projets privés, brouillons, en attente ou planifiés. Le statut WordPress est exposé dans le champ `post_status`.
- Décodage des entités HTML dans les titres, descriptions et extraits renvoyés par l’API.

## 1.7.57 — 22 décembre 2026

- Projets hébergés par le CRI : ajout d’un petit badge avec le symbole CRI sur les cartes des projets cochés « Site hébergé par le CRI » et dans le panneau latéral de leur fiche. Une infobulle « Hébergé par le CRI » apparaît au survol et au focus clavier.

## 1.7.56 — 22 décembre 2026

- Projets : nouvelle case à cocher « Site hébergé par le CRI » dans le groupe de champs ACF du projet (JSON Local et repli PHP), pour identifier les sites gérés en interne.
- API REST : nouveaux champs `siteweb`, `site_web` et `heberge_cri` sur `/wp/v2/projet`, et nouvelle route publique `/wp-json/cri/v1/projets` (liste structurée, filtres `search` et `heberge_cri`).

## 1.7.55 — 22 décembre 2026

- Cartes de partenaires : le titre passe sur la ligne du drapeau, à la même hauteur que celui-ci, et l’étiquette d’année ou de période de participation est placée juste en dessous. Le changement s’applique aux partenaires affichés sur les fiches projet comme dans l’annuaire.

## 1.7.54 — 22 décembre 2026

- Fiche projet : suppression du bloc latéral « Projets ». La section « Ces projets pourraient vous intéresser également » affiche désormais quatre cartes de projets choisies aléatoirement parmi ceux qui partagent au moins un thème avec le projet consulté, à l’exclusion du projet courant.
- Fiche projet : grille responsive des suggestions, à quatre colonnes sur ordinateur (trois sous 1100 px, deux sous 860 px, une sous 560 px), séparée du contenu précédent.
- Bouton « Site web » des fiches : agrandi, précédé d’une icône de lien externe et ouvert dans un nouvel onglet avec une mention pour les lecteurs d’écran.

## 1.7.53 — 22 décembre 2026

- Vérificateur de liens : lors de la validation manuelle, une boîte permet de saisir une URL de remplacement facultative. L’ancienne URL est remplacée dans le contenu et les champs, la nouvelle est enregistrée comme validée manuellement et le détail conserve l’ancienne adresse pour l’audit.
- Vérificateur de liens : nouveau statut et filtre « ✋ Validés manuellement », avec compteur dédié, badge dans les listes et migration automatique des résultats existants ; ces contenus sont séparés des liens valides automatiquement.

## 1.7.52 — 22 décembre 2026

- Collaborateurs : ajout d’un bouton « Mettre en avant sur l’accueil » dans la boîte « Page d’accueil » de la fiche et d’une colonne éponyme dans la liste, avec confirmation ou retrait. La page d’accueil affiche jusqu’à trois collaborateurs mis en avant ; les trois portraits précédents (Christophe Leydier, Pierre L. Carrolaggi et Céline Gibert) sont initialisés automatiquement.
- Fiche collaborateur : mise en page en deux colonnes, le contenu WordPress occupant les deux tiers à gauche et la photo à la une le tiers à droite ; passage sur une colonne sous 860 px et pleine largeur si aucune photo.

## 1.7.51 — 22 décembre 2026

- Page d’accueil : le CTA « Le laboratoire pédagogique du Greta du Velay » et la section des trois collaborateurs sont déplacés juste après la section Actus, avant Projets et Outils. Le lien « Voir le trombi » est retiré de la section Collaborateurs.
- Trombinoscope : suppression de l’archive publique `/collaborateurs/` (`has_archive` désactivé pour le type Collaborateur, entrée retirée du plan du site et gabarit d’archive supprimé). Les fiches individuelles restent accessibles sous `/collaborateurs/<slug>/`. Le shortcode `[cri_trombi]` reste disponible pour les pages, notamment la page du laboratoire.
- Redirections 301 : ajout de `/collaborateurs` vers la page du laboratoire dans les règles et dans le plan d’audit ; rafraîchissement automatique des permaliens à chaque changement de version du thème et redirection de secours de l’ancienne archive.

## 1.7.50 — 21 décembre 2026

- Page d’accueil : nouvel appel à l’action « Le laboratoire pédagogique du Greta du Velay », avec les missions du CRI et un lien vers la page de présentation du laboratoire.
- Page d’accueil : nouvelle section « Les collaborateurs du CRI » présentant trois portraits mis en avant (Christophe Leydier, Pierre L. Carrolaggi et Céline Gibert), avec un lien vers le trombinoscope complet. Les trois slugs sont modifiables par le filtre `cri_home_collaborator_slugs`.
- Trombinoscope : factorisation des cartes dans `inc/trombi.php` et ajout du shortcode `[cri_trombi]` pour insérer tout ou partie du trombi dans une page — attributs facultatifs `nombre`, `slugs` (liste séparée par des virgules), `niveau` (h2 par défaut) et `classe`.

## 1.7.49 — 21 décembre 2026

- Vérificateur de liens : ajout des boutons « Valider » et « Invalider » sur chaque URL, dans le détail des liens et directement dans la ligne du contenu lorsqu’elle ne contient qu’une URL. « Valider » crée le statut « Validé manuellement », conservé pendant les revérifications et exclu des liens en erreur. « Invalider » demande confirmation, remplace immédiatement l’URL par un encart grisé « Lien obsolète » dans le contenu ou le champ concerné et l’enregistre comme correction.

## 1.7.48 — 21 décembre 2026

- Fiches création et projet : les fichiers du répéteur ACF sont désormais lus correctement, y compris lorsque le champ formaté n’est pas disponible, et proposés sous forme de boutons « Télécharger le support » ou « Télécharger le document », avec le nom du fichier, son format et sa taille. Une icône SVG est adaptée au type de fichier (ZIP, PDF, ODT, DOCX, XLSX, PPTX, images, audio, vidéo, etc.).
- Annuaire des partenaires : le champ de recherche utilise le paramètre `recherche` au lieu de `s`, qui déclenchait la recherche globale de WordPress et masquait les filtres. Les anciennes URL contenant `s` sont redirigées vers l’annuaire avec les filtres conservés.

## 1.7.47 — 21 décembre 2026

- Vérificateur de liens : ajout d’un tableau de bord « Liens corrigés » dans le menu d’administration. Il affiche une vue globale pour tous les contenus ou filtrée par type de contenu : nombre de liens en erreur au départ, corrections effectuées, reste à vérifier, taux de correction avec barre de progression, redirections 301/HTTPS, erreurs 404 remplacées par la racine, liens grisés (obsolètes), médias Drupal récupérés et détail par type de contenu. L’export Excel est déplacé sur cet écran uniquement ; les écrans « Vérifier Liens 🖇️ » par type renvoient vers le tableau de bord.

## 1.7.46 — 21 décembre 2026

- Vérificateur de liens : l’erreur « Bad hostname » est désormais reconnue comme un domaine introuvable ou expiré. Les liens concernés prennent le statut « Lien obsolète » et sont convertis en encart grisé sans hyperlien lors de la correction, comme les autres domaines expirés.

## 1.7.45 — 21 décembre 2026

- Vérificateur de liens : ajout d’un export Excel `.xlsx` des corrections enregistrées, par type de contenu (Pages, Articles, Projets, Outils et créations, Partenaires, Collaborateurs) ou pour tous les types. La feuille « Corrections » indique le type, l’identifiant et le titre du contenu, son statut, la date, l’URL en erreur, le diagnostic initial, l’action corrective, la nouvelle URL et la source du lien. La feuille « Synthèse par type » récapitule le total des corrections, les contenus concernés, les médias Drupal récupérés, les redirections, les liens obsolètes et les autres corrections. Un export CSV de secours est produit si l’extension ZIP de PHP est indisponible.

## 1.7.44 — 21 décembre 2026

- Vérificateur de liens : la revérification de lot exclut désormais les contenus sans lien, valides et déjà corrigés. La case « Revérifier aussi les contenus déjà analysés » ne sélectionne plus que les contenus non vérifiés ou encore à contrôler (à vérifier, délais dépassés, redirections) ; les contenus corrigés restent « Corrigé » et ne rebasculent pas en « À vérifier ».

## 1.7.43 — 21 décembre 2026

- Vérificateur de liens : lorsqu’un lien aboutit à une erreur HTTP 404, la racine du site d’origine est testée (schéma, hôte et port, avec « / »). Si elle répond correctement, le lien est traité comme une redirection vers cette racine et remplacé automatiquement lors de la correction. Exemple : `http://www.fo-aarhus.dk/fo-aarhus/om-fo-aarhus/in-english/` est remplacé par `http://www.fo-aarhus.dk/`.

## 1.7.42 — 21 décembre 2026

- Vérificateur de liens : un délai de réponse dépassé (cURL 28) n’est plus signalé comme un lien cassé. Le délai passe de 6 à 12 secondes et, en cas de temporisation, la requête est relancée une fois avec 20 secondes. Si le serveur ne répond toujours pas, le lien et le contenu prennent le statut distinct « Délai dépassé », avec un filtre et un compteur dédiés, sans compter dans les liens à vérifier. Les anciens résultats concernés sont reclassés automatiquement à la mise à jour et revérifiés en arrière-plan.

## 1.7.41 — 21 décembre 2026

- Partenaires : chaque carte et chaque fiche affichent désormais la période de participation complète, de l’année de début la plus ancienne à l’année de fin la plus récente (par exemple `2019-2028` pour Ikasia Technologies SL), au lieu de la seule année de fin. Les bornes sont stockées dans `_cri_partner_start_year` et `_cri_partner_end_year`, recalculées à l’import, à l’enregistrement d’un projet et à la mise à jour du thème. Le filtre « Année de participation » retient les partenaires dont la période englobe l’année choisie et propose toutes les années couvertes.
- Annuaire des partenaires : le nom du pays n’est plus affiché en pastille sur les cartes ; le drapeau en haut à droite suffit, avec le nom conservé dans la description accessible de l’image.

## 1.7.40 — 21 décembre 2026

- En-tête mobile : sous 860 px, le logo est centré et agrandi (112 px de haut au maximum), le menu principal est disposé verticalement en pleine largeur avec des cibles tactiles d’au moins 44 px et le bouton d’action éventuel est centré. Le logo ne peut plus être glissé, sélectionné ni ouvert par appui long, ce qui fait disparaître l’affichage parasite de son chemin (URL de l’image).

## 1.7.39 — 21 décembre 2026

- Partenaires : classement de l’annuaire par année de participation la plus récente, puis par ordre alphabétique. L’année retenue est l’année de fin la plus récente des projets liés (`2011-2013` → `2013`), stockée dans `_cri_partner_end_year`, recalculée à l’import, à l’enregistrement d’un projet et à la mise à jour du thème. Ajout du filtre « Année de participation », du badge année sur les cartes et de la ligne correspondante sur les fiches partenaires.

## 1.7.38 — 21 décembre 2026

- Vérificateur de liens : lors de la correction, un lien pointant vers un domaine introuvable ou expiré est remplacé par un encart grisé « Lien obsolète », sans `href`, avec l’explication affichée au survol. Les champs de site web ou de page Facebook concernés sont vidés, mémorisés dans `_cri_link_obsolete_meta` et affichés aussi sous forme d’encart grisé ; les révisions sont conservées.

## 1.7.37 — 21 décembre 2026

- Vérificateur de liens : la correction ne repasse plus sur les contenus déjà marqués « Corrigé ». `cri_link_checker_fix_all()` les ignore et les compte dans `skipped` ; un appel explicite avec `$force = true` permet de forcer une reprise.

## 1.7.36 — 21 décembre 2026

- Vérificateur de liens : une redirection HTTP 301 vers la même adresse en HTTPS n’est plus seulement signalée comme valide ; l’URL d’origine est automatiquement réécrite en HTTPS dans le contenu ou le champ « Site web », puis le contenu passe en « Corrigé ».

## 1.7.35 — 21 décembre 2026

- Vérificateur de liens : une redirection HTTP 301 vers la même adresse en HTTPS (même hôte, même chemin et même requête) est désormais considérée comme un lien valide et non comme une redirection à corriger.

## 1.7.34 — 21 décembre 2026

- Guide & import CRI : ajout de la ligne « Prochaine exécution du cron » dans le tableau État, juste sous la version du thème, avec l’heure du prochain passage toutes les 5 minutes et le délai restant.

## 1.7.33 — 21 décembre 2026

- Vérificateur de liens : nouvelle fonction de correction « Corriger les liens » (par contenu ou par type) et fonction `cri_link_checker_fix_all()`. Elle remplace les liens redirigés vers une page valide et récupère les anciens fichiers Drupal depuis les dossiers locaux copiés par FTP (`cri-import-media`, `files`, `files/public`, `public`, `sites/default/files`), les ajoute à la médiathèque et remplace les liens. Après traitement, le contenu passe au statut « Corrigé » ; s’il reste des erreurs, il passe en « À vérifier ».

## 1.7.32 — 21 décembre 2026

- Vérificateur de liens : récupération automatique des anciens médias Drupal manquants. Le fichier est d’abord cherché dans le dossier d’import local à la racine (`cri-import-media`), puis en secours sur l’ancien site ; il est ajouté à la médiathèque (PDF, Word, ODT, tableurs, images, archives, audio, etc.) et le lien cassé `/sites/default/files/…` est remplacé dans le contenu et ses champs, avec révision.

## 1.7.31 — 21 décembre 2026

- Vérificateur de liens : les champs d’URL (dont « Site web » des partenaires) sont désormais inclus dans les révisions WordPress et leur comparaison ; un remplacement automatique crée une révision avant et après modification.

## 1.7.30 — 21 décembre 2026

- Vérificateur de liens : suivi des chaînes de redirection jusqu’à l’URL finale, puis remplacement automatique des liens redirigés dans le contenu et les champs d’URL lorsqu’ils aboutissent à une page valide.

## 1.7.29 — 21 décembre 2026

- Vérificateur de liens : correction des liens d’onglets, de recherche et de pagination, qui perdaient la page et le filtre (`#038;page=…`).

## 1.7.28 — 21 décembre 2026

- Vérificateur de liens : un passage analyse par défaut uniquement les contenus non vérifiés ; une case à cocher permet de revérifier tous les contenus.

## 1.7.27 — 21 décembre 2026

- Accueil : le bandeau sur les productions pédagogiques du Greta Auvergne « Agence 43 » est déplacé juste après le titre « Outils et créations », avant les cartes.

## 1.7.26 — 21 décembre 2026

- En-tête : le clic et l’appui long sur le logo visent désormais le lien vers l’accueil, sans afficher ni ouvrir le chemin de l’image.
- Menu principal : suppression de l’entrée « Accueil », le logo assurant le retour à l’accueil.

## 1.7.25 — 21 décembre 2026

- Partenaires / pages de contenu : retrait de la ligne « Logo » (« Logo explicite ») de la colonne d’informations des pages partenaires et projets.

## 1.7.24 — 21 décembre 2026

- Administration : ajout du vérificateur de liens « Vérifier Liens 🖇️ » dans le sous-menu de chaque type de contenu (pages, articles, projets, outils et créations, partenaires, collaborateurs). Analyse des liens du contenu et des champs de site web, signalement des liens cassés, invalides et redirigés, filtres par statut, colonne de statut dans les listes et analyse individuelle ou complète des contenus.

## 1.7.23 — 21 décembre 2026

- Pied de page : présentation du CRI, logo République française / Greta Auvergne Agence 43 et coordonnées disposés en trois colonnes pour réduire la hauteur. Le titre, le texte de bienvenue, l’adresse et le courriel sont mis à jour.

## 1.7.22 — 21 décembre 2026

- Accessibilité : la barre supérieure est remplacée par un bouton flottant portant le pictogramme fauteuil roulant. Il ouvre un panneau accessible (taille du texte, contraste élevé, soulignement des liens, réduction des animations) avec fermeture par bouton, touche Échap ou clic extérieur.

## 1.7.21 — 21 décembre 2026

- Accueil et page de recherche : ajout d’un bandeau mis en avant présentant les productions pédagogiques du Greta Auvergne — Agence 43, placé sous « Outils et créations » sur l’accueil et en tête des résultats de recherche.

## 1.7.20 — 21 décembre 2026

- Articles : lorsqu’un article n’a pas d’image à la une, les cartes, la page article et l’image de partage SEO reprennent automatiquement l’image à la une du projet lié (premier projet lié disposant d’un visuel).

## 1.7.19 — 21 décembre 2026

- Accueil : ajout d’un appel à l’action en bas de page « Un projet, une question ? » renvoyant vers la page Contact.
- Page Contact : coordonnées mises à jour pour le CRI — Greta Auvergne, Agence 43, 27, Boulevard du Président Bertrand, 43003 Le Puy-en-Velay Cedex ; nouvelle section « Venir au CRI » sous le formulaire avec accès en train, en avion (Lyon-Saint-Exupéry ou Saint-Étienne Loire), en voiture (itinéraires Waze et Google Maps) et liens institutionnels à jour (Région, Département, Ville, Office de tourisme).
- Page « Venir au CRI » : contenu fusionné dans Contact, retirée de l’accès rapide, redirections 301 ajoutées vers /contact/ depuis /pages/venir-au-cri, /node/77, /venir-au-cri, /venir-au-puy et /venir-au-puy-en-velay, avec relais dans le thème.
- Accessibilité : barre d’outils en haut de page avec taille du texte (90 % à 140 %), contraste élevé, soulignement des liens et réduction des animations ; préférences mémorisées dans le navigateur.
- Pied de page : section « Navigation utile » organisée en trois colonnes verticales, thèmes limités à 10 avec ordre aléatoire, titres de rubriques mieux distingués et logo République française / Greta Auvergne, Agence 43 ajouté.
- Pied de page : adresse mise à jour vers le siège du Puy-en-Velay sans écraser une adresse personnalisée.

- Recherche par thème et archives filtrées : 12 cartes par page en grille de 4 colonnes sur ordinateur (4 × 3), 3 colonnes sur écran intermédiaire, 2 sur tablette et 1 sur mobile.

## 1.7.17 — 21 décembre 2026

- Accueil : bannière compactée (titre sur une ligne sur écran large, espacements réduits, suppression des boutons « Annuaire des partenaires » et « Derniers articles ») et ajout d’une ligne d’axes illustrés : réflexion (cerveau), création (crayon), innovation (ampoule) et éducation (cahier).

## 1.7.16 — 21 décembre 2026

- Page Partenaires : la carte de l’Europe et la répartition détaillée par pays y sont désormais intégrées, avant l’annuaire ; la section est retirée de la page d’accueil.

## 1.7.15 — 21 décembre 2026

- Accueil : illustration ajoutée à droite de la bannière, avec versions WebP responsives et texte alternatif, et léger parallaxe au défilement respectant `prefers-reduced-motion`.
- Annuaire des partenaires : 12 cartes par page, présentées en grille de 3 colonnes sur ordinateur (4 rangées), 2 colonnes sur tablette et 1 colonne sur mobile.

## 1.7.14 — 21 décembre 2026

- Accueil : dégradé de la bannière remplacé par un passage de l’orange CRI au bleu CRI du logo, avec voile sombre à gauche pour conserver les contrastes AA.

## 1.7.13 — 21 décembre 2026

- En-tête : logo agrandi à 96 px de haut sur ordinateur (72 px sur mobile), avec un en-tête légèrement plus haut pour que le nom « conseil · recherche · innovation » reste lisible.
- Accueil : carte des partenaires recadrée sur l’Europe, avec une légende et un texte adaptés ; les États-Unis restent comptés dans les statistiques et la répartition par pays.

## 1.7.12 — 21 décembre 2026

- Page Contact : nouvelles coordonnées (courriel `cri@greta-auvergne.fr`, Lycée Lafayette, 21 boulevard Robert Schuman, 63000 Clermont-Ferrand) et formulaire de contact sécurisé directement dans le thème, sans extension.
- Formulaire : jeton anti-rejeu, piège à robots, limitation des envois par adresse IP, validation et assainissement des champs, consentement obligatoire, envoi par `wp_mail` avec réponse vers l’expéditeur et messages d’erreur accessibles.
- Pied de page : courriel et adresse du CRI affichés par défaut ; données de la page Contact mises à jour dans le fichier d’import.

## 1.7.11 — 21 décembre 2026

- Identité visuelle : nouvelle palette inspirée du logo CRI (orange `#E76400`, bleu `#067BA8` et bleu ciel `#7FD3F2`, bordeaux `#8C1829` et `#5C1325`, fond ivoire `#FAF6F3`), appliquée à `theme.json`, aux variables CSS et au customizer ; les anciennes couleurs par défaut sont migrées sans écraser les personnalisations.
- Logo : version complète transparente `assets/images/cri-logo.png` affichée par défaut dans l’en-tête et reprise comme image de partage ; variante sans texte en icône 64×64 `assets/images/cri-icon-64.png` (déclinaisons 180 et 512) utilisée comme favicon et icône Apple si aucun site icon WordPress n’est défini.
- Accueil : section « Nos partenaires dans le monde » tout en bas, avec carte SVG statique `assets/images/carte-partenaires.svg` générée hors ligne avec D3.js et GeoJSON Natural Earth 1:110m, répartition par pays accessible et lien vers l’annuaire.

## 1.7.10 — 21 décembre 2026

- Archives Articles, Projets et Outils : 12 cartes par page disposées sur 3 colonnes (3 × 4), avec passage automatique à 2 colonnes puis 1 colonne sur tablette et mobile.

## 1.7.9 — 21 décembre 2026

- Cartes partenaires : drapeau SVG rétabli pour les neuf partenaires sans URL de site (pays déduit des listes Drupal), libellé « Partenaire » retiré et logo affiché lorsqu’il existe (nouveau champ ACF Logo, sinon image mise en avant).
- Pied de page : deux zones de widgets « Accès rapide » et « Par thèmes », avec widgets par défaut et liens vers les archives, les pages importées et le flux RSS.

## 1.7.8 — 21 décembre 2026

- Cartes : étiquettes systématiques selon le type (statut et période du projet, thèmes, co-financement, type de création, année d’article, pays et nature du partenaire).

## 1.7.7 — 21 décembre 2026

- Fiche article : même en-tête 2/3 texte et 1/3 image que les projets, avec les vignettes des thèmes sous le slogan.

## 1.7.6 — 21 décembre 2026

- Fiche projet : image mise en avant réduite et placée à droite du titre et du slogan, sur une grille 2/3 texte et 1/3 image.

## 1.7.5 — 21 décembre 2026

- Projets : badges de statut et de période sur les cartes, avec filtres correspondants dans l’archive.
- Fiche projet : partenaires présentés en cartes sans description, sous le contenu principal.

## 1.7.4 — 21 décembre 2026

- Archives : nettoyage des balises HTML dans le titre d’archive (les balises `<span>` de WordPress s’affichaient en clair sur les archives de taxonomie).

## 1.7.3 — 21 décembre 2026

- Partenaires : le champ ACF « Drapeau (SVG) » (flag-svg) est désormais prioritaire pour le petit drapeau des cartes et les drapeaux de la fiche partenaire. S'il est vide, le drapeau local du pays issu de flag-icons reste utilisé en repli.

## 1.7.2 — 21 décembre 2026

- Partenaires : second lot de présentations courtes issues des sites officiels ; le fichier import/partner-profiles.json couvre désormais 180 fiches, toujours sans écraser une description existante. La mise à jour du thème réapplique automatiquement les nouveaux profils aux partenaires dont description_courte est vide.

## 1.7.1 — 21 décembre 2026

- Partenaires : alimentation des pays à partir de l’ancienne liste Drupal (203 entrées avec code pays) et du ccTLD du site officiel, avec création des termes et rattachement automatique aux fiches existantes ou importées. Le sélecteur Pays n’est plus vide ; le sélecteur Nature reste masqué tant qu’aucune valeur n’existe dans la taxonomie.
- Cartes Partenaires : petit drapeau SVG en haut à droite, rendu depuis le paquet local flag-icons déjà embarqué dans le thème, avec nom du pays accessible et marge du texte ajustée.
- Présentations : ajout d’une description courte en français pour les partenaires dont le site a pu être lu, stockée dans description_courte sans écraser une saisie existante. Les profils sont conservés dans import/partner-profiles.json, hors de la base et donc épargnés par une purge. Ils sont appliqués à l’import, lors de la mise à jour du thème, et rechargeables à la demande par le bouton « Recharger les profils des partenaires » dans Apparence > Guide & import CRI.

## 1.7.0 — 21 décembre 2026

- Archives Articles, Projets et Outils : ajout de filtres cumulables par thématique, co-financement (Projets) ou type de création (Outils), avec recherche par mot-clé, compteur de résultats, réinitialisation et conservation des filtres dans la pagination. Le rendu reprend la barre de filtres de l’annuaire des partenaires, avec des champs étiquetés et une zone de résultat annoncée aux lecteurs d’écran.

## 1.6.9 — 21 décembre 2026

- Import : remplacement du paquet partiel de 47 nœuds par le paquet complet reconstruit depuis le dump Drupal 7 fourni — 411 contenus (260 articles, 84 projets, 52 créations dont 10 brouillons, 15 pages éditoriales dont 6 collaborateurs), avec corps de texte, médias, fichiers et relations. La fiche 514 et les autres contenus absents sont désormais importés.
- Médias : logos et fichiers de chaque contenu enrichis de leur URI et nom de fichier d’origine pour l’image mise en avant et le répéteur de fichiers.
- Redirections : plan reconstruit pour toutes les anciennes URL des contenus importés (1 596 lignes d’audit, 1 426 règles Redirection dont 627 médias).
- Documentation : volumes et décompte des redirections actualisés.

## 1.6.8 — 21 décembre 2026

- Import : correction définitive du nettoyage HTML. Le conteneur racine est désormais capturé avant la suppression des attributs, sinon son `id` disparaissait et `post_content` restait vide. Un simple réimport remplit les contenus existants sans toucher aux médias.

## 1.6.7 — 21 décembre 2026

- Éditeur : panneau latéral « Site actuel » avec lien vers la fiche correspondante sur l’ancien site Drupal (ou vers l’accueil si aucun ancien chemin n’est connu).
- ACF : ajout des fichiers synchronisables pour le type Collaborateur et son groupe de champs.

## 1.6.6 — 21 décembre 2026

- Import : correction du nettoyage HTML qui vidait `post_content` (extraction du conteneur racine par XPath au lieu de `getElementById()` sur un fragment sans DTD). Les contenus existants seront remplis en relançant l’import.
- Import : les erreurs WordPress, médias et taxonomies sont maintenant consignées dans la rubrique `errors` du rapport et affichées en clair à la fin de l’import.
- Import : rapport détaillé par type de contenu (pages, articles, projets, créations, collaborateurs, partenaires) et pour les médias à la fin de l’import. Le détail JSON reste disponible dans un bloc repliable et le résumé du dernier import reste visible après rechargement de la page.

## 1.6.5 — 21 décembre 2026

- Archive Collaborateurs : nouveau trombi en grille. Chaque fiche affiche l’image à la une comme vignette carrée (repli sur les initiales en l’absence de médias), le nom et une description courte, avec un lien vers la fiche.
- Redirections 301 : ajout des anciennes URL racine WordPress des six collaborateurs, par exemple `/christophe-leydier/` → `/collaborateurs/christophe-leydier/`. Le plan passe à 915 règles et 935 lignes d’audit.

## 1.6.4 — 21 décembre 2026

- Collaborateur : rafraîchissement systématique des règles de réécriture à la première migration, y compris lorsque la purge des contenus a été faite avant le chargement de la nouvelle version.

## 1.6.3 — 21 décembre 2026

- Nouveau type de contenu **Collaborateur** avec archive `/collaborateurs/`, fiche dédiée et libellé propre. Les six pages de collaborateurs (Pierre L. Carrolaggi, Céline Gibert, Valérie Alibert, Mathieu Gauzins, Christophe Leydier et Johane Steiner) sont désormais importées dans ce type ; une migration automatique déplace celles déjà présentes dans Pages.
- Plan du site : section Collaborateurs ajoutée. Redirections 301 : les anciennes URL Drupal `/pages/...` et `/node/...` des six fiches pointent vers `/collaborateurs/.../`.

## 1.6.2 — 21 décembre 2026

- Outil d’import : nouvelle action « Purger les contenus (hors médias) », avec équivalent WP-CLI `cri-import purge-content`. Elle supprime les posts, partenaires, termes et leurs correspondances pour le lot `drupal7`, réinitialise le dernier import et le suivi SEO, mais conserve les médias, leurs correspondances et les taxonomies médias. Elle permet de relancer l’import depuis zéro sans réimporter les 611 médias déjà présents.

## 1.6.1 — 21 décembre 2026

- Accessibilité RGAA 4.1 AA / WCAG 2.1 AA : lien d’évitement focalisable vers `#main`, focus visible à contraste élevé (bleu CRI sur fond clair, blanc sur fonds sombres), anneaux de focus des champs renforcés et cibles tactiles portées à 24 px minimum pour les menus, liens de pied de page, boutons et étiquettes.
- Navigation : menus du pied de page et réseaux regroupés dans des régions nommées, lien « Ailleurs sur le net… » relié à son titre, menu principal et sous-menus atteignables au clavier par `focus-within`, section active repérée par un libellé accessible.
- Formulaires : formulaire de recherche dédié avec libellé masqué, rôle `search`, bouton nommé ; filtres Partenaires reliés à leurs étiquettes ; compteurs de résultats annoncés avec `role="status"`.
- Contenus : hiérarchie de titres corrigée dans les archives, la recherche et l’annuaire (cartes en `h2` sous le `h1`, `h3` conservé sous les sections de l’accueil), sections de l’accueil nommées par leurs titres, drapeaux décoratifs masqués aux lecteurs d’écran, ouverture dans une nouvelle fenêtre annoncée.
- Styles : styles `screen-reader-text`, tables et blocs larges rendus défilables sans débordement, `prefers-contrast:more`, `forced-colors`, et `prefers-reduced-motion` étendu aux animations et transformations.

## 1.6.0 — 21 décembre 2026

- Menus dynamiques : emplacements `primary` (menu principal dans l’en-tête), `footer` (menu du pied de page) et `ailleurs` (menu « Ailleurs sur le net... » affiché dans le pied de page). Création unique de deux menus par défaut « Menu principal » et « Ailleurs sur le net... », sans écraser les menus personnalisés ; ils restent modifiables dans Apparence > Menus.
- Pied de page : année de conception et de copyright réglable (2027 par défaut), ligne de crédits « Conception 2027 — Nom du site » modifiable dans le customizer, et affichage du menu « Ailleurs sur le net... ».
- Fiche projet : menu latéral « Projets » listant jusqu’à 10 autres projets partageant au moins une thématique.
- Styles : menu principal et sous-menus, bloc Ailleurs sur le net, crédits et liste de projets liés, avec adaptation mobile.

## 1.5.1 — 21 décembre 2026

- Local JSON : ajout de l’horodatage `modified` aux 14 fichiers pour qu’ACF propose bien la synchronisation lorsqu’un JSON est plus récent que la copie en base.
- Partenaire : ajout des champs de l’export ACF de référence — compte utilisateur (`account`), nom du contact (`contact-name`), fonction (`function`), e-mail du contact (`contact_mail`), site web (`website`), page Facebook (`facebook_page`) et drapeau SVG (`flag-svg`). Le champ `site_web` est remplacé par `website` dans le groupe, l’import, l’API REST et le gabarit ; `site_web` reste accepté en repli pour les anciennes valeurs.
- Taxonomie « Langues » (`langue`) rattachée aux partenaires, avec son fichier Local JSON `taxonomy_langue.json`, sa déclaration PHP de repli, l’affichage sur la fiche et les données REST.
- Liens de contact et page Facebook affichés sur la fiche partenaire ; l’annuaire reste filtrable par pays et nature.

## 1.5.0 — 21 décembre 2026

- En-tête et pied de page éditables dans Apparence > Personnaliser : logo, titre, accroche, bouton facultatif, texte, adresse, courriel, téléphone, liens, réseaux et copyright. Le menu de navigation de l’en-tête est retiré ; seul le menu de pied de page reste enregistré.
- Palette : six couleurs de base modifiables (bleu CRI, bleu ciel, orange CRI, rouge Greta, bleu marine Greta, fond sable clair). Les nuances profondes et voilées, le sable et la bordure sont recalculés automatiquement et injectés aussi dans les variables de blocs WordPress.
- ACF Local JSON : types de publication article, projet, création et partenaire, taxonomies thème, co-financement, type de création, pays et nature, et groupes de champs versionnés dans `acf-json/`. ACF charge et réenregistre ces fichiers ; le PHP reste un repli.
- Pages éditoriales : le paquet passe à 47 nœuds avec 15 pages (mentions légales et politique de confidentialité, contact, venir au CRI, présentation du département, sites du CRI, partenaires historiques, programmes précédents, plan du site dynamique, portraits et boîte à outils). Les pages système Drupal, doublons d’accueil et alias de sections sont redirigés.
- Import : réécriture des liens `/node/<nid>`, des anciens alias de pages sans préfixe et des archives de sections ; le plan de redirections passe à 909 règles (282 contenus/pages/taxonomies + 627 médias) et 929 lignes d’audit.
- Médiathèque : nouvelle taxonomie « Banques d’images libres » (Pixabay, Unsplash, Pexels, Wikimedia Commons, StockSnap, Burst, Kaboompics, Autre banque libre), visible dans les filtres, colonnes et MLA. Les crédits et licences des visuels libres sont à renseigner dans la légende ou la description du média.
- Réglages : la palette, l’en-tête et le pied de page vivent dans le customizer natif, sans dépendance à ACF Pro.

## 1.4.0 — 21 décembre 2026

- Fusion Actualités → Articles : le type de contenu actualite et ses gabarits sont retirés ; les 12 actualités du paquet d’import deviennent des articles, avec conservation des dates d’événement dans les champs date_actu et date_fin.
- Administration : un seul menu Articles subsiste ; le type natif Posts de WordPress, inutilisé, est masqué du menu et de la barre d’administration. Les éventuels contenus déjà importés sous actualite sont convertis automatiquement en articles.
- Accueil, menu de repli, archives et SEO adaptés : les derniers contenus affichés sont les articles ; le libellé et les descriptions de repli ne mentionnent plus un type Actualité distinct.
- Redirections 301 : les 12 anciennes URL /actus/<slug> redirigent vers /articles/<slug>/, l’ancienne archive /actus vers /articles/ et les replis des actualités absentes pointent vers l’archive Articles. Le plan passe à 868 règles (241 contenus et taxonomies + 627 médias) et 888 lignes d’audit.
- Palette CRI × Greta Auvergne : 18 teintes dans theme.json (bleu CRI, bleu ciel et orange CRI ; rouge et bleu marine Greta, déclinaisons profondes et voilées), bandeau supérieur et hero combinant les quatre couleurs, cartes différenciées par type, boutons d’action rouges, pied de page bleu marine et orange, réglages customizer actualisés.
- Aucun fichier média déplacé : les URL /sites/default/files/public/actus/... restent inchangées et les 627 règles médias sont conservées.

## 1.3.0 — 21 décembre 2026

- SEO : nouveau module inc/seo.php compatible SEOPress. À l’import, chaque contenu importé reçoit un titre SEO, une meta description, les titres et descriptions Open Graph et X, une image sociale issue de l’image mise en avant, des mots-clés cibles et les dimensions de l’image.
- Meta descriptions : priorité à la description courte importée, puis au contenu, au HTML Drupal d’origine et à une phrase de repli par type. Les titres suivent le format Titre — Type | CRI lorsque la longueur le permet.
- Taxonomies : titres et descriptions SEO générés pour les termes thème, cofinancement, type de création, pays et nature.
- Protection des modifications : un instantané _cri_seo_generated empêche l’import et le bouton de régénération d’écraser une valeur éditée manuellement dans SEOPress.
- Page d’accueil : titre de marque et description historique du CRI repris dans les filtres SEOPress ; balises de repli meta description, Open Graph et X si SEOPress n’est pas encore actif.
- Administration : état SEOPress et dernière synchronisation SEO affichés dans Apparence > Guide & import CRI ; bouton « Régénérer les métadonnées SEO » et commande WP-CLI wp cri-import seo.
- Aucune URL modifiée : les 855 règles du plan de redirections 301 restent inchangées.

## 1.2.0 — 21 décembre 2026

- Médiathèque : quatre taxonomies d'attachement compatibles Media Library Assistant — Projet média (hiérarchique), Période quinquennale, Année et Format (PDF, Image, Audio, Vidéo, Document, Archive, Autre).
- Projets regroupés sous leur quinquennat de début (2001-2005, 2006-2010, 2011-2015, 2016-2020, 2021-2025, 2026-2030, etc.) dans la taxonomie Projet média.
- Carte média enrichie : timestamp Drupal, année, période et format pour les 627 fichiers ; import automatique des termes année, période et format, rattachement des logos et fichiers aux projets liés, réindexation des médias déjà importés.
- Media Library Assistant : ajout automatique des quatre taxonomies à l'écran Assistant (colonnes, édition en masse, recherche de termes, filtre de liste Projet média).
- Médiathèque native : filtres combinables Projet, Période, Année et Format, colonnes dédiées ; bouton « Réindexer les taxonomies des médias » dans Apparence > Guide & import CRI.
- Aucun fichier déplacé : les URLs et le plan de 855 redirections 301 restent inchangés.

## 1.1.0 — 21 décembre 2026

- Carte média import/cri-media-map.json : 627 fichiers publics et aequus (fid, ancien nom, ancien chemin, type MIME, taille, nouveau chemin ASCII sans accent ni espace). Nettoyage des noms mojibake (UTF-8 relu en Windows-1252), résolution des collisions par suffixe de fid.
- Importeur : recherche du fichier sur le disque sous son nom propre, ses variantes mojibake ou Unicode décomposé, copie vers wp-content/uploads/cri-import/ avec un nom SEO ASCII, réécriture des src et href internes vers les attachments WordPress.
- Plan de redirections 301 étendu aux médias : 627 règles /sites/default/files/... (URL encodées, y compris les accents) vers la nouvelle médiathèque, soit 855 règles au total ; audit porté à 887 lignes.
- Administration Apparence > Guide & import CRI : boutons « Télécharger les redirections 301 (CSV) » et « Télécharger l’audit complet (CSV) », protégés par capacité et nonce (admin-post.php). Le plan CSV reste versionné sur GitHub et accompagné à chaque évolution du thème.

## 1.0.0 — 21 décembre 2026

Première version complète du thème classique PHP, prête à activer.

- Types de contenu : article, projet, actualité, création, partenaire, page ; préfixes d'URL /articles/, /projets/, /actus/, /outils/, /partenaires/.
- Taxonomies : thème, co-financement, type de création, statut de projet (champ), pays, nature.
- Champs ACF déclarés en PHP (description courte, logo explicite, statut, période, dates, crédit, site web, projet lié, partenaires, fichiers en répéteur).
- Annuaire des partenaires filtrable par pays et par nature, avec drapeaux SVG locaux (278 drapeaux, paquet flag-icons MIT).
- API REST publique : /wp-json/cri/v1/partenaires et /wp-json/cri/v1/partenaires/{slug}.
- Design system hérité d'Ipsum : theme.json, typographie fluide, palette bleu #0A5A96, encre #16202B, surface #F4F2EC, terracotta #B4432B ; réglages customizer.
- Outil d'import Drupal 7 réversible dans Apparence > Guide & import CRI : import par lots idempotent, correspondance nid→post_id, média depuis un dossier à la racine du site, rollback par lot.
- Guide du thème consultable depuis l'administration (cette page) : README.md et ce journal.

## 0.2.0 — 21 décembre 2026

- Intégration des drapeaux pays flag-icons en SVG local (278 drapeaux 4x3), helper cri_flag_svg(), shortcode [drapeau pays="fr"], CSS dédié.
- functions.php initial et feuille de style des drapeaux.

## 0.1.0 — 21 décembre 2026

- Création du dépôt cri-wordpress-theme et README de cadrage : approche thème PHP classique, héritage du design Ipsum, modèle de contenu, déploiement o2switch par cron.

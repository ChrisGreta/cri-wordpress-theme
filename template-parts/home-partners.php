<?php
/**
 * Section Partenaires en bas de la page d'accueil.
 * La carte est un SVG statique généré hors ligne avec D3.js et les données Natural Earth.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

$cri_partners_url = get_post_type_archive_link( 'partenaire' );
$cri_map_file     = get_template_directory() . '/assets/images/carte-partenaires.svg';
$cri_countries    = array(
	'es' => array( 'Espagne', 51 ),
	'it' => array( 'Italie', 39 ),
	'gr' => array( 'Grèce', 28 ),
	'gb' => array( 'Royaume-Uni', 24 ),
	'fr' => array( 'France', 16 ),
	'de' => array( 'Allemagne', 15 ),
	'pt' => array( 'Portugal', 14 ),
	'be' => array( 'Belgique', 10 ),
	'ro' => array( 'Roumanie', 9 ),
	'no' => array( 'Norvège', 7 ),
	'at' => array( 'Autriche', 7 ),
	'se' => array( 'Suède', 7 ),
	'cy' => array( 'Chypre', 6 ),
	'lt' => array( 'Lituanie', 5 ),
	'tr' => array( 'Turquie', 5 ),
	'dk' => array( 'Danemark', 5 ),
	'bg' => array( 'Bulgarie', 5 ),
	'si' => array( 'Slovénie', 4 ),
	'ie' => array( 'Irlande', 4 ),
	'pl' => array( 'Pologne', 4 ),
	'nl' => array( 'Pays-Bas', 4 ),
	'ch' => array( 'Suisse', 4 ),
	'by' => array( 'Biélorussie', 3 ),
	'ua' => array( 'Ukraine', 3 ),
	'lu' => array( 'Luxembourg', 2 ),
	'fi' => array( 'Finlande', 2 ),
	'lv' => array( 'Lettonie', 2 ),
	'hr' => array( 'Croatie', 2 ),
	'cz' => array( 'Tchéquie', 1 ),
	'mk' => array( 'Macédoine du Nord', 1 ),
	'hu' => array( 'Hongrie', 1 ),
	'us' => array( 'États-Unis', 1 ),
);
?>
<section id="partenaires" class="section home-partners" aria-labelledby="cri-home-partners-title">
	<div class="wrap">
		<div class="home-partners__panel">
			<div class="home-partners__intro">
				<p class="eyebrow">Réseau international</p>
				<h2 id="cri-home-partners-title" class="section__title">Nos partenaires en Europe</h2>
				<p class="home-partners__lead">Le réseau du CRI réunit 305 partenaires : 291 dans 32 pays, dont 290 dans 31 pays d’Europe et 1 aux États-Unis, et 14 à l’échelle européenne. La carte présente les pays européens d’implantation selon le nombre de partenaires.</p>
				<ul class="home-partners__stats">
					<li><strong>305</strong><span>partenaires</span></li>
					<li><strong>32</strong><span>pays</span></li>
					<li><strong>14</strong><span>à l’échelle européenne</span></li>
				</ul>
				<?php if ( $cri_partners_url ) : ?><a class="btn btn--accent" href="<?php echo esc_url( $cri_partners_url ); ?>">Annuaire des partenaires</a><?php endif; ?>
			</div>
			<figure class="home-partners__map">
				<?php
				if ( file_exists( $cri_map_file ) ) {
					echo file_get_contents( $cri_map_file ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG statique du thème.
				}
				?>
				<figcaption class="home-partners__caption">Carte de l’Europe : les pays partenaires sont classés par nombre de partenaires — bleu clair (1–2), bleu (3–9), orange (10–24), bordeaux (25 et plus). Un partenaire est situé aux États-Unis, hors carte.</figcaption>
			</figure>
		</div>
		<details class="home-partners__details">
			<summary>Voir la répartition par pays</summary>
			<ul class="home-partners__country-list">
				<?php foreach ( $cri_countries as $cri_code => $cri_country ) : ?>
					<li><span class="home-partners__country-name"><?php echo esc_html( $cri_country[0] ); ?></span><span class="home-partners__country-count"><?php echo esc_html( $cri_country[1] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
			<p class="home-partners__note">14 partenaires supplémentaires interviennent à l’échelle européenne.</p>
		</details>
	</div>
</section>

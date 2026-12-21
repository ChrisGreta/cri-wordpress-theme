<?php
/**
 * Page d'accueil.
 *
 * @package cri-wordpress-theme
 */
get_header();
?>
<?php
$cri_illu    = get_template_directory_uri() . '/assets/images/accueil-illustration';
$cri_pillars = array(
	'reflexion'  => 'Réflexion',
	'creation'   => 'Création',
	'innovation' => 'Innovation',
	'education'  => 'Éducation',
);
?>
<section class="hero" aria-labelledby="cri-hero-title">
	<div class="wrap hero__inner">
		<p class="eyebrow">Conseil Recherche Innovation</p>
		<h1 id="cri-hero-title" class="hero__title"><?php bloginfo( 'name' ); ?></h1>
		<div class="hero__grid">
			<div class="hero__content">
				<p class="hero__lead"><?php bloginfo( 'description' ); ?></p>
				<ul class="hero__pillars" aria-label="Réflexion, création, innovation et éducation">
					<?php foreach ( $cri_pillars as $cri_pillar_slug => $cri_pillar_label ) : ?>
						<li>
							<img class="hero__pillar-icon" src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icone-' . $cri_pillar_slug . '.svg' ); ?>" width="32" height="32" alt="" loading="lazy" decoding="async">
							<span><?php echo esc_html( $cri_pillar_label ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<figure class="hero__media" data-cri-parallax="0.16">
				<picture class="hero__media-frame">
					<source type="image/webp" srcset="<?php echo esc_attr( esc_url( $cri_illu . '-800.webp' ) . ' 800w, ' . esc_url( $cri_illu . '-1200.webp' ) . ' 1200w, ' . esc_url( $cri_illu . '-1600.webp' ) . ' 1600w' ); ?>" sizes="(max-width: 900px) 90vw, 42vw">
					<img src="<?php echo esc_url( $cri_illu . '.jpg' ); ?>" width="1600" height="1066" alt="Trois personnes échangent autour d’une interface web dans un environnement de travail collaboratif." loading="eager" fetchpriority="high" decoding="async">
				</picture>
			</figure>
		</div>
	</div>
</section>
<?php
$cri_sections = array(
		'article'   => array( 'id' => 'articles', 'label' => 'Articles', 'count' => 4 ),
		'projet'    => array( 'id' => 'projets', 'label' => 'Projets', 'count' => 4 ),
		'creation'  => array( 'id' => 'outils', 'label' => 'Outils et créations', 'count' => 4 ),
);
foreach ( $cri_sections as $cri_type => $cri_section ) :
		$cri_query = new WP_Query( array( 'post_type' => $cri_type, 'posts_per_page' => $cri_section['count'], 'post_status' => 'publish', 'ignore_sticky_posts' => true ) );
		if ( ! $cri_query->have_posts() ) {
				continue;
		}
		?>
		<section id="<?php echo esc_attr( $cri_section['id'] ); ?>" class="section" aria-labelledby="cri-section-<?php echo esc_attr( $cri_section['id'] ); ?>-title">
			<div class="wrap">
				<div class="section__head">
					<h2 id="cri-section-<?php echo esc_attr( $cri_section['id'] ); ?>-title" class="section__title"><?php echo esc_html( $cri_section['label'] ); ?></h2>
					<?php $cri_archive = get_post_type_archive_link( $cri_type ); ?>
					<?php if ( $cri_archive ) : ?><a class="link-more" href="<?php echo esc_url( $cri_archive ); ?>">Tout voir</a><?php endif; ?>
				</div>
				<?php if ( 'creation' === $cri_type && function_exists( 'cri_pedagogical_resources_notice_html' ) ) : ?>
					<div class="pedago-notice-wrap"><?php echo cri_pedagogical_resources_notice_html( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Message éditorial du thème. ?></div>
				<?php endif; ?>
				<div class="card-grid">
					<?php while ( $cri_query->have_posts() ) : $cri_query->the_post(); ?>
						<?php get_template_part( 'template-parts/card' ); ?>
					<?php endwhile; wp_reset_postdata(); ?>
				</div>
			</div>
		</section>
<?php endforeach; ?>
<?php $cri_contact_url = function_exists( 'cri_contact_page_url' ) ? cri_contact_page_url() : home_url( '/contact/' ); ?>
<section class="home-cta" aria-labelledby="cri-home-cta-title">
	<div class="wrap">
		<div class="home-cta__panel">
			<div class="home-cta__text">
				<p class="eyebrow">Contact</p>
				<h2 id="cri-home-cta-title" class="home-cta__title">Un projet, une question ?</h2>
				<p class="home-cta__lead">Écrivez à l’équipe du CRI pour échanger sur un projet, une création ou un partenariat.</p>
			</div>
			<a class="btn btn--accent home-cta__button" href="<?php echo esc_url( $cri_contact_url ); ?>">Contacter le CRI</a>
		</div>
	</div>
</section>
<?php get_footer(); ?>

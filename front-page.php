<?php
/**
 * Page d'accueil.
 *
 * @package cri-wordpress-theme
 */
get_header();
$cri_partners_url = get_post_type_archive_link( 'partenaire' );
?>
<section class="hero">
	<div class="wrap hero__inner">
		<p class="eyebrow">Conseil Recherche Innovation</p>
		<h1 class="hero__title"><?php bloginfo( 'name' ); ?></h1>
		<p class="hero__lead"><?php bloginfo( 'description' ); ?></p>
		<div class="hero__actions">
			<?php if ( $cri_partners_url ) : ?><a class="btn btn--accent" href="<?php echo esc_url( $cri_partners_url ); ?>">Annuaire des partenaires</a><?php endif; ?>
			<a class="btn btn--ghost" href="#actualites">Dernières actualités</a>
		</div>
	</div>
</section>
<?php
$cri_sections = array(
		'actualite' => array( 'id' => 'actualites', 'label' => 'Actualités', 'count' => 4 ),
		'projet'    => array( 'id' => 'projets', 'label' => 'Projets', 'count' => 4 ),
		'creation'  => array( 'id' => 'outils', 'label' => 'Outils et créations', 'count' => 4 ),
);
foreach ( $cri_sections as $cri_type => $cri_section ) :
		$cri_query = new WP_Query( array( 'post_type' => $cri_type, 'posts_per_page' => $cri_section['count'], 'post_status' => 'publish', 'ignore_sticky_posts' => true ) );
		if ( ! $cri_query->have_posts() ) {
				continue;
		}
		?>
		<section id="<?php echo esc_attr( $cri_section['id'] ); ?>" class="section">
			<div class="wrap">
				<div class="section__head">
					<h2 class="section__title"><?php echo esc_html( $cri_section['label'] ); ?></h2>
					<?php $cri_archive = get_post_type_archive_link( $cri_type ); ?>
					<?php if ( $cri_archive ) : ?><a class="link-more" href="<?php echo esc_url( $cri_archive ); ?>">Tout voir</a><?php endif; ?>
				</div>
				<div class="card-grid">
					<?php while ( $cri_query->have_posts() ) : $cri_query->the_post(); ?>
						<?php get_template_part( 'template-parts/card' ); ?>
					<?php endwhile; wp_reset_postdata(); ?>
				</div>
			</div>
		</section>
<?php endforeach; ?>
<?php get_footer(); ?>

<?php
/**
 * Archive : Collaborateurs (trombi).
 *
 * @package cri-wordpress-theme
 */
get_header();
?>
<div class="wrap page-layout">
	<header class="page-head">
		<p class="eyebrow"><?php echo esc_html( cri_type_label( 'collaborateur' ) ); ?></p>
		<h1 class="page-title">Collaborateurs</h1>
		<p class="lead">Les collaboratrices et collaborateurs du Conseil Recherche Innovation.</p>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="trombi">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php
				$cri_desc = get_post_meta( get_the_ID(), 'description_courte', true );
				if ( ! $cri_desc ) {
					$cri_desc = get_the_excerpt();
				}
				if ( ! $cri_desc ) {
					$cri_desc = wp_trim_words( wp_strip_all_tags( get_the_content() ), 24 );
				}
				$cri_initials = '';
				$cri_name_parts = preg_split( '/\s+/u', trim( get_the_title() ) );
				if ( is_array( $cri_name_parts ) ) {
					foreach ( $cri_name_parts as $cri_part ) {
						if ( '' !== $cri_part ) {
							$cri_initials .= function_exists( 'mb_substr' ) ? mb_substr( $cri_part, 0, 1 ) : substr( $cri_part, 0, 1 );
						}
					}
				}
				$cri_initials = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $cri_initials ) : strtoupper( $cri_initials );
				$cri_initials = function_exists( 'mb_substr' ) ? mb_substr( $cri_initials, 0, 3 ) : substr( $cri_initials, 0, 3 );
				?>
				<article <?php post_class( 'trombi__item' ); ?>>
					<a class="trombi__link" href="<?php the_permalink(); ?>">
						<div class="trombi__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'cri-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
							<?php else : ?>
								<span class="trombi__initials" aria-hidden="true"><?php echo esc_html( $cri_initials ); ?></span>
							<?php endif; ?>
						</div>
						<div class="trombi__body">
							<h2 class="trombi__name"><?php the_title(); ?></h2>
							<?php if ( $cri_desc ) : ?><p class="trombi__desc"><?php echo esc_html( wp_trim_words( $cri_desc, 24 ) ); ?></p><?php endif; ?>
						</div>
					</a>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
	<?php else : ?>
		<p>Aucun collaborateur publié pour le moment.</p>
	<?php endif; ?>
</div>
<?php
get_footer();

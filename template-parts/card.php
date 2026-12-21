<?php
/**
 * Carte de contenu dans une grille.
 *
 * @package cri-wordpress-theme
 */
$cri_type = get_post_type();
$cri_heading = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$cri_desc = get_post_meta( get_the_ID(), 'description_courte', true );
if ( ! $cri_desc ) {
		$cri_desc = get_the_excerpt();
}
if ( ! $cri_desc ) {
		$cri_desc = wp_trim_words( wp_strip_all_tags( get_the_content() ), 26 );
}
$cri_flag = '';
if ( 'partenaire' === $cri_type ) {
		$cri_pays_terms = get_the_terms( get_the_ID(), 'pays' );
		if ( $cri_pays_terms && ! is_wp_error( $cri_pays_terms ) ) {
				$cri_flag = cri_country_code_from_term( $cri_pays_terms[0] );
		}
}
?>
<article <?php post_class( 'card card--' . $cri_type ); ?>>
	<a class="card__link" href="<?php the_permalink(); ?>">
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="card__media"><?php the_post_thumbnail( 'cri-card', array( 'loading' => 'lazy' ) ); ?></div>
		<?php elseif ( $cri_flag ) : ?>
			<div class="card__media card__media--flag"><?php echo cri_flag_svg( $cri_flag, array( 'class' => 'cri-flag--card', 'label' => isset( $cri_pays_terms[0] ) ? sprintf( 'Pays : %s', $cri_pays_terms[0]->name ) : get_the_title() ) ); // phpcs:ignore ?></div>
		<?php endif; ?>
		<div class="card__body">
			<p class="card__type"><?php echo esc_html( cri_type_label( $cri_type ) ); ?></p>
			<<?php echo esc_html( $cri_heading ); ?> class="card__title"><?php the_title(); ?></<?php echo esc_html( $cri_heading ); ?>>
			<?php if ( $cri_desc ) : ?><p class="card__desc"><?php echo esc_html( wp_trim_words( $cri_desc, 28 ) ); ?></p><?php endif; ?>
		</div>
	</a>
</article>

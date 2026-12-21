<?php
/**
 * Carte de contenu dans une grille.
 *
 * @package cri-wordpress-theme
 */
$cri_type = get_post_type();
$cri_heading = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$cri_show_desc = ! isset( $args['show_desc'] ) || $args['show_desc'];
$cri_desc = get_post_meta( get_the_ID(), 'description_courte', true );
if ( ! $cri_desc ) {
		$cri_desc = get_the_excerpt();
}
if ( ! $cri_desc ) {
		$cri_desc = wp_trim_words( wp_strip_all_tags( get_the_content() ), 26 );
}
$cri_project_statut       = '';
$cri_project_statut_label = '';
$cri_project_period       = '';
if ( 'projet' === $cri_type ) {
		$cri_project_statut = (string) get_post_meta( get_the_ID(), 'statut', true );
		if ( $cri_project_statut ) {
				$cri_project_statut_label = function_exists( 'cri_project_statut_label' ) ? cri_project_statut_label( $cri_project_statut ) : $cri_project_statut;
		}
		$cri_project_period_raw = (string) get_post_meta( get_the_ID(), 'periode', true );
		if ( $cri_project_period_raw ) {
				$cri_project_period = function_exists( 'cri_project_period_label' ) ? cri_project_period_label( $cri_project_period_raw ) : $cri_project_period_raw;
		}
}
$cri_flag       = '';
$cri_flag_label = '';
$cri_flag_html  = '';
if ( 'partenaire' === $cri_type ) {
		if ( function_exists( 'cri_partner_country_code' ) ) {
				$cri_flag = cri_partner_country_code( get_the_ID() );
		} else {
				$cri_pays_terms = get_the_terms( get_the_ID(), 'pays' );
				if ( $cri_pays_terms && ! is_wp_error( $cri_pays_terms ) ) {
						$cri_flag = cri_country_code_from_term( $cri_pays_terms[0] );
				}
		}
		if ( $cri_flag ) {
				$cri_flag_label = function_exists( 'cri_partner_country_name' ) ? cri_partner_country_name( $cri_flag ) : strtoupper( $cri_flag );
		}
		$cri_flag_alt = $cri_flag_label ? sprintf( 'Pays : %s', $cri_flag_label ) : 'Drapeau du partenaire';
		if ( function_exists( 'cri_partner_flag_html' ) ) {
				$cri_flag_html = cri_partner_flag_html( get_the_ID(), array( 'class' => 'cri-flag--badge', 'label' => $cri_flag_alt ) );
		} elseif ( $cri_flag ) {
				$cri_flag_html = cri_flag_svg( $cri_flag, array( 'class' => 'cri-flag--badge', 'label' => $cri_flag_alt ) );
		}
}
$cri_card_classes = 'card card--' . $cri_type . ( $cri_flag_html ? ' card--has-flag' : '' );
?>
<article <?php post_class( $cri_card_classes ); ?>>
	<a class="card__link" href="<?php the_permalink(); ?>">
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="card__media"><?php the_post_thumbnail( 'cri-card', array( 'loading' => 'lazy' ) ); ?></div>
		<?php endif; ?>
		<?php if ( $cri_flag_html ) : ?>
			<span class="card__flag" title="<?php echo esc_attr( $cri_flag_label ? $cri_flag_label : 'Drapeau du partenaire' ); ?>"><?php echo $cri_flag_html; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG local ou image du champ ACF. ?></span>
		<?php endif; ?>
		<div class="card__body">
			<p class="card__type"><?php echo esc_html( cri_type_label( $cri_type ) ); ?></p>
			<?php if ( 'projet' === $cri_type && ( $cri_project_statut_label || $cri_project_period ) ) : ?>
				<p class="card__meta">
					<?php if ( $cri_project_statut_label ) : ?><span class="badge badge--statut badge--statut-<?php echo esc_attr( $cri_project_statut ); ?>"><?php echo esc_html( $cri_project_statut_label ); ?></span><?php endif; ?>
					<?php if ( $cri_project_period ) : ?><span class="badge badge--periode"><span class="screen-reader-text">Période : </span><?php echo esc_html( $cri_project_period ); ?></span><?php endif; ?>
				</p>
			<?php endif; ?>
			<<?php echo esc_html( $cri_heading ); ?> class="card__title"><?php the_title(); ?></<?php echo esc_html( $cri_heading ); ?>>
			<?php if ( $cri_show_desc && $cri_desc ) : ?><p class="card__desc"><?php echo esc_html( wp_trim_words( $cri_desc, 28 ) ); ?></p><?php endif; ?>
		</div>
	</a>
</article>

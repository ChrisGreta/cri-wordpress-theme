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
$cri_badges = function_exists( 'cri_card_badges' ) ? cri_card_badges( get_the_ID() ) : array();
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
$cri_logo_html = '';
if ( 'partenaire' === $cri_type && function_exists( 'cri_partner_logo_html' ) ) {
		$cri_logo_html = cri_partner_logo_html( get_the_ID(), array( 'class' => 'card__logo' ) );
}
$cri_hosted = ( 'projet' === $cri_type && function_exists( 'cri_projet_est_heberge_cri' ) && cri_projet_est_heberge_cri( get_the_ID() ) );
$cri_card_classes = 'card card--' . $cri_type . ( $cri_flag_html ? ' card--has-flag' : '' ) . ( $cri_logo_html ? ' card--has-logo' : '' ) . ( $cri_hosted ? ' card--hosted' : '' );
?>
<article <?php post_class( $cri_card_classes ); ?>>
	<a class="card__link" href="<?php the_permalink(); ?>">
		<?php if ( $cri_logo_html ) : ?>
			<div class="card__media card__media--logo"><?php echo $cri_logo_html; // phpcs:ignore WordPress.Security.EscapeOutput -- Logo ACF ou image mise en avant. ?></div>
		<?php elseif ( function_exists( 'cri_post_thumbnail_id_resolved' ) && cri_post_thumbnail_id_resolved() ) : ?>
			<div class="card__media"><?php echo cri_post_thumbnail_html( get_the_ID(), 'cri-card', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Image mise en avant ou image du projet lié. ?></div>
		<?php endif; ?>
		<?php if ( $cri_flag_html ) : ?>
			<span class="card__flag" title="<?php echo esc_attr( $cri_flag_label ? $cri_flag_label : 'Drapeau du partenaire' ); ?>"><?php echo $cri_flag_html; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG local ou image du champ ACF. ?></span>
		<?php endif; ?>
		<?php if ( $cri_hosted && function_exists( 'cri_hosted_badge_html' ) ) : ?>
			<?php echo cri_hosted_badge_html( array( 'class' => 'card__hosted' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Badge CRI échappé. ?>
		<?php endif; ?>
		<div class="card__body">
			<?php if ( 'partenaire' !== $cri_type ) : ?>
				<p class="card__type"><?php echo esc_html( cri_type_label( $cri_type ) ); ?></p>
			<?php endif; ?>
			<?php if ( $cri_badges ) : ?>
				<p class="card__meta">
					<?php foreach ( $cri_badges as $cri_badge ) : ?>
						<span class="badge <?php echo esc_attr( $cri_badge['class'] ); ?>"><?php if ( ! empty( $cri_badge['sr'] ) ) : ?><span class="screen-reader-text"><?php echo esc_html( $cri_badge['sr'] ); ?></span><?php endif; ?><?php echo esc_html( $cri_badge['label'] ); ?></span>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
			<<?php echo esc_html( $cri_heading ); ?> class="card__title"><?php the_title(); ?></<?php echo esc_html( $cri_heading ); ?>>
			<?php if ( $cri_show_desc && $cri_desc ) : ?><p class="card__desc"><?php echo esc_html( wp_trim_words( $cri_desc, 28 ) ); ?></p><?php endif; ?>
		</div>
	</a>
</article>

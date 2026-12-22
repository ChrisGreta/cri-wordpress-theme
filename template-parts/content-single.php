<?php
/**
 * Contenu détaillé d'un article, projet, création, partenaire ou page.
 *
 * @package cri-wordpress-theme
 */
$cri_id    = get_the_ID();
$cri_type  = get_post_type();
$cri_desc  = get_post_meta( $cri_id, 'description_courte', true );
$cri_site       = get_post_meta( $cri_id, 'website', true );
$cri_site_key   = 'website';
if ( ! $cri_site ) {
		$cri_site     = get_post_meta( $cri_id, 'site_web', true );
		$cri_site_key = 'site_web';
}
$cri_site_obsolete = false;
if ( function_exists( 'cri_link_checker_meta_is_obsolete' ) ) {
		if ( $cri_site ) {
				$cri_site_obsolete = cri_link_checker_meta_is_obsolete( $cri_id, $cri_site_key );
		} else {
				$cri_site_obsolete = cri_link_checker_meta_is_obsolete( $cri_id, 'website' ) || cri_link_checker_meta_is_obsolete( $cri_id, 'site_web' );
		}
}
if ( $cri_site_obsolete ) {
		$cri_site = '';
}
$cri_hosted = ( 'projet' === $cri_type && function_exists( 'cri_projet_est_heberge_cri' ) && cri_projet_est_heberge_cri( $cri_id ) );
$cri_meta  = array();
if ( 'projet' === $cri_type ) {
		$cri_statut = get_post_meta( $cri_id, 'statut', true );
		if ( $cri_statut ) {
				$cri_meta['Statut'] = function_exists( 'cri_project_statut_label' ) ? cri_project_statut_label( $cri_statut ) : ( 'en_cours' === $cri_statut ? 'En cours' : 'Terminé' );
		}
		$cri_periode = get_post_meta( $cri_id, 'periode', true );
		if ( $cri_periode ) {
				$cri_meta['Période'] = function_exists( 'cri_project_period_label' ) ? cri_project_period_label( $cri_periode ) : $cri_periode;
		}
}
$cri_date_actu = get_post_meta( $cri_id, 'date_actu', true );
$cri_date_fin  = get_post_meta( $cri_id, 'date_fin', true );
if ( $cri_date_actu || $cri_date_fin ) {
		$cri_meta['Date']        = $cri_date_actu;
		$cri_meta['Date de fin'] = $cri_date_fin;
}
$cri_fb           = '';
$cri_fb_obsolete = false;
if ( 'projet' === $cri_type ) {
	$cri_fb           = get_post_meta( $cri_id, 'facebook_page', true );
	$cri_fb_obsolete = function_exists( 'cri_link_checker_meta_is_obsolete' ) && cri_link_checker_meta_is_obsolete( $cri_id, 'facebook_page' );
	if ( $cri_fb_obsolete ) {
		$cri_fb = '';
	}
}
if ( 'partenaire' === $cri_type ) {
		$cri_contact  = get_post_meta( $cri_id, 'contact-name', true );
		$cri_fonction = get_post_meta( $cri_id, 'function', true );
		$cri_mail     = get_post_meta( $cri_id, 'contact_mail', true );
		$cri_fb       = get_post_meta( $cri_id, 'facebook_page', true );
		$cri_partner_start = function_exists( 'cri_partner_earliest_year' ) ? cri_partner_earliest_year( $cri_id ) : 0;
		$cri_partner_end   = function_exists( 'cri_partner_latest_year' ) ? cri_partner_latest_year( $cri_id ) : 0;
		if ( $cri_partner_start && $cri_partner_end && $cri_partner_start !== $cri_partner_end ) {
				$cri_meta['Période de participation'] = $cri_partner_start . '-' . $cri_partner_end;
		} elseif ( $cri_partner_end || $cri_partner_start ) {
				$cri_meta['Année de participation'] = (string) ( $cri_partner_end ? $cri_partner_end : $cri_partner_start );
		}
		$cri_fb_obsolete = function_exists( 'cri_link_checker_meta_is_obsolete' ) && cri_link_checker_meta_is_obsolete( $cri_id, 'facebook_page' );
		if ( $cri_fb_obsolete ) {
				$cri_fb = '';
		}
		if ( $cri_contact ) {
				$cri_meta['Contact'] = $cri_contact . ( $cri_fonction ? ' — ' . $cri_fonction : '' );
		} elseif ( $cri_fonction ) {
				$cri_meta['Fonction'] = $cri_fonction;
		}
		if ( $cri_mail ) {
				$cri_meta['E-mail'] = $cri_mail;
		}
}
$cri_credit = get_post_meta( $cri_id, 'credit', true );
if ( $cri_credit ) {
		$cri_meta['Crédit'] = $cri_credit;
}
$cri_meta = array_filter( $cri_meta );
$cri_article_themes = array();
if ( 'article' === $cri_type ) {
		$cri_theme_terms = get_the_terms( $cri_id, 'theme' );
		if ( $cri_theme_terms && ! is_wp_error( $cri_theme_terms ) ) {
				$cri_article_themes = $cri_theme_terms;
		}
}
?>
<?php $cri_has_thumb = function_exists( 'cri_post_thumbnail_id_resolved' ) ? (bool) cri_post_thumbnail_id_resolved( $cri_id ) : has_post_thumbnail(); ?>
<?php $cri_split_head = ( in_array( $cri_type, array( 'projet', 'article' ), true ) && $cri_has_thumb ); ?>
<article <?php post_class( 'wrap single-layout' ); ?>>
	<header class="single-head<?php echo $cri_split_head ? ' single-head--split' : ''; ?>">
		<div class="single-head__text">
			<p class="eyebrow"><?php echo esc_html( cri_type_label( $cri_type ) ); ?></p>
			<h1 class="single-title"><?php the_title(); ?></h1>
			<?php if ( $cri_desc ) : ?><p class="lead"><?php echo esc_html( $cri_desc ); ?></p><?php endif; ?>
			<?php if ( $cri_article_themes ) : ?>
				<div class="article-themes">
					<p class="chip-group__label">Thèmes</p>
					<ul class="chips">
						<?php foreach ( $cri_article_themes as $cri_theme ) : ?>
							<?php $cri_theme_link = get_term_link( $cri_theme ); ?>
							<?php if ( is_wp_error( $cri_theme_link ) ) : continue; endif; ?>
							<li class="chip"><a href="<?php echo esc_url( $cri_theme_link ); ?>"><?php echo esc_html( $cri_theme->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( $cri_split_head ) : ?>
			<figure class="single-head__media"><?php echo cri_post_thumbnail_html( $cri_id, 'cri-hero' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Image mise en avant ou image du projet lié. ?></figure>
		<?php endif; ?>
	</header>
	<?php if ( $cri_has_thumb && ! $cri_split_head ) : ?>
		<figure class="single-media"><?php echo cri_post_thumbnail_html( $cri_id, 'cri-hero' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Image mise en avant ou image du projet lié. ?></figure>
	<?php endif; ?>
	<div class="single-grid">
		<div class="single-content">
			<?php if ( get_the_content() ) : ?>
				<div class="prose"><?php the_content(); ?></div>
			<?php endif; ?>
			<?php
			$cri_fichiers = function_exists( 'cri_field_rows' ) ? cri_field_rows( 'fichiers', $cri_id ) : array();
			if ( $cri_fichiers ) :
				$cri_files_count = count( $cri_fichiers );
				if ( 'creation' === $cri_type ) {
					$cri_download_title  = $cri_files_count > 1 ? 'Supports à télécharger' : 'Support à télécharger';
					$cri_download_action = 'Télécharger le support';
				} else {
					$cri_download_title  = $cri_files_count > 1 ? 'Documents à télécharger' : 'Document à télécharger';
					$cri_download_action = 'Télécharger le document';
				}
				?>
				<section class="single-block single-block--download" aria-labelledby="cri-download-title">
					<h2 id="cri-download-title" class="single-block__title"><?php echo esc_html( $cri_download_title ); ?></h2>
					<ul class="download-list">
						<?php foreach ( $cri_fichiers as $cri_row ) : ?>
							<?php
							if ( ! is_array( $cri_row ) ) {
								continue;
							}
							$cri_fid = isset( $cri_row['fichier'] ) ? $cri_row['fichier'] : 0;
							$cri_att = 0;
							$cri_url = '';
							if ( is_numeric( $cri_fid ) ) {
								$cri_att = (int) $cri_fid;
								$cri_url = wp_get_attachment_url( $cri_att );
							} elseif ( is_array( $cri_fid ) && isset( $cri_fid['url'] ) ) {
								$cri_url = (string) $cri_fid['url'];
							}
							if ( ! $cri_url ) {
								continue;
							}
							$cri_desc      = isset( $cri_row['description'] ) ? trim( (string) $cri_row['description'] ) : '';
							$cri_file_path = $cri_att ? get_attached_file( $cri_att ) : '';
							$cri_filename  = $cri_file_path ? wp_basename( $cri_file_path ) : wp_basename( (string) wp_parse_url( $cri_url, PHP_URL_PATH ) );
							if ( '' === $cri_filename ) {
								$cri_filename = $cri_url;
							}
							$cri_file_info = function_exists( 'cri_download_file_info' ) ? cri_download_file_info( $cri_url, $cri_att ) : array( 'label' => 'FICHIER', 'class' => 'generic' );
							$cri_file_size = '';
							if ( $cri_file_path && file_exists( $cri_file_path ) ) {
								$cri_bytes = filesize( $cri_file_path );
								if ( $cri_bytes ) {
									$cri_file_size = size_format( $cri_bytes );
								}
							}
							$cri_meta_parts = array();
							if ( '' !== $cri_desc ) {
								$cri_meta_parts[] = $cri_desc;
							}
							$cri_meta_parts[] = $cri_filename;
							$cri_type_parts   = array( $cri_file_info['label'] );
							if ( '' !== $cri_file_size ) {
								$cri_type_parts[] = $cri_file_size;
							}
							$cri_meta_parts[] = implode( ' · ', $cri_type_parts );
							$cri_aria         = $cri_download_action . ' : ' . ( '' !== $cri_desc ? $cri_desc . ' — ' : '' ) . $cri_filename . ' (' . implode( ', ', $cri_type_parts ) . ')';
							?>
							<li class="download-list__item">
								<a class="btn btn--accent download-btn" href="<?php echo esc_url( $cri_url ); ?>" download aria-label="<?php echo esc_attr( $cri_aria ); ?>">
									<?php echo function_exists( 'cri_download_file_icon' ) ? cri_download_file_icon( $cri_file_info ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG statique échappé. ?>
									<span class="download-btn__label"><?php echo esc_html( $cri_download_action ); ?></span>
								</a>
								<p class="download-list__meta"><?php echo esc_html( implode( ' · ', $cri_meta_parts ) ); ?></p>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
			<?php
			$cri_projets = get_post_meta( $cri_id, 'projet_lie', true );
			if ( $cri_projets ) :
				if ( ! is_array( $cri_projets ) ) {
						$cri_projets = array( $cri_projets );
				}
				$cri_projets = array_filter( array_map( 'intval', $cri_projets ) );
				$cri_pq     = new WP_Query( array( 'post_type' => 'projet', 'post__in' => $cri_projets ? $cri_projets : array( 0 ), 'posts_per_page' => -1, 'orderby' => 'post__in' ) );
				if ( $cri_pq->have_posts() ) :
					?>
					<section class="single-block">
						<h2 class="single-block__title">Projet lié</h2>
						<div class="card-grid card-grid--compact">
							<?php while ( $cri_pq->have_posts() ) : $cri_pq->the_post(); ?>
								<?php get_template_part( 'template-parts/card' ); ?>
							<?php endwhile; wp_reset_postdata(); ?>
						</div>
					</section>
				<?php endif; ?>
			<?php endif; ?>
			<?php
			if ( 'partenaire' === $cri_type ) {
					$cri_linked = get_post_meta( $cri_id, 'projets_lies', true );
					if ( $cri_linked ) {
							if ( ! is_array( $cri_linked ) ) {
									$cri_linked = array( $cri_linked );
							}
							$cri_linked = array_filter( array_map( 'intval', $cri_linked ) );
							$cri_lq     = new WP_Query( array( 'post_type' => 'projet', 'post__in' => $cri_linked ? $cri_linked : array( 0 ), 'posts_per_page' => -1, 'orderby' => 'post__in' ) );
							if ( $cri_lq->have_posts() ) {
									echo '<section class="single-block"><h2 class="single-block__title">Projets</h2><div class="card-grid card-grid--compact">';
									while ( $cri_lq->have_posts() ) {
											$cri_lq->the_post();
											get_template_part( 'template-parts/card' );
									}
									echo '</div></section>';
									wp_reset_postdata();
							}
					}
			}
			?>
		</div>
		<aside class="single-aside">
			<?php if ( $cri_meta ) : ?>
				<dl class="meta-list">
					<?php foreach ( $cri_meta as $cri_label => $cri_value ) : ?>
						<div class="meta-list__row"><dt><?php echo esc_html( $cri_label ); ?></dt><dd><?php echo esc_html( $cri_value ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
			<?php if ( $cri_site_obsolete && function_exists( 'cri_link_checker_obsolete_html' ) ) : ?>
				<p><?php echo cri_link_checker_obsolete_html( 'Site web', 'cri-link-obsolete--button' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Encart échappé par le vérificateur. ?></p>
			<?php elseif ( $cri_site ) : ?>
				<p class="single-site-actions"><a class="btn btn--accent btn--site" href="<?php echo esc_url( $cri_site ); ?>" target="_blank" rel="noopener"><svg class="btn__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14 4h6v6M20 4l-9 9M10 6H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Site web</span><span class="screen-reader-text">(nouvelle fenêtre)</span></a><?php if ( $cri_hosted && function_exists( 'cri_hosted_badge_html' ) ) : ?><?php echo cri_hosted_badge_html( array( 'class' => 'hosted-mark--aside', 'tabindex' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Badge CRI échappé. ?><?php endif; ?></p>
			<?php elseif ( $cri_hosted && function_exists( 'cri_hosted_badge_html' ) ) : ?>
				<p class="single-site-actions"><?php echo cri_hosted_badge_html( array( 'class' => 'hosted-mark--aside', 'tabindex' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Badge CRI échappé. ?></p>
			<?php endif; ?>
			<?php if ( $cri_fb_obsolete && function_exists( 'cri_link_checker_obsolete_html' ) ) : ?>
				<p><?php echo cri_link_checker_obsolete_html( 'Page Facebook', 'cri-link-obsolete--button' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Encart échappé par le vérificateur. ?></p>
			<?php elseif ( $cri_fb ) : ?>
				<p><a class="btn btn--site btn--facebook" href="<?php echo esc_url( $cri_fb ); ?>" target="_blank" rel="noopener"><svg class="btn__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 3h-3a4 4 0 0 0-4 4v3H6v4h2v7h4v-7h3l1-4h-4V7a1 1 0 0 1 1-1h2V3z" fill="currentColor"/></svg><span>Page Facebook</span><span class="screen-reader-text"> (nouvelle fenêtre)</span></a></p>
			<?php endif; ?>
			<?php
			foreach ( array( 'theme' => 'Thèmes', 'cofinancement' => 'Co-financement', 'type_creation' => 'Type', 'nature' => 'Nature', 'pays' => 'Pays', 'langue' => 'Langues' ) as $cri_tax => $cri_tax_label ) {
					if ( 'article' === $cri_type && 'theme' === $cri_tax ) {
							continue;
					}
					$cri_terms = get_the_terms( $cri_id, $cri_tax );
					if ( ! $cri_terms || is_wp_error( $cri_terms ) ) {
							continue;
					}
					echo '<div class="chip-group"><p class="chip-group__label">' . esc_html( $cri_tax_label ) . '</p><ul class="chips">';
					foreach ( $cri_terms as $cri_term ) {
							echo '<li class="chip">';
							if ( 'pays' === $cri_tax ) {
								$cri_chip_flag = '';
								if ( 'partenaire' === get_post_type( $cri_id ) && function_exists( 'cri_partner_flag_html' ) ) {
										$cri_chip_flag = cri_partner_flag_html( $cri_id, array( 'class' => 'cri-flag--chip', 'label' => '' ) );
								} else {
										$cri_code = cri_country_code_from_term( $cri_term );
										if ( $cri_code ) {
												$cri_chip_flag = cri_flag_svg( $cri_code, array( 'class' => 'cri-flag--chip', 'label' => '' ) );
										}
								}
								if ( $cri_chip_flag ) {
										echo $cri_chip_flag; // phpcs:ignore WordPress.Security.EscapeOutput -- Drapeau local ou champ ACF.
								}
							}
							echo '<a href="' . esc_url( get_term_link( $cri_term ) ) . '">' . esc_html( $cri_term->name ) . '</a></li>';
					}
					echo '</ul></div>';
			}
			?>
		</aside>
	</div>
	<?php
	if ( 'projet' === $cri_type ) :
		$cri_partenaires = get_post_meta( $cri_id, 'partenaires', true );
		if ( ! $cri_partenaires ) {
			$cri_partenaires = cri_field( 'partenaires', $cri_id );
		}
		if ( $cri_partenaires && is_array( $cri_partenaires ) ) :
			$cri_partenaires = array_unique( array_filter( array_map( 'intval', $cri_partenaires ) ) );
			if ( $cri_partenaires ) :
				$cri_partners_query = new WP_Query(
					array(
						'post_type'      => 'partenaire',
						'post_status'    => 'publish',
						'post__in'       => array_values( $cri_partenaires ),
						'posts_per_page' => -1,
						'orderby'        => 'post__in',
					)
				);
				if ( $cri_partners_query->have_posts() ) :
					?>
					<section class="single-block single-partners" aria-labelledby="cri-projet-partenaires">
						<h2 id="cri-projet-partenaires" class="single-block__title">Partenaires</h2>
						<div class="card-grid">
							<?php while ( $cri_partners_query->have_posts() ) : $cri_partners_query->the_post(); ?>
								<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h3', 'show_desc' => false ) ); ?>
							<?php endwhile; wp_reset_postdata(); ?>
						</div>
					</section>
					<?php
				endif;
			endif;
		endif;
	endif;
	?>
	<?php
	if ( 'projet' === $cri_type ) :
		$cri_suggest_themes = wp_get_post_terms( $cri_id, 'theme', array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $cri_suggest_themes ) && $cri_suggest_themes ) :
			$cri_suggest_query = new WP_Query(
				array(
					'post_type'           => 'projet',
					'post_status'         => 'publish',
					'posts_per_page'      => 4,
					'post__not_in'        => array( $cri_id ),
					'orderby'             => 'rand',
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
					'tax_query'           => array(
						array(
							'taxonomy' => 'theme',
							'field'    => 'term_id',
							'terms'    => $cri_suggest_themes,
						),
					),
				)
			);
			if ( $cri_suggest_query->have_posts() ) :
				?>
				<section class="single-suggestions" aria-labelledby="cri-projet-suggestions">
					<h2 id="cri-projet-suggestions" class="single-block__title">Ces projets pourraient vous intéresser également</h2>
					<div class="card-grid card-grid--4">
						<?php while ( $cri_suggest_query->have_posts() ) : $cri_suggest_query->the_post(); ?>
							<?php get_template_part( 'template-parts/card', null, array( 'heading' => 'h3' ) ); ?>
						<?php endwhile; wp_reset_postdata(); ?>
					</div>
				</section>
				<?php
			endif;
		endif;
	endif;
	?>
</article>
<?php if ( comments_open() || get_comments_number() ) : comments_template(); endif; ?>

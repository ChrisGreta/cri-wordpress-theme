<?php
/**
 * Widgets de pied de page : Accès rapide et Par thèmes.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retrouve une page importée par son ancien identifiant Drupal ou son slug.
 *
 * @param int[]    $nids  Identifiants Drupal.
 * @param string[] $slugs Slugs WordPress de repli.
 * @return string URL de la page ou chaîne vide.
 */
function cri_footer_widget_page_url( $nids = array(), $slugs = array() ) {
	foreach ( $nids as $nid ) {
		$query = new WP_Query(
			array(
				'post_type'        => 'page',
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'meta_key'         => '_cri_source_nid',
				'meta_value'       => (string) $nid,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		if ( ! empty( $query->posts ) ) {
			return (string) get_permalink( (int) $query->posts[0] );
		}
	}
	foreach ( $slugs as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			return (string) get_permalink( $page );
		}
	}
	return '';
}

/**
 * Liens du widget « Accès rapide ».
 *
 * @return array<int,array{label:string,url:string}>
 */
function cri_footer_access_links() {
	$links = array();
	$links[] = array( 'label' => 'Blog', 'url' => get_post_type_archive_link( 'article' ) ? get_post_type_archive_link( 'article' ) : home_url( '/articles/' ) );
	$links[] = array( 'label' => 'Outils', 'url' => get_post_type_archive_link( 'creation' ) ? get_post_type_archive_link( 'creation' ) : home_url( '/outils/' ) );
	$links[] = array( 'label' => 'Nos projets', 'url' => get_post_type_archive_link( 'projet' ) ? get_post_type_archive_link( 'projet' ) : home_url( '/projets/' ) );
	$links[] = array( 'label' => 'Partenaires', 'url' => get_post_type_archive_link( 'partenaire' ) ? get_post_type_archive_link( 'partenaire' ) : home_url( '/partenaires/' ) );


	if ( is_user_logged_in() ) {
		$links[] = array( 'label' => 'Déconnexion', 'url' => wp_logout_url( home_url( '/' ) ) );
	} else {
		if ( get_option( 'users_can_register' ) ) {
			$links[] = array( 'label' => 'Inscription', 'url' => wp_registration_url() );
		}
		$links[] = array( 'label' => 'Connexion', 'url' => wp_login_url() );
	}

	$links[] = array( 'label' => 'Fils RSS', 'url' => get_feed_link() );

	$propos = cri_footer_widget_page_url( array( 74 ), array( 'le-laboratoire-pedagogique-du-greta-du-velay-cri', 'a-propos' ) );
	if ( $propos ) {
		$links[] = array( 'label' => 'À propos', 'url' => $propos );
	}

	$newsletter = cri_footer_widget_page_url( array( 78 ), array( 'recevoir-les-nouvelles-par-courriel', 'abonnes-newsletter' ) );
	if ( $newsletter ) {
		$links[] = array( 'label' => 'Abonnés-Newsletter', 'url' => $newsletter );
	}

	$contact = cri_footer_widget_page_url( array( 76 ), array( 'contact' ) );
	if ( $contact ) {
		$links[] = array( 'label' => 'Contact', 'url' => $contact );
	}

	$plan = cri_footer_widget_page_url( array(), array( 'plan-du-site' ) );
	if ( $plan ) {
		$links[] = array( 'label' => 'Plan du site', 'url' => $plan );
	}

	$inscrits = cri_footer_widget_page_url( array(), array( 'inscrit-e-s', 'inscrits' ) );
	if ( ! $inscrits && get_option( 'users_can_register' ) ) {
		$inscrits = wp_registration_url();
	}
	if ( $inscrits ) {
		$links[] = array( 'label' => 'Inscrit(e)s', 'url' => $inscrits );
	}

	$mentions = cri_footer_widget_page_url( array( 508 ), array( 'mentions-legales-et-politique-de-confidentialite', 'mentions-legales' ) );
	if ( $mentions ) {
		$links[] = array( 'label' => 'Mentions légales', 'url' => $mentions );
	}

	return apply_filters( 'cri_footer_access_links', $links );
}

/**
 * Rendu HTML d'une liste de liens de pied de page.
 *
 * @param array $links Liens label/url.
 * @return string
 */
function cri_footer_widget_list_html( $links ) {
	$out = '';
	foreach ( (array) $links as $link ) {
		if ( empty( $link['label'] ) || empty( $link['url'] ) ) {
			continue;
		}
		$out .= '<li><a href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a></li>';
	}
	return $out ? '<ul class="site-footer__widget-list">' . $out . '</ul>' : '';
}

/**
 * Rendu HTML du widget « Par thèmes ».
 *
 * @return string
 */
function cri_footer_themes_list_html() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'theme',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return '';
	}
	shuffle( $terms );
	$terms = array_slice( $terms, 0, 10 );
	$out = '';
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		$out .= '<li><a href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a></li>';
	}
	return $out ? '<ul class="site-footer__widget-list site-footer__widget-list--themes">' . $out . '</ul>' : '';
}

/**
 * Widget « Accès rapide ».
 */
class CRI_Footer_Access_Widget extends WP_Widget {
	/**
	 * Constructeur.
	 */
	public function __construct() {
		parent::__construct(
			'cri_footer_access',
			'CRI — Accès rapide (pied de page)',
			array( 'description' => 'Liens rapides du pied de page, adaptés au site et à la session.' )
		);
	}

	/**
	 * Affichage.
	 *
	 * @param array $args     Habillage du widget.
	 * @param array $instance Réglages du widget.
	 */
	public function widget( $args, $instance ) {
		$title = isset( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base ) : '';
		$list  = cri_footer_widget_list_html( cri_footer_access_links() );
		if ( ! $list ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Formulaire d'administration.
	 *
	 * @param array $instance Réglages du widget.
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? (string) $instance['title'] : 'Accès rapide';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">Titre</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p class="description">Les liens suivent automatiquement les archives, pages importées et la session en cours.</p>
		<?php
	}

	/**
	 * Enregistrement.
	 *
	 * @param array $new_instance Nouveaux réglages.
	 * @param array $old_instance Anciens réglages.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$instance          = $old_instance;
		$instance['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		return $instance;
	}
}

/**
 * Widget « Par thèmes ».
 */
class CRI_Footer_Themes_Widget extends WP_Widget {
	/**
	 * Constructeur.
	 */
	public function __construct() {
		parent::__construct(
			'cri_footer_themes',
			'CRI — Par thèmes (pied de page)',
			array( 'description' => 'Liste des thèmes publiés, en liens directs.' )
		);
	}

	/**
	 * Affichage.
	 *
	 * @param array $args     Habillage du widget.
	 * @param array $instance Réglages du widget.
	 */
	public function widget( $args, $instance ) {
		$title = isset( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base ) : '';
		$list  = cri_footer_themes_list_html();
		if ( ! $list ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Formulaire d'administration.
	 *
	 * @param array $instance Réglages du widget.
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? (string) $instance['title'] : 'Par thèmes';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">Titre</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p class="description">Les thèmes et leurs liens sont mis à jour automatiquement.</p>
		<?php
	}

	/**
	 * Enregistrement.
	 *
	 * @param array $new_instance Nouveaux réglages.
	 * @param array $old_instance Anciens réglages.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$instance          = $old_instance;
		$instance['title'] = isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		return $instance;
	}
}

/**
 * Déclare les deux zones de widgets du pied de page.
 */
function cri_register_footer_widget_areas() {
	register_sidebar(
		array(
			'name'          => 'Pied de page — Accès rapide',
			'id'            => 'cri-footer-access',
			'description'   => 'Liens de navigation rapide affichés au-dessus des mentions du pied de page.',
			'before_widget' => '<section id="%1$s" class="widget site-footer__widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="widget-title site-footer__widget-title">',
			'after_title'   => '</h3>',
		)
	);
	register_sidebar(
		array(
			'name'          => 'Pied de page — Par thèmes',
			'id'            => 'cri-footer-themes',
			'description'   => 'Liste des thèmes affichée dans le pied de page.',
			'before_widget' => '<section id="%1$s" class="widget site-footer__widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="widget-title site-footer__widget-title">',
			'after_title'   => '</h3>',
		)
	);
}
add_action( 'widgets_init', 'cri_register_footer_widget_areas', 10 );

/**
 * Enregistre les widgets personnalisés.
 */
function cri_register_footer_widgets() {
	register_widget( 'CRI_Footer_Access_Widget' );
	register_widget( 'CRI_Footer_Themes_Widget' );
}
add_action( 'widgets_init', 'cri_register_footer_widgets', 11 );

/**
 * Installe une seule fois les widgets par défaut dans les zones du pied de page.
 */
function cri_seed_footer_widgets() {
	if ( get_option( 'cri_footer_widgets_seeded' ) ) {
		return;
	}
	$sidebars = wp_get_sidebars_widgets();
	$changed  = false;

	if ( empty( $sidebars['cri-footer-access'] ) ) {
		$options = get_option( 'widget_cri_footer_access', array() );
		$options = is_array( $options ) ? $options : array();
		$next    = 1;
		foreach ( array_keys( $options ) as $key ) {
			if ( is_numeric( $key ) && (int) $key >= $next ) {
				$next = (int) $key + 1;
			}
		}
		$options[ $next ] = array( 'title' => 'Accès rapide' );
		$options['_multiwidget'] = 1;
		update_option( 'widget_cri_footer_access', $options );
		$sidebars['cri-footer-access'] = array( 'cri_footer_access-' . $next );
		$changed = true;
	}

	if ( empty( $sidebars['cri-footer-themes'] ) ) {
		$options = get_option( 'widget_cri_footer_themes', array() );
		$options = is_array( $options ) ? $options : array();
		$next    = 1;
		foreach ( array_keys( $options ) as $key ) {
			if ( is_numeric( $key ) && (int) $key >= $next ) {
				$next = (int) $key + 1;
			}
		}
		$options[ $next ] = array( 'title' => 'Par thèmes' );
		$options['_multiwidget'] = 1;
		update_option( 'widget_cri_footer_themes', $options );
		$sidebars['cri-footer-themes'] = array( 'cri_footer_themes-' . $next );
		$changed = true;
	}

	if ( $changed ) {
		update_option( 'sidebars_widgets', $sidebars );
	}
	update_option( 'cri_footer_widgets_seeded', 1 );
}
add_action( 'widgets_init', 'cri_seed_footer_widgets', 20 );

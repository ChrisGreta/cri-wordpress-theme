<?php
/**
 * Formulaire de contact sécurisé et page Contact.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse de destination du formulaire de contact.
 *
 * @return string
 */
function cri_contact_recipient() {
	return (string) apply_filters( 'cri_contact_recipient', 'cri@greta-auvergne.fr' );
}

/**
 * Adresse postale du CRI.
 *
 * @return array<int,string>
 */
function cri_contact_address_lines() {
	return array(
		'CRI — Greta Auvergne',
		'Agence 43',
		'27, Boulevard du Président Bertrand',
		'43003 Le Puy-en-Velay Cedex',
	);
}

/**
 * Indique si la page courante est la page Contact (slug ou nid Drupal 76).
 *
 * @param int $post_id Identifiant de page facultatif.
 * @return bool
 */
function cri_is_contact_page( $post_id = 0 ) {
	$post_id = $post_id ? (int) $post_id : (int) get_queried_object_id();
	if ( ! $post_id ) {
		return false;
	}
	if ( 'contact' === get_post_field( 'post_name', $post_id ) ) {
		return true;
	}
	return 76 === (int) get_post_meta( $post_id, '_cri_source_nid', true );
}

/**
 * URL de la page Contact publiée, avec repli sur /contact/.
 *
 * @return string
 */
function cri_contact_page_url() {
	$page = get_page_by_path( 'contact' );
	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		return (string) get_permalink( $page );
	}
	$query = new WP_Query(
		array(
			'post_type'        => 'page',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'meta_key'         => '_cri_source_nid',
			'meta_value'       => '76',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	if ( ! empty( $query->posts ) ) {
		return (string) get_permalink( (int) $query->posts[0] );
	}
	return home_url( '/contact/' );
}

/**
 * Force le gabarit page-contact.php pour la page Contact importée.
 *
 * @param string $template Gabarit choisi par WordPress.
 * @return string
 */
function cri_contact_template_include( $template ) {
	if ( is_page() && cri_is_contact_page() ) {
		$custom = locate_template( 'page-contact.php' );
		if ( $custom ) {
			return $custom;
		}
	}
	return $template;
}
add_filter( 'template_include', 'cri_contact_template_include' );

/**
 * Redirige les anciennes adresses de la page « Venir au CRI » vers Contact.
 *
 * @return void
 */
function cri_legacy_contact_redirects() {
	if ( is_admin() || wp_doing_ajax() ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
	$legacy = array( 'venir-au-cri', 'venir-au-puy', 'venir-au-puy-en-velay', 'pages/venir-au-cri', 'node/77' );
	if ( in_array( $path, $legacy, true ) ) {
		wp_safe_redirect( cri_contact_page_url(), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'cri_legacy_contact_redirects', 1 );

/**
 * Longueur d'une chaîne en caractères lorsque mbstring est disponible.
 *
 * @param string $text Texte.
 * @return int
 */
function cri_contact_length( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}

/**
 * Liste des objets proposés dans le formulaire.
 *
 * @return array<int,string>
 */
function cri_contact_subjects() {
	return array( 'Demande d’information', 'Projet ou partenariat', 'Un outil ou une création', 'Signaler une erreur', 'Autre demande' );
}

/**
 * Traite l'envoi du formulaire de contact.
 *
 * @return array{status:string,errors:array<string,string>,values:array<string,string>,notice:string}
 */
function cri_contact_handle_submission() {
	$result = array(
		'status' => 'idle',
		'errors' => array(),
		'values' => array(
			'name'    => '',
			'email'   => '',
			'subject' => '',
			'message' => '',
		),
		'notice' => '',
	);
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
		return $result;
	}
	if ( ! isset( $_POST['cri_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cri_contact_nonce'] ) ), 'cri_contact_submit' ) ) {
		$result['status'] = 'error';
		$result['errors']['form'] = 'La session a expiré. Merci de renvoyer votre message.';
		return $result;
	}
	// Piège à robots : rempli, on simule un succès sans envoyer de courriel.
	if ( ! empty( $_POST['cri_contact_website'] ) ) {
		$result['status'] = 'success';
		return $result;
	}
	$name    = isset( $_POST['cri_contact_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cri_contact_name'] ) ) : '';
	$email   = isset( $_POST['cri_contact_email'] ) ? sanitize_email( wp_unslash( $_POST['cri_contact_email'] ) ) : '';
	$subject = isset( $_POST['cri_contact_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['cri_contact_subject'] ) ) : '';
	$message = isset( $_POST['cri_contact_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cri_contact_message'] ) ) : '';
	$consent = ! empty( $_POST['cri_contact_consent'] );
	$result['values'] = array(
		'name'    => $name,
		'email'   => $email,
		'subject' => $subject,
		'message' => $message,
	);
	$subjects = cri_contact_subjects();
	if ( cri_contact_length( $name ) < 2 || cri_contact_length( $name ) > 120 ) {
		$result['errors']['name'] = 'Merci d’indiquer votre nom (2 à 120 caractères).';
	}
	if ( ! is_email( $email ) ) {
		$result['errors']['email'] = 'Merci d’indiquer une adresse électronique valide.';
	}
	if ( ! in_array( $subject, $subjects, true ) ) {
		$result['errors']['subject'] = 'Merci de choisir un objet.';
	}
	if ( cri_contact_length( $message ) < 10 || cri_contact_length( $message ) > 5000 ) {
		$result['errors']['message'] = 'Merci de rédiger votre message (10 à 5 000 caractères).';
	}
	if ( ! $consent ) {
		$result['errors']['consent'] = 'Merci de cocher la case d’accord avant l’envoi.';
	}
	$ip_raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'inconnu';
	$key    = 'cri_contact_' . md5( $ip_raw . '|' . wp_salt( 'nonce' ) );
	$count  = (int) get_transient( $key );
	if ( $count >= 3 ) {
		$result['status'] = 'error';
		$result['errors']['form'] = 'Trop de messages ont été envoyés récemment. Merci de réessayer dans un quart d’heure.';
		return $result;
	}
	if ( $result['errors'] ) {
		$result['status'] = 'error';
		return $result;
	}
	$to      = cri_contact_recipient();
	$mail_subject = 'Nouveau message depuis le site CRI — ' . $subject;
	$body = "Nom et prénom : " . $name . "\n";
	$body .= "Courriel : " . $email . "\n";
	$body .= "Objet : " . $subject . "\n\n";
	$body .= "Message :\n" . $message . "\n\n";
	$body .= "— Envoyé depuis le formulaire de contact de " . home_url( '/' ) . "\n";
	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $email,
	);
	$sent = wp_mail( $to, $mail_subject, $body, $headers );
	if ( ! $sent ) {
		$result['status'] = 'error';
		$result['errors']['form'] = 'Le message n’a pas pu être envoyé pour le moment. Merci de réessayer ou d’écrire directement à ' . cri_contact_recipient() . '.';
		return $result;
	}
	set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );
	$result['status'] = 'success';
	$result['values'] = array( 'name' => '', 'email' => '', 'subject' => '', 'message' => '' );
	$result['notice'] = 'Votre message a bien été envoyé au CRI. Une réponse vous sera adressée à l’adresse indiquée.';
	return $result;
}

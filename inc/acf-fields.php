<?php
/**
 * Champs ACF : repli PHP lorsque les fichiers JSON locaux ne sont pas chargés.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Local JSON ACF : lecture et sauvegarde dans le dossier acf-json du thème.
 */
add_filter(
	'acf/settings/save_json',
	function () {
		return get_stylesheet_directory() . '/acf-json';
	}
);
add_filter(
	'acf/settings/load_json',
	function ( $paths ) {
		$paths[] = get_stylesheet_directory() . '/acf-json';
		return array_values( array_unique( $paths ) );
	}
);

add_action(
		'acf/init',
		function () {
				if ( ! function_exists( 'acf_add_local_field_group' ) ) {
						return;
				}
				$files = array(
						array( 'key' => 'field_cri_fichiers', 'label' => 'Fichiers', 'name' => 'fichiers', 'type' => 'repeater', 'button_label' => 'Ajouter un fichier', 'sub_fields' => array(
								array( 'key' => 'field_cri_fichier_file', 'label' => 'Fichier', 'name' => 'fichier', 'type' => 'file', 'return_format' => 'id', 'required' => 1 ),
								array( 'key' => 'field_cri_fichier_desc', 'label' => 'Description', 'name' => 'description', 'type' => 'text' ),
						) ),
						array( 'key' => 'field_cri_description_courte', 'label' => 'Description courte', 'name' => 'description_courte', 'type' => 'textarea', 'rows' => 2 ),
						array( 'key' => 'field_cri_credit', 'label' => 'Crédit', 'name' => 'credit', 'type' => 'text' ),
						array( 'key' => 'field_cri_site_web', 'label' => 'Site web', 'name' => 'site_web', 'type' => 'url' ),
						array( 'key' => 'field_cri_projet_lie', 'label' => 'Projet lié', 'name' => 'projet_lie', 'type' => 'relationship', 'post_type' => array( 'projet' ), 'return_format' => 'id' ),
				);
				$groups = array(
						'projet' => array(
								array( 'key' => 'field_cri_projet_logo_explicite', 'label' => 'Logo explicite', 'name' => 'logo_explicite', 'type' => 'select', 'choices' => array( 'logo_explicite' => 'Logo explicite', 'logo_nonexplicite' => 'Logo non explicite', 'logo_absent' => 'Sans logo' ) ),
								array( 'key' => 'field_cri_projet_statut', 'label' => 'Statut', 'name' => 'statut', 'type' => 'select', 'choices' => array( 'en_cours' => 'En cours', 'termine' => 'Terminé' ) ),
								array( 'key' => 'field_cri_projet_heberge_cri', 'label' => 'Site hébergé par le CRI', 'name' => 'heberge_cri', 'type' => 'checkbox', 'choices' => array( '1' => 'Oui — le CRI héberge ce site' ), 'layout' => 'vertical', 'return_format' => 'value' ),
								array( 'key' => 'field_cri_projet_periode', 'label' => 'Période', 'name' => 'periode', 'type' => 'text' ),
								array( 'key' => 'field_cri_projet_partenaires', 'label' => 'Partenaires', 'name' => 'partenaires', 'type' => 'relationship', 'post_type' => array( 'partenaire' ), 'return_format' => 'id' ),
								array( 'key' => 'field_cri_projet_facebook_page', 'label' => 'Page Facebook', 'name' => 'facebook_page', 'type' => 'url' ),
								array( 'key' => 'field_cri_projet_linkedin_page', 'label' => 'Page LinkedIn', 'name' => 'linkedin_page', 'type' => 'url' ),
								array( 'key' => 'field_cri_projet_youtube_url', 'label' => 'Chaîne YouTube', 'name' => 'youtube_url', 'type' => 'url' ),
								array( 'key' => 'field_cri_projet_lien_livrable', 'label' => 'Lien du livrable', 'name' => 'lien_livrable', 'type' => 'url' ),
						),
						'article' => array(
								array( 'key' => 'field_cri_actu_date', 'label' => 'Date (article ou événement)', 'name' => 'date_actu', 'type' => 'text' ),
								array( 'key' => 'field_cri_actu_fin', 'label' => 'Date de fin', 'name' => 'date_fin', 'type' => 'text' ),
						),
						'creation' => array(),
						'collaborateur' => array(),
						'partenaire' => array(
								array( 'key' => 'field_cri_partenaire_description', 'label' => 'Description', 'name' => 'description', 'type' => 'textarea', 'rows' => 4 ),
								array( 'key' => 'field_cri_partenaire_account', 'label' => 'Compte utilisateur', 'name' => 'account', 'type' => 'user', 'return_format' => 'array' ),
								array( 'key' => 'field_cri_partenaire_contact_name', 'label' => 'Nom du contact', 'name' => 'contact-name', 'type' => 'text' ),
								array( 'key' => 'field_cri_partenaire_function', 'label' => 'Fonction', 'name' => 'function', 'type' => 'text' ),
								array( 'key' => 'field_cri_partenaire_contact_mail', 'label' => 'E-mail du contact', 'name' => 'contact_mail', 'type' => 'text' ),
								array( 'key' => 'field_cri_partenaire_website', 'label' => 'Site web', 'name' => 'website', 'type' => 'url' ),
								array( 'key' => 'field_cri_partenaire_facebook_page', 'label' => 'Page Facebook', 'name' => 'facebook_page', 'type' => 'url' ),
								array( 'key' => 'field_cri_partenaire_logo', 'label' => 'Logo', 'name' => 'logo', 'type' => 'image', 'return_format' => 'url' ),
								array( 'key' => 'field_cri_partenaire_flag_svg', 'label' => 'Drapeau (SVG)', 'name' => 'flag-svg', 'type' => 'image', 'return_format' => 'url' ),
						),
				);
				foreach ( $groups as $post_type => $extra ) {
						$fields = array_merge( $extra, array( $files[1], $files[2], $files[3] ) );
						if ( 'projet' === $post_type ) {
								$fields = array_merge( $fields, array( $files[0] ) );
						} else {
								$fields = array_merge( $fields, array( $files[4], $files[0] ) );
						}
						if ( 'partenaire' === $post_type ) {
								$fields = $extra;
						}
						$group_key = 'group_cri_' . $post_type;
						if ( function_exists( 'acf_get_local_field_group' ) && acf_get_local_field_group( $group_key ) ) {
								continue;
						}
						acf_add_local_field_group(
								array(
										'key'      => $group_key,
										'title'    => 'Champs CRI — ' . cri_type_label( $post_type ),
										'fields'   => $fields,
										'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $post_type ) ) ),
								)
						);
				}
		}
);


/**
 * Affiche dans le champ ACF « Site web » l’URL historique des contenus importés.
 *
 * @param mixed  $value   Valeur du champ.
 * @param int    $post_id Identifiant du contenu.
 * @param array  $field   Définition du champ.
 * @return mixed
 */
function cri_acf_load_site_web_legacy( $value, $post_id, $field ) {
	if ( null !== $value && false !== $value && '' !== trim( (string) $value ) ) {
		return $value;
	}
	$post_type = get_post_type( $post_id );
	if ( ! in_array( $post_type, array( 'projet', 'article', 'creation', 'collaborateur' ), true ) ) {
		return $value;
	}
	$legacy = get_post_meta( $post_id, 'website', true );
	if ( ! $legacy && 'projet' === $post_type ) {
		$legacy = get_post_meta( $post_id, 'site_web_projet', true );
	}
	return $legacy ? $legacy : $value;
}
add_filter( 'acf/load_value/name=site_web', 'cri_acf_load_site_web_legacy', 10, 3 );

/**
 * Synchronise la méta historique « website » quand le champ Site web est enregistré.
 *
 * @param int $post_id Identifiant du contenu.
 * @return void
 */
function cri_acf_sync_site_web_legacy( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$post_type = get_post_type( $post_id );
	if ( ! in_array( $post_type, array( 'projet', 'article', 'creation', 'collaborateur' ), true ) ) {
		return;
	}
	$site = get_post_meta( $post_id, 'site_web', true );
	if ( $site ) {
		update_post_meta( $post_id, 'website', $site );
		if ( 'projet' === $post_type ) {
			delete_post_meta( $post_id, 'site_web_projet' );
		}
	} else {
		delete_post_meta( $post_id, 'website' );
		if ( 'projet' === $post_type ) {
			delete_post_meta( $post_id, 'site_web_projet' );
		}
	}
}
add_action( 'acf/save_post', 'cri_acf_sync_site_web_legacy', 20 );

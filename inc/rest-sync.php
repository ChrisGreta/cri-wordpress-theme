<?php
/**
 * Synchronisation entrante des livrables envoyés par les sites de projets
 * Erasmus+ (plugin erasmus-project-core).
 *
 * Route : POST /wp-json/cri/v1/projets/<id>/livrables
 * Authentification : mot de passe d'application WordPress (compte autorisé
 * à modifier le projet). Les fichiers envoyés sont ajoutés au répéteur ACF
 * « fichiers » du projet, sans doublon grâce à une correspondance stockée
 * dans la meta _epc_cri_epc_deliverables.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Déclare la route REST d'envoi des livrables.
 */
function cri_epc_register_deliverables_route() {
	register_rest_route(
		'cri/v1',
		'/projets/(?P<id>\d+)/livrables',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'permission_callback' => 'cri_epc_can_push_deliverables',
			'callback'            => 'cri_epc_receive_deliverables',
		)
	);
}
add_action( 'rest_api_init', 'cri_epc_register_deliverables_route' );

/**
 * Vérifie que l'utilisateur authentifié peut modifier le projet cible.
 *
 * @param WP_REST_Request $request Requête.
 * @return true|WP_Error
 */
function cri_epc_can_push_deliverables( $request ) {
	$post_id = absint( $request['id'] );
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'cri_epc_unauthorized', 'Authentification requise.', array( 'status' => 401 ) );
	}
	if ( 'projet' !== get_post_type( $post_id ) ) {
		return new WP_Error( 'cri_epc_not_found', 'Projet introuvable.', array( 'status' => 404 ) );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new WP_Error( 'cri_epc_forbidden', 'Droits insuffisants sur ce projet.', array( 'status' => 403 ) );
	}
	return true;
}

/**
 * Télécharge le fichier d'un livrable et le crée dans la médiathèque du site CRI.
 *
 * @param string $file_url   URL du fichier sur le sous-site Erasmus.
 * @param string $filename   Nom du fichier.
 * @param string $title      Titre du livrable.
 * @param int    $project_id Projet CRI parent.
 * @return int|WP_Error Identifiant de la pièce jointe ou erreur.
 */
function cri_epc_download_deliverable_file( $file_url, $filename, $title, $project_id ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$filename = sanitize_file_name( wp_basename( (string) $filename ) );
	if ( '' === $filename ) {
		$filename = 'livrable-' . absint( $project_id ) . '.pdf';
	}
	$allowed = array( 'pdf', 'doc', 'docx', 'odt', 'rtf', 'ppt', 'pptx', 'odp', 'xls', 'xlsx', 'ods', 'csv', 'zip', 'png', 'jpg', 'jpeg', 'webp' );
	$ext     = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, $allowed, true ) ) {
		return new WP_Error( 'cri_epc_type', 'Format de fichier non accepté : ' . $ext . '.' );
	}

	$tmp = download_url( $file_url, 90 );
	if ( is_wp_error( $tmp ) ) {
		return $tmp;
	}
	$attachment_id = media_handle_sideload(
		array(
			'name'     => $filename,
			'tmp_name' => $tmp,
		),
		$project_id,
		$title
	);
	if ( is_wp_error( $attachment_id ) ) {
		if ( is_string( $tmp ) && file_exists( $tmp ) ) {
			@unlink( $tmp );
		}
		return $attachment_id;
	}
	update_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', $title );
	update_post_meta( (int) $attachment_id, '_cri_epc_source_url', esc_url_raw( $file_url ) );
	return (int) $attachment_id;
}

/**
 * Enregistre les lignes du répéteur ACF « fichiers » du projet.
 *
 * @param int   $project_id Projet CRI.
 * @param array $rows       Lignes (fichier, description).
 */
function cri_epc_save_fichiers_rows( $project_id, $rows ) {
	$rows = array_values( $rows );
	if ( function_exists( 'update_field' ) ) {
		$saved = update_field( 'field_cri_fichiers', $rows, $project_id );
		if ( false !== $saved ) {
			return;
		}
	}
	update_post_meta( $project_id, 'fichiers', count( $rows ) );
	foreach ( $rows as $index => $row ) {
		update_post_meta( $project_id, 'fichiers_' . $index . '_fichier', isset( $row['fichier'] ) ? absint( $row['fichier'] ) : 0 );
		update_post_meta( $project_id, 'fichiers_' . $index . '_description', isset( $row['description'] ) ? (string) $row['description'] : '' );
	}
}

/**
 * Reçoit les livrables d'un sous-site Erasmus+ et les rattache au projet.
 *
 * @param WP_REST_Request $request Requête JSON.
 * @return WP_REST_Response|WP_Error
 */
function cri_epc_receive_deliverables( $request ) {
	$project_id   = absint( $request['id'] );
	$deliverables = $request->get_param( 'deliverables' );
	$source       = esc_url_raw( (string) $request->get_param( 'source' ), array( 'http', 'https' ) );
	if ( ! is_array( $deliverables ) ) {
		return new WP_Error( 'cri_epc_invalid', 'Liste de livrables invalide.', array( 'status' => 400 ) );
	}
	if ( count( $deliverables ) > 100 ) {
		return new WP_Error( 'cri_epc_too_many', 'Trop de livrables dans une même requête.', array( 'status' => 400 ) );
	}
	$source_host = strtolower( (string) wp_parse_url( $source, PHP_URL_HOST ) );
	if ( 0 === strpos( $source_host, 'www.' ) ) {
		$source_host = substr( $source_host, 4 );
	}

	$existing = function_exists( 'cri_field_rows' ) ? cri_field_rows( 'fichiers', $project_id ) : array();
	$rows     = array();
	foreach ( $existing as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$fid = isset( $row['fichier'] ) ? $row['fichier'] : 0;
		if ( is_array( $fid ) && isset( $fid['ID'] ) ) {
			$fid = $fid['ID'];
		} elseif ( is_array( $fid ) && isset( $fid['id'] ) ) {
			$fid = $fid['id'];
		}
		$fid = absint( $fid );
		if ( ! $fid ) {
			continue;
		}
		$rows[] = array(
			'fichier'     => $fid,
			'description' => isset( $row['description'] ) ? (string) $row['description'] : '',
		);
	}

	$map   = get_post_meta( $project_id, '_epc_cri_epc_deliverables', true );
	$map   = is_array( $map ) ? $map : array();
	$stats = array( 'added' => 0, 'updated' => 0, 'unchanged' => 0, 'errors' => array() );
	$rows_changed = false;

	foreach ( $deliverables as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$key  = isset( $item['key'] ) ? sanitize_key( (string) $item['key'] ) : '';
		$title = isset( $item['title'] ) ? sanitize_text_field( (string) $item['title'] ) : '';
		if ( '' === $key || '' === $title ) {
			continue;
		}
		$desc      = isset( $item['description'] ) ? sanitize_text_field( (string) $item['description'] ) : '';
		$file_url  = isset( $item['file_url'] ) ? esc_url_raw( (string) $item['file_url'], array( 'http', 'https' ) ) : '';
		$file_hash = isset( $item['file_hash'] ) ? sanitize_text_field( (string) $item['file_hash'] ) : '';
		$filename  = isset( $item['filename'] ) ? sanitize_file_name( (string) $item['filename'] ) : '';
		if ( '' === $file_url || '' === $file_hash ) {
			$stats['errors'][] = $title . ' : fichier manquant.';
			continue;
		}
		$file_host = strtolower( (string) wp_parse_url( $file_url, PHP_URL_HOST ) );
		if ( 0 === strpos( $file_host, 'www.' ) ) {
			$file_host = substr( $file_host, 4 );
		}
		if ( '' === $source_host || $file_host !== $source_host ) {
			$stats['errors'][] = $title . ' : le fichier doit être hébergé sur le sous-site source.';
			continue;
		}

		$entry         = isset( $map[ $key ] ) && is_array( $map[ $key ] ) ? $map[ $key ] : array();
		$old_id        = isset( $entry['attachment_id'] ) ? absint( $entry['attachment_id'] ) : 0;
		$had_entry     = $old_id > 0;
		$attachment_id = $old_id;
		$same_file     = $old_id > 0 && 'attachment' === get_post_type( $old_id ) && isset( $entry['hash'] ) && hash_equals( (string) $entry['hash'], $file_hash );
		$item_changed  = false;

		if ( ! $same_file ) {
			$new_id = cri_epc_download_deliverable_file( $file_url, $filename, $title, $project_id );
			if ( is_wp_error( $new_id ) ) {
				$stats['errors'][] = $title . ' : ' . $new_id->get_error_message();
				continue;
			}
			$attachment_id = (int) $new_id;
			$item_changed  = true;
			$replaced      = false;
			if ( $old_id ) {
				foreach ( $rows as $index => $row ) {
					if ( (int) $row['fichier'] === $old_id ) {
						$rows[ $index ]['fichier'] = $attachment_id;
						$replaced                  = true;
						break;
					}
				}
			}
			if ( ! $replaced ) {
				$rows[] = array(
					'fichier'     => $attachment_id,
					'description' => '',
				);
			}
		}

		$row_index = -1;
		foreach ( $rows as $index => $row ) {
			if ( (int) $row['fichier'] === (int) $attachment_id ) {
				$row_index = $index;
				break;
			}
		}
		if ( $row_index < 0 ) {
			$rows[]    = array(
				'fichier'     => (int) $attachment_id,
				'description' => '',
			);
			$row_index = count( $rows ) - 1;
			$item_changed = true;
		}
		$new_desc = $title;
		if ( '' !== $desc && $desc !== $title ) {
			$new_desc .= ' — ' . $desc;
		}
		if ( $rows[ $row_index ]['description'] !== $new_desc ) {
			$rows[ $row_index ]['description'] = $new_desc;
			$item_changed = true;
		}

		$map[ $key ] = array(
			'attachment_id' => (int) $attachment_id,
			'hash'          => $file_hash,
			'title'         => $title,
			'source'        => $source,
			'updated'       => time(),
		);
		if ( $had_entry ) {
			if ( $item_changed ) {
				$stats['updated']++;
			} else {
				$stats['unchanged']++;
			}
		} else {
			$stats['added']++;
		}
		if ( $item_changed ) {
			$rows_changed = true;
		}
	}

	if ( $rows_changed ) {
		cri_epc_save_fichiers_rows( $project_id, $rows );
	}
	update_post_meta( $project_id, '_epc_cri_epc_deliverables', $map );
	update_post_meta(
		$project_id,
		'_epc_cri_last_epc_sync',
		array(
			'time'   => time(),
			'source' => $source,
			'stats'  => $stats,
		)
	);
	return rest_ensure_response(
		array(
			'success'    => empty( $stats['errors'] ),
			'project_id' => $project_id,
			'stats'      => $stats,
		)
	);
}

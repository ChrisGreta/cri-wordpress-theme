<?php
/**
 * Vérificateur de liens des contenus et des sites web partenaires.
 *
 * Analyse les liens hypertextes du contenu éditorial et les champs d'URL
 * (site web, page Facebook) des types de contenus, signale les liens cassés,
 * invalides ou redirigés, récupère les anciens médias Drupal manquants, puis permet de filtrer et de revérifier les contenus.
 *
 * @package cri-wordpress-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Types de contenus soumis au vérificateur de liens.
 *
 * @return array<string,string> Clé : type de contenu, valeur : libellé.
 */
function cri_link_checker_post_types() {
	return apply_filters(
		'cri_link_checker_post_types',
		array(
			'page'          => 'Pages',
			'article'       => 'Articles',
			'projet'        => 'Projets',
			'creation'      => 'Outils et créations',
			'partenaire'    => 'Partenaires',
			'collaborateur' => 'Collaborateurs',
		)
	);
}

/**
 * Statuts de contenus analysés.
 *
 * @return string[]
 */
function cri_link_checker_post_statuses() {
	return array( 'publish', 'future', 'draft', 'pending', 'private' );
}

/**
 * Champs de métadonnées contenant une URL à vérifier.
 *
 * @param string $post_type Type de contenu.
 * @return array<string,string> Clé de méta => libellé affiché.
 */
function cri_link_checker_meta_fields( $post_type = '' ) {
	$fields = array(
		'website'         => 'Site web',
		'site_web'        => 'Site web (champ ACF)',
		'site_web_projet' => 'Site web du projet',
		'facebook_page'   => 'Page Facebook',
		'linkedin_page'   => 'Page LinkedIn',
		'youtube_url'     => 'Chaîne YouTube',
	);
	return apply_filters( 'cri_link_checker_meta_fields', $fields, $post_type );
}

/**
 * Feuille de style des écrans d'administration du vérificateur.
 *
 * @return string
 */
function cri_link_checker_admin_css() {
	return <<<'CSS'
.cri-lc-wrap .cri-lc-tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:1rem 0 1.1rem}
.cri-lc-tab{display:inline-flex;align-items:center;gap:.4rem;padding:.4rem .7rem;border:1px solid #c3c4c7;border-radius:4px;background:#fff;text-decoration:none;color:#1d2327;font-size:13px;font-weight:600}
.cri-lc-tab:hover{background:#f6f7f7;color:#135e96}
.cri-lc-tab.is-active{background:#2271b1;border-color:#2271b1;color:#fff}
.cri-lc-tab .cri-lc-tab-count{display:inline-flex;align-items:center;justify-content:center;min-width:1.5rem;height:1.35rem;padding:0 .3rem;border-radius:999px;background:rgba(0,0,0,.08);font-size:11px;line-height:1}
.cri-lc-tab.is-active .cri-lc-tab-count{background:rgba(255,255,255,.22)}
.cri-lc-toolbar{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem;margin:0 0 1rem}
.cri-lc-toolbar form{display:flex;flex-wrap:wrap;align-items:center;gap:.4rem;margin:0 0 0 auto}
.cri-lc-recheck{display:inline-flex;align-items:center;gap:.35rem;font-size:13px;color:#1d2327;white-space:nowrap}
.cri-lc-progress{display:flex;flex-direction:column;gap:.35rem;margin:0 0 1rem;padding:.8rem 1rem;background:#fff;border:1px solid #c3c4c7;border-radius:4px;max-width:760px}
.cri-lc-progress[hidden]{display:none}
.cri-lc-progress__track{height:10px;background:#dcdcde;border-radius:999px;overflow:hidden}
.cri-lc-progress__bar{height:100%;width:0;background:#2271b1;transition:width .2s ease}
.cri-lc-progress__text{margin:0;font-size:13px;color:#1d2327}
.cri-lc-table{table-layout:auto}
.cri-lc-table .cri-lc-col-title{width:44%}
.cri-lc-table .cri-lc-col-status{width:13%}
.cri-lc-table .cri-lc-col-count{width:9%}
.cri-lc-table .cri-lc-col-date{width:15%}
.cri-lc-table .cri-lc-col-actions{width:19%}
.cri-lc-item-title{display:block;font-size:14px;line-height:1.35}
.cri-lc-item-meta{display:block;margin-top:.2rem;color:#646970;font-size:12px}
.cri-lc-badge{display:inline-block;padding:.22rem .5rem;border-radius:999px;font-size:12px;font-weight:700;line-height:1.35;white-space:nowrap}
.cri-lc-badge--broken{background:#fcf0f1;color:#8a2424;border:1px solid #d63638}
.cri-lc-badge--timeout{background:#f0f6fc;color:#0a4b78;border:1px solid #72aee6}
.cri-lc-badge--redirect{background:#fef6e7;color:#7a4b00;border:1px solid #dba617}
.cri-lc-badge--fixed{background:#e7f5ff;color:#0a4b78;border:1px solid #2271b1}
.cri-lc-badge--ok{background:#edfaef;color:#1e6b2e;border:1px solid #00a32a}
.cri-lc-badge--manual_ok{background:#e7f5ff;color:#0a4b78;border:1px solid #2271b1}
.cri-lc-badge--none{background:#f0f0f1;color:#50575e;border:1px solid #c3c4c7}
.cri-lc-badge--unchecked{background:#f0f6fc;color:#0a4b78;border:1px solid #72aee6}
.cri-lc-count{font-variant-numeric:tabular-nums}
.cri-lc-details{margin-top:.45rem}
.cri-lc-details summary{cursor:pointer;color:#2271b1;font-size:12px;font-weight:600}
.cri-lc-links{margin:.45rem 0 0;padding:0;list-style:none;border:1px solid #dcdcde;border-radius:4px;background:#f6f7f7;max-height:260px;overflow:auto}
.cri-lc-link{padding:.45rem .6rem;border-bottom:1px solid #dcdcde;font-size:12px;line-height:1.45}
.cri-lc-link:last-child{border-bottom:0}
.cri-lc-link__state{display:inline-block;margin-right:.35rem;padding:.08rem .38rem;border-radius:3px;font-weight:700}
.cri-lc-link--ok .cri-lc-link__state{background:#edfaef;color:#1e6b2e}
.cri-lc-link--redirect .cri-lc-link__state{background:#fef6e7;color:#7a4b00}
.cri-lc-link--timeout .cri-lc-link__state{background:#f0f6fc;color:#0a4b78}
.cri-lc-link--expired .cri-lc-link__state{background:#f0f0f1;color:#50575e}
.cri-lc-link--broken .cri-lc-link__state,.cri-lc-link--invalid .cri-lc-link__state{background:#fcf0f1;color:#8a2424}
.cri-lc-link--replaced .cri-lc-link__state{background:#edfaef;color:#1e6b2e}
.cri-lc-link--manual_ok .cri-lc-link__state{background:#e7f5ff;color:#0a4b78;border:1px solid #2271b1}
.cri-lc-link__actions{display:flex;flex-wrap:wrap;gap:.3rem;margin-top:.35rem}
.cri-lc-manual-actions{display:inline-flex;flex-wrap:wrap;gap:.3rem;align-items:center}
.cri-lc-link__actions .button{font-size:11px;line-height:1.5;min-height:24px;padding:0 .45rem}
.cri-lc-manual--validate{border-color:#00a32a !important;color:#1e6b2e !important}
.cri-lc-manual--invalidate{border-color:#d63638 !important;color:#8a2424 !important}
.cri-lc-manual-dialog{width:min(36rem,calc(100vw - 2rem));max-width:36rem;padding:1.25rem;border:1px solid #c3c4c7;border-radius:8px;box-shadow:0 12px 32px rgba(0,0,0,.25)}
.cri-lc-manual-dialog::backdrop{background:rgba(29,35,39,.55)}
.cri-lc-manual-dialog h2{margin:0 0 .6rem;font-size:1.15rem}
.cri-lc-manual-dialog p{margin:.4rem 0 .75rem}
.cri-lc-manual-dialog label{display:block;font-weight:600;margin:.75rem 0 .3rem}
.cri-lc-manual-dialog input[type=url]{width:100%}
.cri-lc-manual-dialog__current{word-break:break-all;font-size:12px;color:#50575e;background:#f6f7f7;border:1px solid #dcdcde;border-radius:4px;padding:.45rem .6rem;margin:.3rem 0 .8rem}
.cri-lc-manual-dialog__actions{display:flex;flex-wrap:wrap;gap:.5rem;justify-content:flex-end;margin-top:1rem}
.cri-lc-url{word-break:break-all;background:transparent;padding:0;font-size:12px}
.cri-lc-code,.cri-lc-source,.cri-lc-error,.cri-lc-target{display:inline-block;margin-left:.35rem;color:#50575e}
.cri-lc-error{color:#8a2424}
.cri-lc-link--timeout .cri-lc-error{color:#50575e}
.cri-lc-target{word-break:break-all}
.cri-lc-actions{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center}
.cri-lc-admin-column{white-space:nowrap}
.cri-lc-dashboard__lead{max-width:920px}
.cri-lc-summary-line{margin:1rem 0;padding:.75rem 1rem;max-width:920px;background:#fff;border:1px solid #c3c4c7;border-left:4px solid #067BA8;border-radius:4px;font-size:15px}
.cri-lc-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:1rem 0;max-width:1100px}
.cri-lc-stat{display:flex;flex-direction:column;gap:.2rem;background:#fff;border:1px solid #c3c4c7;border-left:4px solid #067BA8;border-radius:4px;padding:.8rem 1rem}
.cri-lc-stat__label{color:#50575e;font-size:12px;font-weight:700;letter-spacing:.02em;text-transform:uppercase}
.cri-lc-stat__value{color:#1d2327;font-size:28px;font-weight:700;line-height:1.2;font-variant-numeric:tabular-nums}
.cri-lc-stat__hint{color:#646970;font-size:12px}
.cri-lc-stat--ok{border-left-color:#00a32a}
.cri-lc-stat--warn{border-left-color:#dba617}
.cri-lc-stat--gray{border-left-color:#8c8f94}
.cri-lc-rate{display:flex;align-items:center;gap:.8rem;max-width:920px;margin:1rem 0}
.cri-lc-rate__track{flex:1;height:16px;background:#dcdcde;border-radius:999px;overflow:hidden}
.cri-lc-rate__bar{height:100%;background:linear-gradient(90deg,#067BA8,#00a32a);border-radius:999px}
.cri-lc-rate__label{font-size:14px;white-space:nowrap}
.cri-lc-dashboard h2{margin-top:1.8rem}
.cri-lc-dashboard-table-wrap{overflow-x:auto;max-width:100%}
.cri-lc-dashboard-table{min-width:1150px;table-layout:auto}
.cri-lc-dashboard-table th.num,.cri-lc-dashboard-table td.num{text-align:right;white-space:nowrap}
.cri-lc-dashboard-table td.cri-lc-rate-cell{min-width:120px}
.cri-lc-mini-rate{display:block;height:6px;margin-top:3px;background:#dcdcde;border-radius:999px;overflow:hidden}
.cri-lc-mini-rate span{display:block;height:100%;background:#00a32a;border-radius:999px}
CSS;
}

/**
 * Indique si l'écran d'administration courant relève du vérificateur.
 *
 * @return bool
 */
function cri_link_checker_is_admin_screen() {
	if ( ! is_admin() ) {
		return false;
	}
	$types  = cri_link_checker_post_types();
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'edit' === $screen->base && isset( $types[ $screen->post_type ] ) ) {
		return true;
	}
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'cri-link-dashboard' === $page ) {
		return true;
	}
	if ( 0 === strpos( $page, 'cri-link-checker-' ) ) {
		$type = substr( $page, strlen( 'cri-link-checker-' ) );
		return isset( $types[ $type ] );
	}
	return false;
}

/**
 * Ajoute la feuille de style du vérificateur dans l'administration.
 */
function cri_link_checker_admin_style() {
	if ( cri_link_checker_is_admin_screen() ) {
		echo '<style id="cri-lc-admin-css">' . cri_link_checker_admin_css() . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'admin_head', 'cri_link_checker_admin_style' );

/**
 * Ajoute le sous-menu « Vérifier Liens 🖇️ » à chaque type de contenu.
 */
function cri_link_checker_admin_menu() {
	foreach ( cri_link_checker_post_types() as $type => $label ) {
		$object = get_post_type_object( $type );
		if ( ! $object ) {
			continue;
		}
		$parent = 'edit.php?post_type=' . $type;
		$cap    = ! empty( $object->cap->edit_posts ) ? $object->cap->edit_posts : 'edit_posts';
		add_submenu_page(
			$parent,
			'Vérifier Liens 🖇️ — ' . $label,
			'Vérifier Liens 🖇️',
			$cap,
			'cri-link-checker-' . $type,
			function () use ( $type, $label ) {
				cri_link_checker_render_page( $type, $label );
			}
		);
	}
	add_menu_page(
		'Tableau de bord des liens',
		'Liens corrigés',
		'edit_posts',
		'cri-link-dashboard',
		'cri_link_checker_render_dashboard',
		'dashicons-admin-links',
		26
	);
}
add_action( 'admin_menu', 'cri_link_checker_admin_menu', 20 );

/**
 * Collecte les liens d'un contenu : liens du corps et champs d'URL.
 *
 * @param WP_Post $post Contenu.
 * @return array<string,array{url:string,sources:string[]}>
 */
function cri_link_checker_collect_links( $post ) {
	$found = array();
	$add   = static function ( $raw, $source ) use ( &$found ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return;
		}
		$raw = html_entity_decode( $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$raw = trim( $raw );
		if ( '' === $raw || 0 === strpos( $raw, '#' ) ) {
			return;
		}
		if ( preg_match( '/^(?:mailto|tel|javascript|data|skype|sms):/i', $raw ) ) {
			return;
		}
		$key = strtolower( $raw );
		if ( ! isset( $found[ $key ] ) ) {
			$found[ $key ] = array( 'url' => $raw, 'sources' => array() );
		}
		if ( ! in_array( $source, $found[ $key ]['sources'], true ) ) {
			$found[ $key ]['sources'][] = $source;
		}
	};

	$content = (string) $post->post_content;
	if ( '' !== $content && preg_match_all( '/<a\b[^>]*?\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $content, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$value = '';
			if ( isset( $match[1] ) && '' !== $match[1] ) {
				$value = $match[1];
			} elseif ( isset( $match[2] ) && '' !== $match[2] ) {
				$value = $match[2];
			} elseif ( isset( $match[3] ) ) {
				$value = $match[3];
			}
			$add( $value, 'Contenu' );
		}
	}

	foreach ( cri_link_checker_meta_fields( $post->post_type ) as $key => $label ) {
		$value = get_post_meta( $post->ID, $key, true );
		if ( is_array( $value ) ) {
			if ( isset( $value['url'] ) ) {
				$add( $value['url'], $label );
			} else {
				foreach ( $value as $part ) {
					if ( is_scalar( $part ) ) {
						$add( (string) $part, $label );
					}
				}
			}
		} elseif ( is_scalar( $value ) ) {
			$add( (string) $value, $label );
		}
	}

	return $found;
}

/**
 * Normalise et valide une URL avant vérification.
 *
 * @param string $raw     URL telle que saisie.
 * @param int    $post_id Contenu d'origine.
 * @return array{status:string,target?:string,error?:string}
 */
function cri_link_checker_prepare_url( $raw, $post_id = 0 ) {
	$raw = trim( html_entity_decode( (string) $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	if ( '' === $raw ) {
		return array( 'status' => 'invalid', 'error' => 'Lien vide.' );
	}
	if ( 0 === strpos( $raw, '#' ) || preg_match( '/^(?:mailto|tel|javascript|data|skype|sms):/i', $raw ) ) {
		return array( 'status' => 'skipped' );
	}
	$scheme = strtolower( (string) wp_parse_url( $raw, PHP_URL_SCHEME ) );
	if ( '' !== $scheme && ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return array( 'status' => 'skipped' );
	}
	$target = $raw;
	if ( 0 === strpos( $target, '//' ) ) {
		$target = 'https:' . $target;
	} elseif ( 0 === strpos( $target, '/' ) ) {
		$target = home_url( $target );
	} elseif ( '' === $scheme ) {
		if ( preg_match( '/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(?:[\/?#]|$)/i', $target ) ) {
			return array( 'status' => 'invalid', 'error' => 'Protocole manquant (http:// ou https://).' );
		}
		$base = get_permalink( $post_id );
		if ( $base ) {
			$target = WP_Http::make_absolute_url( $target, $base );
		} else {
			$target = home_url( '/' . ltrim( $target, '/' ) );
		}
	}
	$parts = wp_parse_url( $target );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
		return array( 'status' => 'invalid', 'error' => 'Adresse mal formée.' );
	}
	return array( 'status' => 'ok', 'target' => $target );
}

/**
 * Indique si une redirection ne change que le protocole HTTP vers HTTPS.
 *
 * @param string $from URL d'origine.
 * @param string $to   URL finale.
 * @return bool
 */
function cri_link_checker_is_https_upgrade( $from, $to ) {
	$a = wp_parse_url( $from );
	$b = wp_parse_url( $to );
	if ( ! is_array( $a ) || ! is_array( $b ) || empty( $a['host'] ) || empty( $b['host'] ) ) {
		return false;
	}
	$sa = isset( $a['scheme'] ) ? strtolower( (string) $a['scheme'] ) : '';
	$sb = isset( $b['scheme'] ) ? strtolower( (string) $b['scheme'] ) : '';
	if ( 'http' !== $sa || 'https' !== $sb ) {
		return false;
	}
	if ( strtolower( (string) $a['host'] ) !== strtolower( (string) $b['host'] ) ) {
		return false;
	}
	$pa = untrailingslashit( isset( $a['path'] ) ? (string) $a['path'] : '' );
	$pb = untrailingslashit( isset( $b['path'] ) ? (string) $b['path'] : '' );
	$qa = isset( $a['query'] ) ? (string) $a['query'] : '';
	$qb = isset( $b['query'] ) ? (string) $b['query'] : '';
	return $pa === $pb && $qa === $qb;
}

/**
 * Indique si une erreur réseau correspond à un domaine introuvable ou expiré.
 *
 * @param string $error Message d'erreur WP_Error.
 * @return bool
 */
function cri_link_checker_is_expired_domain_error( $error ) {
	$error = strtolower( trim( (string) $error ) );
	if ( '' === $error ) {
		return false;
	}
	$needles = array(
		'could not resolve host',
		"couldn't resolve host",
		'name or service not known',
		'nodename nor servname provided',
		'no address associated',
		'no such host',
		'getaddrinfo',
		'bad hostname',
		'curl error 6',
	);
	$matched = false;
	foreach ( $needles as $needle ) {
		if ( false !== strpos( $error, $needle ) ) {
			$matched = true;
			break;
		}
	}
	return (bool) apply_filters( 'cri_link_checker_expired_domain_error', $matched, $error );
}

/**
 * Indique si une erreur réseau correspond à un délai d'attente dépassé.
 *
 * @param string $error Message d'erreur WP_Error.
 * @return bool
 */
function cri_link_checker_is_timeout_error( $error ) {
	$error = strtolower( trim( (string) $error ) );
	if ( '' === $error ) {
		return false;
	}
	$needles = array(
		'curl error 28',
		'operation timed out',
		'timed out',
		'timeout',
		'délai dépassé',
	);
	$matched = false;
	foreach ( $needles as $needle ) {
		if ( false !== strpos( $error, $needle ) ) {
			$matched = true;
			break;
		}
	}
	return (bool) apply_filters( 'cri_link_checker_timeout_error', $matched, $error );
}

/**
 * Racine d'un site à partir d'une URL : schéma, hôte, port éventuel et « / ».
 *
 * @param string $url URL d'origine.
 * @return string Racine, ou chaîne vide.
 */
function cri_link_checker_site_root_url( $url ) {
	$parts = wp_parse_url( (string) $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return '';
	}
	$scheme = strtolower( (string) $parts['scheme'] );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return '';
	}
	$root = $scheme . '://' . strtolower( (string) $parts['host'] );
	if ( ! empty( $parts['port'] ) ) {
		$root .= ':' . (int) $parts['port'];
	}
	return $root . '/';
}

/**
 * Vérifie que la racine d'un site répond correctement, redirections comprises.
 *
 * @param string $root Racine à tester.
 * @param array  $args Paramètres de requête du vérificateur.
 * @return bool
 */
function cri_link_checker_root_is_reachable( $root, $args = array() ) {
	if ( '' === (string) $root ) {
		return false;
	}
	$root_args                = is_array( $args ) ? $args : array();
	$root_args['redirection'] = 5;
	if ( empty( $root_args['timeout'] ) ) {
		$root_args['timeout'] = 12;
	}
	$response = wp_remote_get( $root, $root_args );
	if ( is_wp_error( $response ) ) {
		return false;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	return $code >= 200 && $code < 400;
}

/**
 * Vérifie une URL, suit les redirections et renvoie l'URL finale si elle répond.
 *
 * @param string $raw     URL d'origine.
 * @param int    $post_id Contenu d'origine.
 * @return array{status:string,code:int,error:string,final_url:string}
 */
function cri_link_checker_check_url( $raw, $post_id = 0 ) {
	$prepared = cri_link_checker_prepare_url( $raw, $post_id );
	if ( 'skipped' === $prepared['status'] ) {
		return array( 'status' => 'skipped', 'code' => 0, 'error' => '', 'final_url' => '' );
	}
	if ( 'invalid' === $prepared['status'] ) {
		return array( 'status' => 'invalid', 'code' => 0, 'error' => isset( $prepared['error'] ) ? $prepared['error'] : 'Adresse invalide.', 'final_url' => '' );
	}
	$target        = $prepared['target'];
	$timeout       = (int) apply_filters( 'cri_link_checker_timeout', 12 );
	$max_redirects = (int) apply_filters( 'cri_link_checker_max_redirects', 5 );
	if ( $max_redirects < 0 ) {
		$max_redirects = 0;
	}
	$args = array(
		'timeout'             => $timeout > 0 ? $timeout : 12,
		'redirection'         => 0,
		'sslverify'           => true,
		'limit_response_size' => 2048,
		'user-agent'          => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36 CRI-LinkChecker/1.0; +' . home_url( '/' ),
	);
	$current       = $target;
	$fragment      = (string) wp_parse_url( $target, PHP_URL_FRAGMENT );
	$first_code    = 0;
	$hops          = 0;
	$seen          = array( strtolower( $target ) => true );
	while ( true ) {
		$attempt    = 0;
		$retry_args = array();
		while ( true ) {
			$response = wp_remote_get( $current, $attempt > 0 ? $retry_args : $args );
			if ( is_wp_error( $response ) && 0 === $attempt && cri_link_checker_is_timeout_error( $response->get_error_message() ) ) {
				$attempt++;
				$retry_args            = $args;
				$retry_args['timeout'] = max( 20, (int) $args['timeout'] + 5 );
				continue;
			}
			break;
		}
		if ( is_wp_error( $response ) ) {
			$error = $response->get_error_message();
			if ( cri_link_checker_is_expired_domain_error( $error ) ) {
				return array( 'status' => 'expired', 'code' => 0, 'error' => 'Domaine introuvable ou expiré.', 'final_url' => '' );
			}
			if ( cri_link_checker_is_timeout_error( $error ) ) {
				return array( 'status' => 'timeout', 'code' => 0, 'error' => 'Délai dépassé — le serveur n’a pas répondu à temps ; le site n’est pas forcément indisponible.', 'final_url' => '' );
			}
			return array( 'status' => 'broken', 'code' => 0, 'error' => $error, 'final_url' => '' );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 300 && $code < 400 ) {
			if ( ! $first_code ) {
				$first_code = $code;
			}
			$location = wp_remote_retrieve_header( $response, 'location' );
			if ( is_array( $location ) ) {
				$location = end( $location );
			}
			$location = is_string( $location ) ? trim( $location ) : '';
			if ( '' === $location ) {
				return array( 'status' => 'broken', 'code' => $code, 'error' => 'Redirection sans adresse de destination.', 'final_url' => '' );
			}
			$next = WP_Http::make_absolute_url( $location, $current );
			if ( ! is_string( $next ) || '' === $next || ! preg_match( '#^https?://#i', $next ) || ! wp_parse_url( $next, PHP_URL_HOST ) ) {
				return array( 'status' => 'broken', 'code' => $code, 'error' => 'Redirection vers une adresse invalide.', 'final_url' => '' );
			}
			$next_key = strtolower( $next );
			if ( isset( $seen[ $next_key ] ) ) {
				return array( 'status' => 'broken', 'code' => $code, 'error' => 'Boucle de redirection détectée.', 'final_url' => $next );
			}
			if ( $hops >= $max_redirects ) {
				return array( 'status' => 'broken', 'code' => $code, 'error' => 'Trop de redirections successives (maximum ' . $max_redirects . ').', 'final_url' => $next );
			}
			$seen[ $next_key ] = true;
			$current           = $next;
			$hops++;
			continue;
		}
		if ( $code >= 200 && $code < 300 ) {
			if ( $hops > 0 || $first_code > 0 ) {
				if ( cri_link_checker_is_https_upgrade( $target, $current ) ) {
					return array( 'status' => 'redirect', 'code' => $first_code ? $first_code : $code, 'error' => '', 'final_url' => $current );
				}
				$final = $current;
				if ( '' !== $fragment && '' === (string) wp_parse_url( $final, PHP_URL_FRAGMENT ) ) {
					$final .= '#' . $fragment;
				}
				return array( 'status' => 'redirect', 'code' => $first_code, 'error' => '', 'final_url' => $final );
			}
			return array( 'status' => 'ok', 'code' => $code, 'error' => '', 'final_url' => '' );
		}
		if ( 404 === $code ) {
			$root = cri_link_checker_site_root_url( $target );
			if ( $root && $root !== $target && cri_link_checker_root_is_reachable( $root, $args ) ) {
				return array(
					'status'    => 'redirect',
					'code'      => $first_code ? $first_code : $code,
					'error'     => '',
					'final_url' => $root,
				);
			}
		}
		$message = wp_remote_retrieve_response_message( $response );
		$error   = 'HTTP ' . $code . ( $message ? ' ' . $message : '' );
		if ( 403 === $code || 429 === $code ) {
			$error .= ' — accès refusé au vérificateur, à contrôler manuellement.';
		}
		if ( $hops > 0 || $first_code > 0 ) {
			$error = 'Redirection vers ' . $current . ' : ' . $error;
		}
		return array( 'status' => 'broken', 'code' => $code, 'error' => $error, 'final_url' => $current );
	}
}

/**
 * Statut d'un contenu à partir du résumé de son analyse.
 *
 * @param array $summary Résumé des liens.
 * @return string
 */
function cri_link_checker_status_from_summary( $summary ) {
	$broken  = isset( $summary['broken'] ) ? (int) $summary['broken'] : 0;
	$expired = isset( $summary['expired'] ) ? (int) $summary['expired'] : 0;
	$invalid = isset( $summary['invalid'] ) ? (int) $summary['invalid'] : 0;
	$issues  = $broken + $expired + $invalid;
	if ( $issues > 0 ) {
		return 'broken';
	}
	if ( ! empty( $summary['timeout'] ) ) {
		return 'timeout';
	}
	if ( ! empty( $summary['redirect'] ) ) {
		return 'redirect';
	}
	if ( ! empty( $summary['total'] ) ) {
		if ( ! empty( $summary['replaced'] ) ) {
			return 'fixed';
		}
		return ! empty( $summary['manual_ok'] ) ? 'manual_ok' : 'ok';
	}
	return 'none';
}

/**
 * Clé normalisée d’une URL pour les décisions manuelles.
 *
 * @param string $url URL brute.
 * @return string
 */
function cri_link_checker_url_key( $url ) {
	return strtolower( html_entity_decode( trim( (string) $url ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/**
 * Enregistre le résultat d’analyse d’un contenu et ses compteurs.
 *
 * @param int   $post_id Identifiant du contenu.
 * @param array $result  Résultat d’analyse.
 * @return string Statut du contenu.
 */
function cri_link_checker_store_result( $post_id, $result ) {
	$post_id = (int) $post_id;
	$summary = isset( $result['summary'] ) && is_array( $result['summary'] ) ? $result['summary'] : array();
	$issues  = (int) ( $summary['broken'] ?? 0 ) + (int) ( $summary['expired'] ?? 0 ) + (int) ( $summary['invalid'] ?? 0 );
	$status  = cri_link_checker_status_from_summary( $summary );
	update_post_meta( $post_id, '_cri_link_check', wp_slash( $result ) );
	update_post_meta( $post_id, '_cri_link_status', $status );
	update_post_meta( $post_id, '_cri_link_total', (int) ( $summary['total'] ?? 0 ) );
	update_post_meta( $post_id, '_cri_link_issues', (int) $issues );
	update_post_meta( $post_id, '_cri_link_timeouts', (int) ( $summary['timeout'] ?? 0 ) );
	update_post_meta( $post_id, '_cri_link_redirects', (int) ( $summary['redirect'] ?? 0 ) );
	update_post_meta( $post_id, '_cri_link_replaced', (int) ( $summary['replaced'] ?? 0 ) );
	$manual_count = 0;
	if ( ! empty( $result['links'] ) && is_array( $result['links'] ) ) {
		foreach ( $result['links'] as $stored_link ) {
			if ( is_array( $stored_link ) && isset( $stored_link['status'] ) && 'manual_ok' === $stored_link['status'] ) {
				$manual_count++;
			}
		}
	}
	update_post_meta( $post_id, '_cri_link_manual_count', (int) $manual_count );
	return $status;
}

/**
 * Applique une décision manuelle à une URL d’un contenu.
 *
 * @param int    $post_id  Identifiant du contenu.
 * @param string $url      URL concernée.
 * @param string $decision « validate » ou « invalidate ».
 * @param string $replacement_url URL de remplacement facultative pour une validation.
 * @return array|WP_Error Résultat mis à jour.
 */
function cri_link_checker_manual_url( $post_id, $url, $decision, $replacement_url = '' ) {
	$post = get_post( (int) $post_id );
	if ( ! $post ) {
		return new WP_Error( 'cri_lc_missing', 'Contenu introuvable.' );
	}
	$types = cri_link_checker_post_types();
	if ( ! isset( $types[ $post->post_type ] ) ) {
		return new WP_Error( 'cri_lc_type', 'Type de contenu non suivi.' );
	}
	$decision = (string) $decision;
	if ( ! in_array( $decision, array( 'validate', 'invalidate' ), true ) ) {
		return new WP_Error( 'cri_lc_decision', 'Décision invalide.' );
	}
	$key = cri_link_checker_url_key( $url );
	if ( '' === $key ) {
		return new WP_Error( 'cri_lc_url', 'URL manquante.' );
	}
	$result = get_post_meta( $post->ID, '_cri_link_check', true );
	if ( ! is_array( $result ) || empty( $result['links'] ) || ! is_array( $result['links'] ) ) {
		return new WP_Error( 'cri_lc_no_result', 'Aucune analyse de liens disponible pour ce contenu.' );
	}
	$index = -1;
	foreach ( $result['links'] as $i => $link ) {
		if ( is_array( $link ) && isset( $link['url'] ) && cri_link_checker_url_key( $link['url'] ) === $key ) {
			$index = (int) $i;
			break;
		}
	}
	if ( $index < 0 ) {
		return new WP_Error( 'cri_lc_link_missing', 'URL introuvable dans la dernière analyse.' );
	}
	if ( ! empty( $result['links'][ $index ]['replaced'] ) ) {
		return new WP_Error( 'cri_lc_link_replaced', 'Cette URL a déjà été remplacée.' );
	}
	$summary = isset( $result['summary'] ) && is_array( $result['summary'] ) ? $result['summary'] : array();
	$summary = array_merge(
		array( 'total' => 0, 'ok' => 0, 'manual_ok' => 0, 'redirect' => 0, 'broken' => 0, 'expired' => 0, 'invalid' => 0, 'timeout' => 0, 'skipped' => 0, 'replaced' => 0 ),
		$summary
	);
	$manual = get_post_meta( $post->ID, '_cri_link_manual_ok', true );
	$manual = is_array( $manual ) ? $manual : array();
	$old_status = isset( $result['links'][ $index ]['status'] ) ? (string) $result['links'][ $index ]['status'] : 'broken';
	if ( 'validate' === $decision ) {
		$replacement_url = trim( html_entity_decode( (string) $replacement_url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( '' !== $replacement_url ) {
			$is_absolute = (bool) preg_match( '#^https?://#i', $replacement_url );
			$is_relative = isset( $replacement_url[0] ) && '/' === $replacement_url[0] && 0 !== strpos( $replacement_url, '//' );
			if ( $is_absolute ) {
				$parts = wp_parse_url( $replacement_url );
				if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
					return new WP_Error( 'cri_lc_replacement', 'URL de remplacement invalide. Indiquez une adresse http:// ou https:// complète, ou un chemin commençant par /.' );
				}
			} elseif ( ! $is_relative ) {
				return new WP_Error( 'cri_lc_replacement', 'URL de remplacement invalide. Indiquez une adresse http:// ou https:// complète, ou un chemin commençant par /.' );
			}
			$replacement_url = esc_url_raw( $replacement_url, array( 'http', 'https' ) );
			if ( '' === $replacement_url ) {
				return new WP_Error( 'cri_lc_replacement', 'URL de remplacement invalide. Indiquez une adresse http:// ou https:// complète, ou un chemin commençant par /.' );
			}
		}
		$old_url = isset( $result['links'][ $index ]['url'] ) ? html_entity_decode( trim( (string) $result['links'][ $index ]['url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
		$new_key = '' !== $replacement_url ? cri_link_checker_url_key( $replacement_url ) : $key;
		if ( '' !== $replacement_url && $new_key !== $key ) {
			$applied = cri_link_checker_apply_redirect_replacements( $post, array( $old_url => $replacement_url ) );
			if ( empty( $applied['changed'] ) ) {
				return new WP_Error( 'cri_lc_replacement_missing', 'URL d’origine introuvable dans le contenu ou les champs modifiables.' );
			}
			unset( $manual[ $key ] );
			$manual[ $new_key ] = time();
			update_post_meta( $post->ID, '_cri_link_manual_ok', wp_slash( $manual ) );
			if ( isset( $summary[ $old_status ] ) ) {
				$summary[ $old_status ] = max( 0, (int) $summary[ $old_status ] - 1 );
			}
			$other_index = -1;
			foreach ( $result['links'] as $i => $other_link ) {
				if ( (int) $i !== $index && is_array( $other_link ) && isset( $other_link['url'] ) && cri_link_checker_url_key( $other_link['url'] ) === $new_key ) {
					$other_index = (int) $i;
					break;
				}
			}
			if ( $other_index >= 0 ) {
				$other_status = isset( $result['links'][ $other_index ]['status'] ) ? (string) $result['links'][ $other_index ]['status'] : 'broken';
				if ( isset( $summary[ $other_status ] ) ) {
					$summary[ $other_status ] = max( 0, (int) $summary[ $other_status ] - 1 );
				}
				$summary['manual_ok'] = (int) $summary['manual_ok'] + 1;
				$summary['total']     = max( 0, (int) $summary['total'] - 1 );
				$sources = isset( $result['links'][ $other_index ]['sources'] ) && is_array( $result['links'][ $other_index ]['sources'] ) ? $result['links'][ $other_index ]['sources'] : array();
				if ( ! empty( $result['links'][ $index ]['sources'] ) && is_array( $result['links'][ $index ]['sources'] ) ) {
					foreach ( $result['links'][ $index ]['sources'] as $source ) {
						if ( ! in_array( $source, $sources, true ) ) {
							$sources[] = $source;
						}
					}
				}
				$result['links'][ $other_index ]['sources']              = $sources;
				$result['links'][ $other_index ]['status']               = 'manual_ok';
				$result['links'][ $other_index ]['code']                 = 0;
				$result['links'][ $other_index ]['error']                = '';
				$result['links'][ $other_index ]['final_url']            = '';
				$result['links'][ $other_index ]['manual_checked_at']     = time();
				$result['links'][ $other_index ]['manual_replaced_from'] = $old_url;
				array_splice( $result['links'], $index, 1 );
			} else {
				$summary['manual_ok'] = (int) $summary['manual_ok'] + 1;
				$result['links'][ $index ]['url']                     = $replacement_url;
				$result['links'][ $index ]['manual_previous_status'] = $old_status;
				$result['links'][ $index ]['manual_previous_code']   = isset( $result['links'][ $index ]['code'] ) ? (int) $result['links'][ $index ]['code'] : 0;
				$result['links'][ $index ]['manual_previous_error']  = isset( $result['links'][ $index ]['error'] ) ? (string) $result['links'][ $index ]['error'] : '';
				$result['links'][ $index ]['status']                 = 'manual_ok';
				$result['links'][ $index ]['code']                   = 0;
				$result['links'][ $index ]['error']                  = '';
				$result['links'][ $index ]['final_url']              = '';
				$result['links'][ $index ]['manual_checked_at']       = time();
				$result['links'][ $index ]['manual_replaced_from']    = $old_url;
			}
			$result['summary'] = $summary;
			cri_link_checker_store_result( $post->ID, $result );
			return $result;
		}
		$manual[ $key ] = time();
		update_post_meta( $post->ID, '_cri_link_manual_ok', wp_slash( $manual ) );
		if ( isset( $summary[ $old_status ] ) ) {
			$summary[ $old_status ] = max( 0, (int) $summary[ $old_status ] - 1 );
		}
		$summary['manual_ok'] = (int) $summary['manual_ok'] + 1;
		$result['links'][ $index ]['manual_previous_status'] = $old_status;
		$result['links'][ $index ]['manual_previous_code']   = isset( $result['links'][ $index ]['code'] ) ? (int) $result['links'][ $index ]['code'] : 0;
		$result['links'][ $index ]['manual_previous_error']  = isset( $result['links'][ $index ]['error'] ) ? (string) $result['links'][ $index ]['error'] : '';
		$result['links'][ $index ]['status']                 = 'manual_ok';
		$result['links'][ $index ]['code']                   = 0;
		$result['links'][ $index ]['error']                  = '';
		$result['links'][ $index ]['final_url']              = '';
		$result['links'][ $index ]['manual_checked_at']      = time();
		$result['summary'] = $summary;
		cri_link_checker_store_result( $post->ID, $result );
		return $result;
	}
	$old_url = isset( $result['links'][ $index ]['url'] ) ? html_entity_decode( trim( (string) $result['links'][ $index ]['url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
	$obsolete_map = array();
	if ( '' !== $old_url ) {
		$obsolete_map[ $old_url ]              = true;
		$obsolete_map[ strtolower( $old_url ) ] = true;
	}
	$applied = cri_link_checker_apply_redirect_replacements( $post, array(), $obsolete_map );
	if ( empty( $applied['changed'] ) ) {
		return new WP_Error( 'cri_lc_not_replaced', 'URL introuvable dans le contenu ou les champs modifiables.' );
	}
	if ( isset( $manual[ $key ] ) ) {
		unset( $manual[ $key ] );
		if ( empty( $manual ) ) {
			delete_post_meta( $post->ID, '_cri_link_manual_ok' );
		} else {
			update_post_meta( $post->ID, '_cri_link_manual_ok', wp_slash( $manual ) );
		}
	}
	if ( isset( $summary[ $old_status ] ) ) {
		$summary[ $old_status ] = max( 0, (int) $summary[ $old_status ] - 1 );
	}
	$summary['replaced'] = (int) $summary['replaced'] + 1;
	$result['links'][ $index ]['status']             = 'expired';
	$result['links'][ $index ]['replaced']           = true;
	$result['links'][ $index ]['manual_invalidated'] = true;
	$result['links'][ $index ]['error']              = 'Lien invalidé manuellement.';
	$result['links'][ $index ]['final_url']          = '';
	$result['links'][ $index ]['manual_checked_at']  = time();
	$result['summary'] = $summary;
	cri_link_checker_store_result( $post->ID, $result );
	return $result;
}

/**
 * Boutons d’action manuelle sur une URL.
 *
 * @param int    $post_id Identifiant du contenu.
 * @param string $url     URL concernée.
 * @param string $status  Statut courant du lien.
 * @return string HTML.
 */
function cri_link_checker_manual_buttons_html( $post_id, $url, $status ) {
	$post_id = (int) $post_id;
	$url     = (string) $url;
	$status  = (string) $status;
	if ( ! $post_id || '' === $url ) {
		return '';
	}
	$html = '<span class="cri-lc-manual-actions">';
	if ( 'manual_ok' !== $status ) {
		$html .= '<button type="button" class="button button-small cri-lc-manual--validate" data-cri-lc-manual="validate" data-cri-lc-id="' . esc_attr( $post_id ) . '" data-cri-lc-url="' . esc_attr( $url ) . '" title="Valider cette URL ou saisir une URL de remplacement">Valider</button>';
	}
	$html .= '<button type="button" class="button button-small cri-lc-manual--invalidate" data-cri-lc-manual="invalidate" data-cri-lc-id="' . esc_attr( $post_id ) . '" data-cri-lc-url="' . esc_attr( $url ) . '" title="Marquer cette URL comme obsolète">Invalider</button>';
	$html .= '</span>';
	return $html;
}

/**
 * Remplace les URL redirigées dans les attributs href du contenu HTML.
 *
 * @param string               $content Contenu.
 * @param array<string,string> $map     Ancienne URL => nouvelle URL.
 * @return string
 */
function cri_link_checker_replace_hrefs( $content, $map ) {
	if ( '' === $content || empty( $map ) || ! is_array( $map ) ) {
		return $content;
	}
	$pattern = '/(<a\b[^>]*?\bhref\s*=\s*)("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i';
	$result  = preg_replace_callback(
		$pattern,
		function ( $matches ) use ( $map ) {
			$token = $matches[2];
			$quote = '"';
			$value = $token;
			if ( strlen( $token ) >= 2 && ( '"' === $token[0] || "'" === $token[0] ) ) {
				$quote = $token[0];
				$value = substr( $token, 1, -1 );
			}
			$decoded = html_entity_decode( trim( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( ! isset( $map[ $decoded ] ) ) {
				return $matches[0];
			}
			return $matches[1] . $quote . htmlspecialchars( $map[ $decoded ], ENT_QUOTES, 'UTF-8' ) . $quote;
		},
		$content
	);
	return is_string( $result ) ? $result : $content;
}

/**
 * Message affiché au survol d’un lien devenu obsolète.
 *
 * @return string
 */
function cri_link_checker_obsolete_message() {
	return 'Lien obsolète : le domaine n’est plus accessible.';
}

/**
 * Encart grisé, sans lien, signalant un lien obsolète au survol.
 *
 * @param string $label       Texte ou HTML intérieur conservé.
 * @param string $extra_class Classe supplémentaire facultative.
 * @return string HTML.
 */
function cri_link_checker_obsolete_html( $label, $extra_class = '', $original_url = '' ) {
	$message = cri_link_checker_obsolete_message();
	if ( '' !== $original_url ) {
		$message .= ' URL d’origine : ' . $original_url;
	}
	$plain   = trim( wp_strip_all_tags( (string) $label ) );
	$class   = trim( 'cri-link-obsolete ' . (string) $extra_class );
	$aria    = ( '' !== $plain ? $plain . ' — ' : '' ) . $message;
	return '<span class="' . esc_attr( $class ) . '" title="' . esc_attr( $message ) . '" aria-label="' . esc_attr( $aria ) . '">' . wp_kses_post( (string) $label ) . '</span>';
}

/**
 * Remplace les balises a pointant vers un domaine expiré par un encart grisé sans href.
 *
 * @param string              $content  Contenu HTML.
 * @param array<string,bool>  $obsolete URL obsolètes.
 * @return string
 */
function cri_link_checker_replace_obsolete_links( $content, $obsolete ) {
	if ( '' === $content || empty( $obsolete ) || ! is_array( $obsolete ) ) {
		return $content;
	}
	$result = preg_replace_callback(
		'/<a\b([^>]*)>(.*?)<\/a>/is',
		function ( $matches ) use ( $obsolete ) {
			if ( ! preg_match( '/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $matches[1], $href ) ) {
				return $matches[0];
			}
			$value = '';
			if ( isset( $href[1] ) && '' !== $href[1] ) {
				$value = $href[1];
			} elseif ( isset( $href[2] ) && '' !== $href[2] ) {
				$value = $href[2];
			} elseif ( isset( $href[3] ) ) {
				$value = $href[3];
			}
			$decoded = html_entity_decode( trim( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( ! isset( $obsolete[ $decoded ] ) && ! isset( $obsolete[ strtolower( $decoded ) ] ) ) {
				return $matches[0];
			}
			return cri_link_checker_obsolete_html( $matches[2] );
		},
		$content
	);
	return is_string( $result ) ? $result : $content;
}

/**
 * Indique si une valeur de méta correspond à une URL obsolète.
 *
 * @param mixed               $value    Valeur.
 * @param array<string,bool>  $obsolete URL obsolètes.
 * @param string              $matched  URL reconnue.
 * @return bool
 */
function cri_link_checker_find_obsolete_url_in_value( $value, $obsolete, &$matched ) {
	if ( is_array( $value ) ) {
		foreach ( $value as $part ) {
			if ( cri_link_checker_find_obsolete_url_in_value( $part, $obsolete, $matched ) ) {
				return true;
			}
		}
		return false;
	}
	if ( ! is_scalar( $value ) ) {
		return false;
	}
	$decoded = html_entity_decode( trim( (string) $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( isset( $obsolete[ $decoded ] ) || isset( $obsolete[ strtolower( $decoded ) ] ) ) {
		$matched = $decoded;
		return true;
	}
	return false;
}

/**
 * Indique si un champ de site web est signalé comme obsolète pour un contenu.
 *
 * @param int    $post_id Identifiant du contenu.
 * @param string $key     Clé du champ.
 * @return bool
 */
function cri_link_checker_meta_is_obsolete( $post_id, $key ) {
	$records = get_post_meta( (int) $post_id, '_cri_link_obsolete_meta', true );
	return is_array( $records ) && isset( $records[ $key ] );
}

/**
 * Remplace les URL redirigées dans une valeur de méta (chaîne ou tableau).
 *
 * @param mixed                $value   Valeur.
 * @param array<string,string> $map     Ancienne URL => nouvelle URL.
 * @param bool                 $changed Passe à vrai si une valeur change.
 * @return mixed
 */
function cri_link_checker_replace_urls_in_value( $value, $map, &$changed ) {
	if ( is_array( $value ) ) {
		foreach ( $value as $key => $part ) {
			$value[ $key ] = cri_link_checker_replace_urls_in_value( $part, $map, $changed );
		}
		return $value;
	}
	if ( ! is_scalar( $value ) ) {
		return $value;
	}
	$raw     = (string) $value;
	$decoded = html_entity_decode( trim( $raw ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( isset( $map[ $decoded ] ) ) {
		$changed = true;
		return $map[ $decoded ];
	}
	return $value;
}

/**
 * Applique les remplacements de redirections et les encarts de liens obsolètes.
 *
 * @param WP_Post              $post     Contenu.
 * @param array<string,string> $map      Ancienne URL => nouvelle URL.
 * @param array<string,bool>   $obsolete URL de domaines expirés.
 * @return array{changed:bool,content:bool,meta:string[],obsolete_meta:string[]}
 */
function cri_link_checker_apply_redirect_replacements( $post, $map, $obsolete = array() ) {
	$out = array( 'changed' => false, 'content' => false, 'meta' => array(), 'obsolete_meta' => array() );
	if ( ! $post ) {
		return $out;
	}
	$map      = is_array( $map ) ? $map : array();
	$obsolete = is_array( $obsolete ) ? $obsolete : array();
	if ( empty( $map ) && empty( $obsolete ) ) {
		return $out;
	}
	$old_content  = (string) $post->post_content;
	$new_content  = cri_link_checker_replace_hrefs( $old_content, $map );
	if ( ! empty( $obsolete ) ) {
		$new_content = cri_link_checker_replace_obsolete_links( $new_content, $obsolete );
	}
	$content_diff     = ( $new_content !== $old_content );
	$meta_updates     = array();
	$obsolete_meta    = array();
	$existing_obsolete = get_post_meta( $post->ID, '_cri_link_obsolete_meta', true );
	if ( ! is_array( $existing_obsolete ) ) {
		$existing_obsolete = array();
	}
	foreach ( cri_link_checker_meta_fields( $post->post_type ) as $key => $label ) {
		$value = get_post_meta( $post->ID, $key, true );
		if ( '' === $value || null === $value || array() === $value ) {
			continue;
		}
		$matched = '';
		if ( ! empty( $obsolete ) && cri_link_checker_find_obsolete_url_in_value( $value, $obsolete, $matched ) ) {
			$meta_updates[ $key ]  = '';
			$obsolete_meta[ $key ] = array( 'url' => $matched, 'label' => $label, 'since' => time() );
			continue;
		}
		if ( empty( $map ) ) {
			continue;
		}
		$changed   = false;
		$new_value = cri_link_checker_replace_urls_in_value( $value, $map, $changed );
		if ( $changed ) {
			$meta_updates[ $key ] = $new_value;
		}
	}
	if ( ! $content_diff && empty( $meta_updates ) ) {
		return $out;
	}
	if ( function_exists( 'wp_save_post_revision' ) ) {
		wp_save_post_revision( $post->ID );
	}
	foreach ( $meta_updates as $key => $new_value ) {
		update_post_meta( $post->ID, $key, wp_slash( $new_value ) );
		$out['changed'] = true;
		$out['meta'][]  = $key;
	}
	if ( $content_diff ) {
		$updated = wp_update_post(
			wp_slash(
				array(
					'ID'           => (int) $post->ID,
					'post_content' => $new_content,
				)
			),
			true
		);
		if ( ! is_wp_error( $updated ) ) {
			$out['changed'] = true;
			$out['content'] = true;
		}
	}
	if ( ! empty( $obsolete_meta ) ) {
		update_post_meta( $post->ID, '_cri_link_obsolete_meta', wp_slash( array_merge( $existing_obsolete, $obsolete_meta ) ) );
		$out['changed']       = true;
		$out['obsolete_meta'] = array_keys( $obsolete_meta );
	}
	if ( $out['changed'] && function_exists( 'wp_save_post_revision' ) ) {
		wp_save_post_revision( $post->ID );
	}
	return $out;
}

/**
 * Inclut les champs d'URL du thème dans les révisions WordPress.
 *
 * @param string[] $keys      Clés de méta révisionnées.
 * @param string   $post_type Type de contenu.
 * @return string[]
 */
function cri_link_checker_revision_meta_keys( $keys, $post_type ) {
	$keys  = is_array( $keys ) ? $keys : array();
	$types = cri_link_checker_post_types();
	if ( isset( $types[ $post_type ] ) ) {
		foreach ( array_keys( cri_link_checker_meta_fields( $post_type ) ) as $key ) {
			if ( ! in_array( $key, $keys, true ) ) {
				$keys[] = $key;
			}
		}
	}
	return $keys;
}
add_filter( 'wp_post_revision_meta_keys', 'cri_link_checker_revision_meta_keys', 10, 2 );

/**
 * Affiche les champs d'URL dans l'écran de comparaison des révisions.
 *
 * @param array $fields Champs de révision.
 * @param mixed $post   Contenu comparé.
 * @return array
 */
function cri_link_checker_revision_ui_fields( $fields, $post = null ) {
	if ( ! is_array( $fields ) ) {
		return $fields;
	}
	$post_type = '';
	if ( is_object( $post ) && ! empty( $post->post_type ) ) {
		$post_type = (string) $post->post_type;
	} elseif ( is_array( $post ) && ! empty( $post['post_type'] ) ) {
		$post_type = (string) $post['post_type'];
	}
	if ( '' === $post_type && function_exists( 'get_post_type' ) ) {
		$post_type = (string) get_post_type();
	}
	$types = cri_link_checker_post_types();
	if ( isset( $types[ $post_type ] ) ) {
		foreach ( cri_link_checker_meta_fields( $post_type ) as $key => $label ) {
			$fields[ $key ] = $label;
		}
	}
	return $fields;
}
add_filter( '_wp_post_revision_fields', 'cri_link_checker_revision_ui_fields', 10, 2 );

/**
 * Lit la valeur d'un champ d'URL dans une révision.
 *
 * @param mixed  $value    Valeur par défaut.
 * @param string $field    Clé du champ.
 * @param mixed  $revision Révision.
 * @param string $context  Contexte du diff.
 * @return string
 */
function cri_link_checker_revision_field_value( $value, $field, $revision, $context = '' ) {
	if ( ! is_object( $revision ) || empty( $revision->ID ) ) {
		return $value;
	}
	$post_type = ! empty( $revision->post_parent ) ? get_post_type( (int) $revision->post_parent ) : '';
	$types     = cri_link_checker_post_types();
	if ( $post_type && isset( $types[ $post_type ] ) && in_array( $field, array_keys( cri_link_checker_meta_fields( $post_type ) ), true ) ) {
		$meta = get_metadata( 'post', (int) $revision->ID, $field, true );
		if ( is_array( $meta ) && isset( $meta['url'] ) ) {
			return (string) $meta['url'];
		}
		if ( is_scalar( $meta ) ) {
			return (string) $meta;
		}
		return '';
	}
	return $value;
}
foreach ( array_keys( cri_link_checker_meta_fields() ) as $cri_lc_field_key ) {
	add_filter( '_wp_post_revision_field_' . $cri_lc_field_key, 'cri_link_checker_revision_field_value', 10, 4 );
}

/**
 * Extrait le chemin relatif d'un ancien média Drupal.
 *
 * @param string $raw URL ou chemin.
 * @return string Chemin relatif, ou chaîne vide si non concerné.
 */
function cri_link_checker_legacy_media_rel( $raw ) {
	$raw  = trim( html_entity_decode( (string) $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$path = (string) wp_parse_url( $raw, PHP_URL_PATH );
	if ( '' === $path ) {
		$path = $raw;
	}
	if ( ! preg_match( '#/sites/default/files/(.+)$#i', $path, $matches ) ) {
		return '';
	}
	$rel = rawurldecode( $matches[1] );
	if ( function_exists( 'cri_import_fix_mojibake' ) ) {
		$rel = cri_import_fix_mojibake( $rel );
	}
	$rel = ltrim( str_replace( '\\', '/', $rel ), '/' );
	if ( '' === $rel || false !== strpos( $rel, '..' ) || false !== strpos( $rel, "\0" ) ) {
		return '';
	}
	$ext     = strtolower( (string) pathinfo( $rel, PATHINFO_EXTENSION ) );
	$allowed = (array) apply_filters(
		'cri_link_checker_recover_media_extensions',
		array( 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'odt', 'ods', 'odp', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'zip', 'mp3', 'mp4', 'txt' )
	);
	if ( '' === $ext || ! in_array( $ext, $allowed, true ) ) {
		return '';
	}
	return $rel;
}

/**
 * Cherche un ancien fichier Drupal dans les dossiers locaux importés par FTP.
 *
 * @param string $rel Chemin relatif Drupal.
 * @return string Chemin absolu du fichier, ou chaîne vide.
 */
function cri_link_checker_local_media_source( $rel ) {
	$roots   = array();
	$abspath = trailingslashit( ABSPATH );
	if ( function_exists( 'cri_import_media_dir' ) ) {
		$roots[] = cri_import_media_dir();
	}
	$roots[] = $abspath . 'cri-import-media';
	$roots[] = $abspath . 'files';
	$roots[] = $abspath . 'files/public';
	$roots[] = $abspath . 'files-public';
	$roots[] = $abspath . 'files_public';
	$roots[] = $abspath . 'public';
	$roots[] = $abspath . 'sites/default/files';
	$roots[] = $abspath . 'sites/default/files/public';
	$roots = (array) apply_filters( 'cri_link_checker_local_media_roots', $roots, $rel );
	$rels  = array( $rel );
	$short = preg_replace( '#^public/#i', '', $rel );
	if ( is_string( $short ) && '' !== $short && $short !== $rel ) {
		$rels[] = $short;
	}
	foreach ( array_unique( $roots ) as $root ) {
		$root = untrailingslashit( (string) $root );
		if ( '' === $root || ! is_dir( $root ) ) {
			continue;
		}
		foreach ( $rels as $candidate_rel ) {
			if ( function_exists( 'cri_import_resolve_source_file' ) ) {
				$found = cri_import_resolve_source_file( $root, $candidate_rel );
				if ( '' !== $found && is_readable( $found ) ) {
					return $found;
				}
			} else {
				$found = $root . '/' . ltrim( $candidate_rel, '/' );
				if ( is_file( $found ) && is_readable( $found ) ) {
					return $found;
				}
			}
		}
	}
	return '';
}

/**
 * Retrouve un média déjà importé pour un ancien chemin Drupal.
 *
 * @param string $rel Chemin relatif Drupal.
 * @return int Identifiant d'attachement, ou 0.
 */
function cri_link_checker_find_imported_attachment( $rel ) {
	if ( function_exists( 'cri_import_map_get' ) ) {
		$att = (int) cri_import_map_get( 'drupal7', 'attachment', $rel );
		if ( $att && wp_get_attachment_url( $att ) ) {
			return $att;
		}
	}
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'   => '_cri_import_source',
					'value' => $rel,
				),
				array(
					'key'   => '_cri_import_original_name',
					'value' => basename( $rel ),
				),
			),
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}
	return 0;
}

/**
 * Récupère un média Drupal manquant et l'ajoute à la médiathèque.
 *
 * @param string $raw     Ancienne URL.
 * @param int    $post_id Contenu d'origine.
 * @return string Nouvelle URL WordPress, ou chaîne vide.
 */
function cri_link_checker_recover_legacy_media( $raw, $post_id = 0 ) {
	$rel = cri_link_checker_legacy_media_rel( $raw );
	if ( '' === $rel || ! current_user_can( 'upload_files' ) ) {
		return '';
	}
	$existing = cri_link_checker_find_imported_attachment( $rel );
	if ( $existing ) {
		$url = wp_get_attachment_url( $existing );
		return $url ? (string) $url : '';
	}
	$body         = '';
	$local_source = cri_link_checker_local_media_source( $rel );
	if ( '' !== $local_source && is_readable( $local_source ) ) {
		$local_body = file_get_contents( $local_source ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$body       = false === $local_body ? '' : (string) $local_body;
	}
	if ( '' === $body ) {
		$host = untrailingslashit( (string) apply_filters( 'cri_link_checker_legacy_media_host', 'https://conseil-recherche-innovation.net' ) );
		if ( '' === $host || ! preg_match( '#^https?://#i', $host ) ) {
			return '';
		}
		$encoded    = implode( '/', array_map( 'rawurlencode', explode( '/', $rel ) ) );
		$source_url = $host . '/sites/default/files/' . $encoded;
		$response   = wp_remote_get(
			$source_url,
			array(
				'timeout'             => 15,
				'redirection'         => 5,
				'sslverify'           => true,
				'limit_response_size' => 25 * 1024 * 1024,
				'user-agent'          => 'Mozilla/5.0 (compatible; CRI-LinkChecker/1.0; +' . home_url( '/' ) . ')',
			)
		);
		if ( is_wp_error( $response ) ) {
			return '';
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return '';
		}
		$ctype = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
		if ( false !== strpos( $ctype, 'text/html' ) ) {
			return '';
		}
		$body = wp_remote_retrieve_body( $response );
	}
	if ( '' === $body || strlen( $body ) > 25 * 1024 * 1024 ) {
		return '';
	}
	$filename = basename( $rel );
	$ext      = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
	$ftype    = wp_check_filetype( $filename );
	$fallback = array(
		'docx'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xlsx'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'pptx'  => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
	);
	if ( in_array( $ext, array( 'docx', 'xlsx', 'pptx', 'zip' ), true ) && 'PK' !== substr( $body, 0, 2 ) ) {
		return '';
	}
	if ( 'pdf' === $ext && '%PDF' !== substr( $body, 0, 4 ) ) {
		return '';
	}
	$mime = ! empty( $ftype['type'] ) ? $ftype['type'] : ( isset( $fallback[ $ext ] ) ? $fallback[ $ext ] : 'application/octet-stream' );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}
	$clean_rel = function_exists( 'cri_import_clean_rel' ) ? cri_import_clean_rel( $rel ) : $rel;
	$subdir    = dirname( $clean_rel );
	$dest_dir  = trailingslashit( $uploads['basedir'] ) . 'cri-import' . ( '.' !== $subdir && '' !== $subdir ? '/' . $subdir : '' );
	if ( ! wp_mkdir_p( $dest_dir ) ) {
		return '';
	}
	$final_name = wp_unique_filename( $dest_dir, basename( $clean_rel ) );
	$dest       = trailingslashit( $dest_dir ) . $final_name;
	if ( false === file_put_contents( $dest, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		return '';
	}
	$final_rel = 'cri-import/' . ( '.' !== $subdir && '' !== $subdir ? $subdir . '/' : '' ) . $final_name;
	$att       = wp_insert_attachment(
		array(
			'post_mime_type' => $mime,
			'post_title'     => pathinfo( $filename, PATHINFO_FILENAME ),
			'post_name'      => sanitize_title( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
			'guid'           => trailingslashit( $uploads['baseurl'] ) . $final_rel,
		),
		$dest
	);
	if ( is_wp_error( $att ) || ! $att ) {
		@unlink( $dest ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return '';
	}
	$meta_wp = wp_generate_attachment_metadata( $att, $dest );
	if ( $meta_wp ) {
		wp_update_attachment_metadata( $att, $meta_wp );
	}
	update_post_meta( $att, '_cri_import_source', $rel );
	update_post_meta( $att, '_cri_import_original_name', $filename );
	update_post_meta( $att, '_cri_import_batch', 'link-checker' );
	update_post_meta( $att, '_cri_import_sha256', hash_file( 'sha256', $dest ) );
	$entry = array(
		'filename' => $filename,
		'old_rel'  => $rel,
		'new_rel'  => $clean_rel,
		'mime'     => $mime,
	);
	if ( function_exists( 'cri_media_assign_attachment_terms' ) ) {
		cri_media_assign_attachment_terms( (int) $att, $entry );
	}
	if ( function_exists( 'cri_import_map_set' ) ) {
		cri_import_map_set( 'drupal7', 'attachment', $rel, (int) $att, 'link-checker' );
	}
	$url = wp_get_attachment_url( $att );
	return $url ? (string) $url : '';
}

/**
 * Analyse tous les liens d'un contenu et enregistre le résultat.
 *
 * @param int $post_id Identifiant du contenu.
 * @return array|WP_Error Résultat enregistré.
 */
function cri_link_checker_check_post( $post_id, $args = array() ) {
	$post = get_post( (int) $post_id );
	if ( ! $post ) {
		return new WP_Error( 'cri_lc_missing', 'Contenu introuvable.' );
	}
	$args            = wp_parse_args( (array) $args, array( 'recover_all' => false ) );
	$collected       = cri_link_checker_collect_links( $post );
	$manual_ok       = get_post_meta( $post->ID, '_cri_link_manual_ok', true );
	$manual_ok       = is_array( $manual_ok ) ? $manual_ok : array();
	$links           = array();
	$summary         = array( 'total' => 0, 'ok' => 0, 'manual_ok' => 0, 'redirect' => 0, 'broken' => 0, 'expired' => 0, 'invalid' => 0, 'timeout' => 0, 'skipped' => 0, 'replaced' => 0 );
	$can_replace     = apply_filters( 'cri_link_checker_auto_replace_redirects', true, $post ) && current_user_can( 'edit_post', $post->ID );
	$recover_limit   = (int) apply_filters( 'cri_link_checker_recover_media_limit', 20, $post );
	$recovered_count = 0;
	foreach ( $collected as $item ) {
		$recovered_url = '';
		$is_manual     = isset( $manual_ok[ cri_link_checker_url_key( $item['url'] ) ] );
		if ( $is_manual ) {
			$check = array( 'status' => 'manual_ok', 'code' => 0, 'error' => '', 'final_url' => '' );
		} else {
			$check = cri_link_checker_check_url( $item['url'], $post->ID );
		}
		if ( 'skipped' === $check['status'] ) {
			continue;
		}
		$is_legacy_media = '' !== cri_link_checker_legacy_media_rel( $item['url'] );
		if ( ! $is_manual && $is_legacy_media && ( ! empty( $args['recover_all'] ) || 'broken' === $check['status'] ) && $can_replace && $recovered_count < $recover_limit && apply_filters( 'cri_link_checker_recover_legacy_media', true, $item['url'], $post ) ) {
			$maybe = cri_link_checker_recover_legacy_media( $item['url'], $post->ID );
			if ( '' !== $maybe ) {
				$recovered_url   = $maybe;
				$recovered_count++;
				$check['status'] = 'ok';
				$check['code']   = 200;
				$check['error']  = '';
				$check['final_url'] = $maybe;
			}
		}
		$summary['total']++;
		if ( isset( $summary[ $check['status'] ] ) ) {
			$summary[ $check['status'] ]++;
		}
		$links[] = array(
			'url'           => $item['url'],
			'sources'       => $item['sources'],
			'status'        => $check['status'],
			'code'          => (int) $check['code'],
			'error'         => (string) $check['error'],
			'final_url'     => (string) $check['final_url'],
			'recovered_url' => $recovered_url,
			'checked_at'    => time(),
		);
	}
	$replacement_map = array();
	$obsolete_map    = array();
	foreach ( $links as $link_item ) {
		$old_url = html_entity_decode( trim( (string) $link_item['url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( 'expired' === $link_item['status'] && ! empty( $args['recover_all'] ) ) {
			if ( '' !== $old_url ) {
				$obsolete_map[ $old_url ]              = true;
				$obsolete_map[ strtolower( $old_url ) ] = true;
			}
			continue;
		}
		$target = '';
		if ( '' !== $link_item['recovered_url'] ) {
			$target = $link_item['recovered_url'];
		} elseif ( 'redirect' === $link_item['status'] && '' !== $link_item['final_url'] ) {
			$target = $link_item['final_url'];
		}
		if ( '' === $target ) {
			continue;
		}
		$old_url = html_entity_decode( trim( (string) $link_item['url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$new_url = html_entity_decode( trim( (string) $target ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( '' !== $old_url && '' !== $new_url && $old_url !== $new_url && preg_match( '#^https?://#i', $new_url ) ) {
			$replacement_map[ $old_url ] = $new_url;
		}
	}
	if ( ( ! empty( $replacement_map ) || ! empty( $obsolete_map ) ) && $can_replace ) {
		$applied  = cri_link_checker_apply_redirect_replacements( $post, $replacement_map, $obsolete_map );
		$fresh    = get_post( $post->ID );
		$remaining = array();
		if ( $fresh ) {
			foreach ( array_keys( cri_link_checker_collect_links( $fresh ) ) as $remaining_key ) {
				$remaining[ $remaining_key ] = true;
			}
		}
		foreach ( $links as &$link_item ) {
			$old_url      = html_entity_decode( trim( (string) $link_item['url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$is_recovered = '' !== $link_item['recovered_url'];
			$is_redirect  = 'redirect' === $link_item['status'] && '' !== $link_item['final_url'];
			$is_expired   = 'expired' === $link_item['status'] && ( isset( $obsolete_map[ $old_url ] ) || isset( $obsolete_map[ strtolower( $old_url ) ] ) );
			if ( ! $is_recovered && ! $is_redirect && ! $is_expired ) {
				continue;
			}
			if ( ! isset( $remaining[ strtolower( $old_url ) ] ) ) {
				$link_item['replaced'] = true;
				if ( $is_redirect ) {
					$summary['redirect']--;
				} elseif ( $is_expired ) {
					$summary['expired']--;
				}
				$summary['replaced']++;
			} elseif ( $is_recovered ) {
				$link_item['status'] = 'broken';
				$link_item['code']   = 0;
				$link_item['error']  = 'Média récupéré, mais lien non remplacé automatiquement.';
				$summary['ok']--;
				$summary['broken']++;
			}
		}
		unset( $link_item );
	}
	$result = array(
		'checked_at' => time(),
		'links'      => $links,
		'summary'    => $summary,
	);
	cri_link_checker_store_result( $post->ID, $result );
	return $result;
}

/**
 * Invalide l'analyse d'un contenu lorsqu'il est modifié.
 *
 * @param int     $post_id Identifiant du contenu.
 * @param WP_Post $post    Contenu.
 */
function cri_link_checker_invalidate_on_save( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$types = cri_link_checker_post_types();
	if ( ! $post || ! isset( $types[ $post->post_type ] ) ) {
		return;
	}
	foreach ( array( '_cri_link_check', '_cri_link_status', '_cri_link_total', '_cri_link_issues', '_cri_link_timeouts', '_cri_link_redirects', '_cri_link_replaced', '_cri_link_manual_count', '_cri_link_obsolete_meta' ) as $key ) {
		delete_post_meta( $post_id, $key );
	}
}
add_action( 'save_post', 'cri_link_checker_invalidate_on_save', 10, 2 );

/**
 * Point d'entrée AJAX : analyse un contenu.
 */
function cri_link_checker_ajax_check_post() {
	check_ajax_referer( 'cri_link_checker', 'nonce' );
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$post    = $post_id ? get_post( $post_id ) : null;
	$types   = cri_link_checker_post_types();
	if ( ! $post || ! isset( $types[ $post->post_type ] ) ) {
		wp_send_json_error( array( 'message' => 'Contenu introuvable.' ), 404 );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Accès refusé.' ), 403 );
	}
	$result = cri_link_checker_check_post( $post_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
	}
	wp_send_json_success(
		array(
			'post_id'   => $post_id,
			'status'    => (string) get_post_meta( $post_id, '_cri_link_status', true ),
			'summary'   => $result['summary'],
			'checked_at' => $result['checked_at'],
		)
	);
}
add_action( 'wp_ajax_cri_link_check_post', 'cri_link_checker_ajax_check_post' );

/**
 * Corrige un contenu : redirections et médias Drupal récupérés depuis le dossier FTP.
 *
 * @param int  $post_id Identifiant du contenu.
 * @param bool $force   Forcer une nouvelle correction même si le contenu est déjà marqué « Corrigé ».
 * @return array|WP_Error Résultat de l'analyse après correction.
 */
function cri_link_checker_fix_post( $post_id, $force = false ) {
	$post_id = (int) $post_id;
	if ( ! $force && 'fixed' === (string) get_post_meta( $post_id, '_cri_link_status', true ) ) {
		$stored = get_post_meta( $post_id, '_cri_link_check', true );
		if ( is_array( $stored ) ) {
			$stored['skipped'] = true;
			return $stored;
		}
		return new WP_Error( 'cri_lc_already_fixed', 'Contenu déjà corrigé.' );
	}
	return cri_link_checker_check_post( $post_id, array( 'recover_all' => true ) );
}

/**
 * Corrige les liens de plusieurs contenus.
 *
 * @param string $post_type Type de contenu, ou chaîne vide pour tous les types suivis.
 * @param int[]  $post_ids  Identifiants précis, facultatif.
 * @param bool   $force     Forcer une nouvelle correction des contenus déjà marqués « Corrigé ».
 * @return array{total:int,fixed:int,remaining:int,skipped:int,errors:array}
 */
function cri_link_checker_fix_all( $post_type = '', $post_ids = array(), $force = false ) {
	$types  = array_keys( cri_link_checker_post_types() );
	$ids    = array_map( 'intval', (array) $post_ids );
	$report = array( 'total' => 0, 'fixed' => 0, 'remaining' => 0, 'skipped' => 0, 'errors' => array() );
	if ( empty( $ids ) ) {
		$query_types = '' !== $post_type && in_array( $post_type, $types, true ) ? array( $post_type ) : $types;
		$ids         = get_posts(
			array(
				'post_type'           => $query_types,
				'post_status'         => cri_link_checker_post_statuses(),
				'posts_per_page'      => -1,
				'fields'              => 'ids',
				'orderby'             => 'ID',
				'order'               => 'ASC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'suppress_filters'    => true,
			)
		);
		$ids = array_map( 'intval', (array) $ids );
	}
	foreach ( $ids as $post_id ) {
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		if ( ! $force && 'fixed' === (string) get_post_meta( $post_id, '_cri_link_status', true ) ) {
			$report['skipped']++;
			continue;
		}
		$result = cri_link_checker_fix_post( $post_id, $force );
		$report['total']++;
		if ( is_wp_error( $result ) ) {
			$report['errors'][ $post_id ] = $result->get_error_message();
			$report['remaining']++;
			continue;
		}
		$status = (string) get_post_meta( $post_id, '_cri_link_status', true );
		if ( 'fixed' === $status ) {
			$report['fixed']++;
		} elseif ( in_array( $status, array( 'broken', 'redirect', 'unchecked', 'timeout' ), true ) ) {
			$report['remaining']++;
		}
	}
	return $report;
}

/**
 * Point d'entrée AJAX : corrige un contenu (redirections + médias locaux).
 */
function cri_link_checker_ajax_fix_post() {
	check_ajax_referer( 'cri_link_checker', 'nonce' );
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$post    = $post_id ? get_post( $post_id ) : null;
	$types   = cri_link_checker_post_types();
	if ( ! $post || ! isset( $types[ $post->post_type ] ) ) {
		wp_send_json_error( array( 'message' => 'Contenu introuvable.' ), 404 );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Accès refusé.' ), 403 );
	}
	$result = cri_link_checker_fix_post( $post_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
	}
	wp_send_json_success(
		array(
			'post_id'    => $post_id,
			'status'     => (string) get_post_meta( $post_id, '_cri_link_status', true ),
			'summary'    => $result['summary'],
			'checked_at' => $result['checked_at'],
		)
	);
}
add_action( 'wp_ajax_cri_link_fix_post', 'cri_link_checker_ajax_fix_post' );

/**
 * Point d’entrée AJAX : valide ou invalide manuellement une URL.
 */
function cri_link_checker_ajax_manual_url() {
	check_ajax_referer( 'cri_link_checker', 'nonce' );
	$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
	$url      = isset( $_POST['url'] ) && is_string( $_POST['url'] ) ? trim( wp_unslash( $_POST['url'] ) ) : '';
	$replacement_url = isset( $_POST['replacement_url'] ) && is_string( $_POST['replacement_url'] ) ? trim( wp_unslash( $_POST['replacement_url'] ) ) : '';
	$post     = $post_id ? get_post( $post_id ) : null;
	$types    = cri_link_checker_post_types();
	if ( ! $post || ! isset( $types[ $post->post_type ] ) ) {
		wp_send_json_error( array( 'message' => 'Contenu introuvable.' ), 404 );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Accès refusé.' ), 403 );
	}
	if ( '' === $url || ! in_array( $decision, array( 'validate', 'invalidate' ), true ) ) {
		wp_send_json_error( array( 'message' => 'Demande invalide.' ), 400 );
	}
	$result = cri_link_checker_manual_url( $post_id, $url, $decision, $replacement_url );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}
	wp_send_json_success(
		array(
			'post_id'  => $post_id,
			'decision' => $decision,
			'status'   => (string) get_post_meta( $post_id, '_cri_link_status', true ),
			'summary'  => isset( $result['summary'] ) ? $result['summary'] : array(),
		)
	);
}
add_action( 'wp_ajax_cri_link_manual_url', 'cri_link_checker_ajax_manual_url' );

/**
 * Décrit la correction automatique enregistrée pour un lien.
 *
 * @param array $link Lien issu du dernier contrôle.
 * @return array{action_key:string,action:string,diagnostic:string,new_url:string}
 */
function cri_link_checker_correction_info( $link ) {
	$url       = isset( $link['url'] ) ? html_entity_decode( trim( (string) $link['url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
	$status    = isset( $link['status'] ) ? (string) $link['status'] : '';
	$code      = isset( $link['code'] ) ? (int) $link['code'] : 0;
	$error     = isset( $link['error'] ) ? trim( (string) $link['error'] ) : '';
	$final     = isset( $link['final_url'] ) ? html_entity_decode( trim( (string) $link['final_url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
	$recovered = isset( $link['recovered_url'] ) ? html_entity_decode( trim( (string) $link['recovered_url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
	$info      = array( 'action_key' => 'replace', 'action' => 'Remplacement automatique', 'diagnostic' => '', 'new_url' => $final );
	if ( '' !== $recovered ) {
		$info['action_key'] = 'media';
		$info['action']     = 'Média Drupal récupéré et lien remplacé';
		$info['diagnostic'] = 'Ancien média Drupal introuvable';
		$info['new_url']    = $recovered;
		return $info;
	}
	if ( 'expired' === $status ) {
		$info['action_key'] = 'obsolete';
		$info['action']     = 'Lien obsolète : encart gris sans hyperlien';
		$info['diagnostic'] = '' !== $error ? $error : 'Domaine introuvable ou expiré';
		$info['new_url']    = '';
		return $info;
	}
	if ( 'redirect' === $status ) {
		if ( 404 === $code ) {
			$info['action_key'] = 'root';
			$info['action']     = 'Erreur 404 : remplacement par la racine du site';
			$info['diagnostic'] = 'HTTP 404 — page introuvable';
			$info['new_url']    = $final;
			return $info;
		}
		if ( '' !== $final && cri_link_checker_is_https_upgrade( $url, $final ) ) {
			$info['action_key'] = 'https';
			$info['action']     = 'Redirection : passage de HTTP à HTTPS';
			$info['diagnostic'] = 'Redirection HTTP ' . ( $code ? $code : 301 );
			$info['new_url']    = $final;
			return $info;
		}
		$info['action_key'] = 'redirect';
		$info['action']     = 'Redirection : remplacement par l’URL finale';
		$info['diagnostic'] = $code ? 'Redirection HTTP ' . $code : 'Redirection HTTP';
		$info['new_url']    = $final;
		return $info;
	}
	if ( '' !== $error ) {
		$info['diagnostic'] = $error;
	} elseif ( $code > 0 ) {
		$info['diagnostic'] = 'HTTP ' . $code;
	} else {
		$info['diagnostic'] = 'Lien corrigé';
	}
	return $info;
}

/**
 * Rassemble les corrections de liens enregistrées pour un type de contenu ou pour tous.
 *
 * @param string $scope Type de contenu, ou « all » pour tous les types suivis.
 * @return array<int,array<string,mixed>> Lignes de correction.
 */
function cri_link_checker_collect_corrections( $scope = 'all' ) {
	$types = cri_link_checker_post_types();
	if ( 'all' === $scope ) {
		$selected = array_keys( $types );
	} elseif ( isset( $types[ $scope ] ) ) {
		$selected = array( $scope );
	} else {
		return array();
	}
	$ids = get_posts(
		array(
			'post_type'           => $selected,
			'post_status'         => cri_link_checker_post_statuses(),
			'posts_per_page'      => -1,
			'fields'              => 'ids',
			'orderby'             => 'ID',
			'order'               => 'ASC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'suppress_filters'    => true,
		)
	);
	$rows = array();
	foreach ( array_map( 'intval', (array) $ids ) as $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			continue;
		}
		$result = get_post_meta( $post_id, '_cri_link_check', true );
		if ( ! is_array( $result ) || empty( $result['links'] ) || ! is_array( $result['links'] ) ) {
			continue;
		}
		$checked     = isset( $result['checked_at'] ) ? (int) $result['checked_at'] : 0;
		$state       = get_post_status_object( $post->post_status );
		$state_label = $state ? $state->label : (string) $post->post_status;
		$title       = html_entity_decode( wp_strip_all_tags( (string) get_the_title( $post_id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( '' === trim( $title ) ) {
			$title = '(Sans titre)';
		}
		foreach ( $result['links'] as $link ) {
			if ( ! is_array( $link ) || empty( $link['replaced'] ) ) {
				continue;
			}
			$info   = cri_link_checker_correction_info( $link );
			$url    = isset( $link['url'] ) ? html_entity_decode( trim( (string) $link['url'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
			$source = '';
			if ( ! empty( $link['sources'] ) && is_array( $link['sources'] ) ) {
				$source = implode( ', ', array_map( 'strval', $link['sources'] ) );
			}
			$rows[] = array(
				'post_type'   => $post->post_type,
				'type_label'  => isset( $types[ $post->post_type ] ) ? $types[ $post->post_type ] : $post->post_type,
				'post_id'     => $post_id,
				'title'       => $title,
				'post_status' => $state_label,
				'date'        => $checked ? wp_date( 'd/m/Y H:i', $checked ) : '',
				'url'         => $url,
				'diagnostic'  => $info['diagnostic'],
				'action_key'  => $info['action_key'],
				'action'      => $info['action'],
				'new_url'     => $info['new_url'],
				'source'      => $source,
			);
		}
	}
	$order = array_flip( array_keys( $types ) );
	usort(
		$rows,
		static function ( $a, $b ) use ( $order ) {
			$oa = isset( $order[ $a['post_type'] ] ) ? $order[ $a['post_type'] ] : 999;
			$ob = isset( $order[ $b['post_type'] ] ) ? $order[ $b['post_type'] ] : 999;
			if ( $oa !== $ob ) {
				return $oa <=> $ob;
			}
			$title_cmp = strcasecmp( $a['title'], $b['title'] );
			if ( 0 !== $title_cmp ) {
				return $title_cmp;
			}
			return strcasecmp( $a['url'], $b['url'] );
		}
	);
	return $rows;
}

/**
 * Échappe une valeur texte pour un flux XML.
 *
 * @param mixed $value Valeur.
 * @return string
 */
function cri_link_checker_xlsx_escape( $value ) {
	$value = (string) $value;
	if ( function_exists( 'wp_check_invalid_utf8' ) ) {
		$value = wp_check_invalid_utf8( $value );
	}
	$value = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value );
	return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8' );
}

/**
 * Lettre de colonne Excel à partir de son indice zéro.
 *
 * @param int $index Indice de colonne.
 * @return string
 */
function cri_link_checker_xlsx_column_letter( $index ) {
	$number = (int) $index + 1;
	$letter = '';
	while ( $number > 0 ) {
		$remainder = ( $number - 1 ) % 26;
		$letter    = chr( 65 + $remainder ) . $letter;
		$number    = intdiv( $number - 1, 26 );
	}
	return $letter;
}

/**
 * Construit une feuille de calcul XML pour le classeur Excel.
 *
 * @param array<int,string>  $headers     En-têtes de colonnes.
 * @param array<int,array>   $rows        Lignes de valeurs.
 * @param array<int,float>   $widths      Largeurs de colonnes.
 * @param bool               $first_sheet Feuille sélectionnée à l'ouverture.
 * @return string
 */
function cri_link_checker_xlsx_sheet( $headers, $rows, $widths, $first_sheet = false ) {
	$headers   = array_values( (array) $headers );
	$rows      = array_values( (array) $rows );
	$max_row   = count( $rows ) + 1;
	$last_col  = cri_link_checker_xlsx_column_letter( count( $headers ) - 1 );
	$body      = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
	$body     .= '<dimension ref="A1:' . $last_col . $max_row . '"/>';
	$body     .= '<sheetViews><sheetView' . ( $first_sheet ? ' tabSelected="1"' : '' ) . ' workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
	$body     .= '<sheetFormatPr defaultRowHeight="15"/><cols>';
	foreach ( array_values( (array) $widths ) as $width_index => $width_value ) {
		$width_number = (float) $width_value;
		$body        .= '<col min="' . ( $width_index + 1 ) . '" max="' . ( $width_index + 1 ) . '" width="' . $width_number . '" customWidth="1"/>';
	}
	$body .= '</cols><sheetData>';
	$all_rows = array_merge( array( $headers ), $rows );
	foreach ( $all_rows as $row_index => $row_values ) {
		$row_number = $row_index + 1;
		$style      = 1 === $row_number ? '1' : '2';
		$body      .= '<row r="' . $row_number . '"' . ( 1 === $row_number ? ' ht="28" customHeight="1"' : '' ) . '>';
		$col_index  = 0;
		foreach ( array_values( (array) $row_values ) as $value ) {
			$ref = cri_link_checker_xlsx_column_letter( $col_index ) . $row_number;
			if ( is_int( $value ) || is_float( $value ) ) {
				$body .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>';
			} else {
				$body .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . cri_link_checker_xlsx_escape( $value ) . '</t></is></c>';
			}
			$col_index++;
		}
		$body .= '</row>';
	}
	$body .= '</sheetData><autoFilter ref="A1:' . $last_col . $max_row . '"/></worksheet>';
	return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . $body;
}

/**
 * Écrit un classeur Excel .xlsx minimal à partir de feuilles XML.
 *
 * @param string                           $path   Chemin du fichier temporaire.
 * @param array<int,array{name:string,xml:string}> $sheets Feuilles du classeur.
 * @return true|WP_Error
 */
function cri_link_checker_write_xlsx( $path, $sheets ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'cri_lc_zip_missing', 'Extension ZIP de PHP indisponible.' );
	}
	$zip = new ZipArchive();
	@unlink( $path );
	if ( true !== $zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
		return new WP_Error( 'cri_lc_zip_open', 'Impossible de créer le classeur Excel.' );
	}
	$sheet_overrides = '';
	$sheet_defs      = '';
	$sheet_rels      = '';
	$sheet_number    = 0;
	foreach ( $sheets as $sheet ) {
		$sheet_number++;
		$sheet_name      = isset( $sheet['name'] ) ? (string) $sheet['name'] : 'Feuille ' . $sheet_number;
		$sheet_xml       = isset( $sheet['xml'] ) ? (string) $sheet['xml'] : '';
		$sheet_overrides .= '<Override PartName="/xl/worksheets/sheet' . $sheet_number . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
		$sheet_defs      .= '<sheet name="' . cri_link_checker_xlsx_escape( $sheet_name ) . '" sheetId="' . $sheet_number . '" r:id="rId' . $sheet_number . '"/>';
		$sheet_rels      .= '<Relationship Id="rId' . $sheet_number . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheet_number . '.xml"/>';
		if ( ! $zip->addFromString( 'xl/worksheets/sheet' . $sheet_number . '.xml', $sheet_xml ) ) {
			$zip->close();
			return new WP_Error( 'cri_lc_zip_write', 'Impossible d’écrire une feuille du classeur Excel.' );
		}
	}
	$styles_rel_id = 'rId' . ( $sheet_number + 1 );
	$sheet_rels   .= '<Relationship Id="' . $styles_rel_id . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
	$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
		. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
		. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
		. '<Default Extension="xml" ContentType="application/xml"/>'
		. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
		. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
		. $sheet_overrides
		. '</Types>';
	$root_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
		. '</Relationships>';
	$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
		. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
		. '<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="12000"/></bookViews>'
		. '<sheets>' . $sheet_defs . '</sheets></workbook>';
	$workbook_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. $sheet_rels
		. '</Relationships>';
	$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
		. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
		. '<fonts count="2"><font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font></fonts>'
		. '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF067BA8"/><bgColor indexed="64"/></patternFill></fill></fills>'
		. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
		. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
		. '<cellXfs count="3">'
		. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
		. '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
		. '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
		. '</cellXfs>'
		. '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
		. '<dxfs count="0"/>'
		. '<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
		. '</styleSheet>';
	$entries = array(
		'[Content_Types].xml'        => $content_types,
		'_rels/.rels'                => $root_rels,
		'xl/workbook.xml'            => $workbook,
		'xl/_rels/workbook.xml.rels' => $workbook_rels,
		'xl/styles.xml'              => $styles,
	);
	foreach ( $entries as $entry_name => $entry_xml ) {
		if ( ! $zip->addFromString( $entry_name, $entry_xml ) ) {
			$zip->close();
			return new WP_Error( 'cri_lc_zip_write', 'Impossible d’écrire la structure du classeur Excel.' );
		}
	}
	if ( ! $zip->close() ) {
		return new WP_Error( 'cri_lc_zip_close', 'Impossible de finaliser le classeur Excel.' );
	}
	return true;
}

/**
 * Télécharge les corrections au format CSV de secours, lisible par Excel.
 *
 * @param string             $filename Nom du fichier.
 * @param array<int,string>  $headers  En-têtes.
 * @param array<int,array>   $rows     Lignes.
 */
function cri_link_checker_send_corrections_csv( $filename, $headers, $rows ) {
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	$out = fopen( 'php://output', 'w' );
	if ( ! $out ) {
		return;
	}
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, $headers, ';', '"', '' );
	foreach ( $rows as $row ) {
		fputcsv( $out, $row, ';', '"', '' );
	}
	fclose( $out );
}

/**
 * Point d'entrée admin-post : exporte les corrections de liens en Excel.
 */
function cri_link_checker_export_corrections() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Accès refusé.', 'cri' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'cri_link_checker_export_corrections' );
	$types = cri_link_checker_post_types();
	$scope = isset( $_GET['scope'] ) ? sanitize_key( wp_unslash( $_GET['scope'] ) ) : 'all';
	if ( 'all' !== $scope && ! isset( $types[ $scope ] ) ) {
		$scope = 'all';
	}
	$rows    = cri_link_checker_collect_corrections( $scope );
	$headers = array( 'Type de contenu', 'ID', 'Titre du contenu', 'Statut du contenu', 'Date de correction', 'URL en erreur', 'Diagnostic initial', 'Action corrective', 'Nouvelle URL', 'Source du lien' );
	$export_rows = array();
	foreach ( $rows as $row ) {
		$new_value = '' !== $row['new_url'] ? $row['new_url'] : ( 'obsolete' === $row['action_key'] ? 'Aucune (lien retiré)' : '—' );
		$export_rows[] = array( $row['type_label'], (int) $row['post_id'], $row['title'], $row['post_status'], $row['date'], $row['url'], $row['diagnostic'], $row['action'], $new_value, $row['source'] );
	}
	$selected_types = 'all' === $scope ? $types : array( $scope => $types[ $scope ] );
	$stats          = array();
	foreach ( $selected_types as $type_key => $type_label ) {
		$stats[ $type_key ] = array( 'label' => $type_label, 'total' => 0, 'posts' => array(), 'media' => 0, 'redirect' => 0, 'obsolete' => 0, 'other' => 0 );
	}
	foreach ( $rows as $row ) {
		$type_key = $row['post_type'];
		if ( ! isset( $stats[ $type_key ] ) ) {
			continue;
		}
		$stats[ $type_key ]['total']++;
		$stats[ $type_key ]['posts'][ (int) $row['post_id'] ] = true;
		if ( 'media' === $row['action_key'] ) {
			$stats[ $type_key ]['media']++;
		} elseif ( 'obsolete' === $row['action_key'] ) {
			$stats[ $type_key ]['obsolete']++;
		} elseif ( in_array( $row['action_key'], array( 'https', 'root', 'redirect' ), true ) ) {
			$stats[ $type_key ]['redirect']++;
		} else {
			$stats[ $type_key ]['other']++;
		}
	}
	$summary_rows = array();
	foreach ( $stats as $stat ) {
		$summary_rows[] = array( $stat['label'], (int) $stat['total'], count( $stat['posts'] ), (int) $stat['media'], (int) $stat['redirect'], (int) $stat['obsolete'], (int) $stat['other'] );
	}
	$sheet_one   = cri_link_checker_xlsx_sheet( $headers, $export_rows, array( 18, 8, 42, 15, 18, 55, 36, 50, 55, 26 ), true );
	$sheet_two   = cri_link_checker_xlsx_sheet( array( 'Type de contenu', 'Total des corrections', 'Contenus concernés', 'Médias Drupal', 'Redirections / HTTPS / 404', 'Liens obsolètes', 'Autres' ), $summary_rows, array( 24, 20, 20, 18, 28, 18, 12 ), false );
	$scope_slug  = 'all' === $scope ? 'tous-types' : sanitize_title( $types[ $scope ] );
	$date_slug   = wp_date( 'Y-m-d' );
	$filename    = 'corrections-liens-' . $scope_slug . '-' . $date_slug . '.xlsx';
	if ( ! class_exists( 'ZipArchive' ) ) {
		cri_link_checker_send_corrections_csv( preg_replace( '/\.xlsx$/', '.csv', $filename ), $headers, $export_rows );
		exit;
	}
	$tmp_path = tempnam( sys_get_temp_dir(), 'cri-lc-' );
	if ( ! $tmp_path ) {
		wp_die( esc_html__( 'Impossible de préparer le fichier temporaire de l’export.', 'cri' ) );
	}
	$built = cri_link_checker_write_xlsx(
		$tmp_path,
		array(
			array( 'name' => 'Corrections', 'xml' => $sheet_one ),
			array( 'name' => 'Synthèse par type', 'xml' => $sheet_two ),
		)
	);
	if ( is_wp_error( $built ) ) {
		@unlink( $tmp_path );
		wp_die( esc_html( $built->get_error_message() ) );
	}
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
	header( 'Content-Length: ' . filesize( $tmp_path ) );
	readfile( $tmp_path );
	@unlink( $tmp_path );
	exit;
}
add_action( 'admin_post_cri_link_checker_export_corrections', 'cri_link_checker_export_corrections' );

/**
 * Statistiques vides du tableau de bord des liens.
 *
 * @return array<string,int|float|null>
 */
function cri_link_checker_dashboard_empty_stats() {
	return array(
		'contents_total'   => 0,
		'contents_checked' => 0,
		'links_total'      => 0,
		'initial_errors'   => 0,
		'corrected'        => 0,
		'remaining'        => 0,
		'rate'             => null,
		'redirect'         => 0,
		'root'             => 0,
		'obsolete'         => 0,
		'media'            => 0,
		'other'            => 0,
		'valid'            => 0,
		'timeout'          => 0,
		'pending_redirect' => 0,
		'pending_expired'  => 0,
		'broken'           => 0,
		'invalid'          => 0,
	);
}

/**
 * Agrège les statistiques des liens et corrections pour tous les types de contenu.
 *
 * @return array{types:array<string,string>,stats:array<string,array<string,int|float|null>>,totals:array<string,int|float|null>}
 */
function cri_link_checker_dashboard_data() {
	$types = cri_link_checker_post_types();
	$stats = array();
	foreach ( array_keys( $types ) as $type_key ) {
		$stats[ $type_key ] = cri_link_checker_dashboard_empty_stats();
	}
	$ids = get_posts(
		array(
			'post_type'           => array_keys( $types ),
			'post_status'         => cri_link_checker_post_statuses(),
			'posts_per_page'      => -1,
			'fields'              => 'ids',
			'orderby'             => 'ID',
			'order'               => 'ASC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'suppress_filters'    => true,
		)
	);
	foreach ( array_map( 'intval', (array) $ids ) as $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || ! isset( $stats[ $post->post_type ] ) ) {
			continue;
		}
		$type_key = $post->post_type;
		$stats[ $type_key ]['contents_total']++;
		$status = (string) get_post_meta( $post_id, '_cri_link_status', true );
		if ( '' !== $status ) {
			$stats[ $type_key ]['contents_checked']++;
		}
		$result = get_post_meta( $post_id, '_cri_link_check', true );
		if ( ! is_array( $result ) || empty( $result['links'] ) || ! is_array( $result['links'] ) ) {
			continue;
		}
		foreach ( $result['links'] as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}
			$stats[ $type_key ]['links_total']++;
			if ( ! empty( $link['replaced'] ) ) {
				$info = cri_link_checker_correction_info( $link );
				$key  = $info['action_key'];
				$stats[ $type_key ]['corrected']++;
				$stats[ $type_key ]['initial_errors']++;
				if ( 'redirect' === $key || 'https' === $key ) {
					$stats[ $type_key ]['redirect']++;
				} elseif ( 'root' === $key ) {
					$stats[ $type_key ]['root']++;
				} elseif ( 'obsolete' === $key ) {
					$stats[ $type_key ]['obsolete']++;
				} elseif ( 'media' === $key ) {
					$stats[ $type_key ]['media']++;
				} else {
					$stats[ $type_key ]['other']++;
				}
				continue;
			}
			$link_status = isset( $link['status'] ) ? (string) $link['status'] : '';
			if ( 'ok' === $link_status || 'manual_ok' === $link_status ) {
				$stats[ $type_key ]['valid']++;
			} elseif ( 'timeout' === $link_status ) {
				$stats[ $type_key ]['timeout']++;
			} elseif ( 'redirect' === $link_status ) {
				$stats[ $type_key ]['pending_redirect']++;
				$stats[ $type_key ]['initial_errors']++;
			} elseif ( 'expired' === $link_status ) {
				$stats[ $type_key ]['pending_expired']++;
				$stats[ $type_key ]['initial_errors']++;
			} elseif ( 'broken' === $link_status ) {
				$stats[ $type_key ]['broken']++;
				$stats[ $type_key ]['initial_errors']++;
			} elseif ( 'invalid' === $link_status ) {
				$stats[ $type_key ]['invalid']++;
				$stats[ $type_key ]['initial_errors']++;
			}
		}
	}
	$sum_keys = array( 'contents_total', 'contents_checked', 'links_total', 'initial_errors', 'corrected', 'redirect', 'root', 'obsolete', 'media', 'other', 'valid', 'timeout', 'pending_redirect', 'pending_expired', 'broken', 'invalid' );
	$totals   = cri_link_checker_dashboard_empty_stats();
	foreach ( $stats as &$stat ) {
		$stat['remaining'] = max( 0, (int) $stat['initial_errors'] - (int) $stat['corrected'] );
		$stat['rate']      = (int) $stat['initial_errors'] > 0 ? round( (int) $stat['corrected'] / (int) $stat['initial_errors'] * 100, 1 ) : null;
		foreach ( $sum_keys as $sum_key ) {
			$totals[ $sum_key ] += (int) $stat[ $sum_key ];
		}
	}
	unset( $stat );
	$totals['remaining'] = max( 0, (int) $totals['initial_errors'] - (int) $totals['corrected'] );
	$totals['rate']      = (int) $totals['initial_errors'] > 0 ? round( (int) $totals['corrected'] / (int) $totals['initial_errors'] * 100, 1 ) : null;
	return array( 'types' => $types, 'stats' => $stats, 'totals' => $totals );
}

/**
 * Met en forme un taux de correction.
 *
 * @param float|null $rate Taux en pourcentage.
 * @return string
 */
function cri_link_checker_format_rate( $rate ) {
	return null === $rate ? '—' : number_format_i18n( (float) $rate, 1 ) . ' %';
}

/**
 * Affiche le tableau de bord global des corrections de liens.
 */
function cri_link_checker_render_dashboard() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Accès refusé.', 'cri' ), '', array( 'response' => 403 ) );
	}
	$types = cri_link_checker_post_types();
	$scope = isset( $_GET['scope'] ) ? sanitize_key( wp_unslash( $_GET['scope'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'all' !== $scope && ! isset( $types[ $scope ] ) ) {
		$scope = 'all';
	}
	$data      = cri_link_checker_dashboard_data();
	$all_stats = $data['stats'];
	$grand     = $data['totals'];
	$stats     = 'all' === $scope ? $all_stats : array( $scope => $all_stats[ $scope ] );
	$totals    = 'all' === $scope ? $grand : $all_stats[ $scope ];
	$base_url  = admin_url( 'admin.php?page=cri-link-dashboard' );
	$export_url = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'cri_link_checker_export_corrections',
				'scope'  => $scope,
			),
			admin_url( 'admin-post.php' )
		),
		'cri_link_checker_export_corrections'
	);
	$export_all_url = wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'cri_link_checker_export_corrections',
				'scope'  => 'all',
			),
			admin_url( 'admin-post.php' )
		),
		'cri_link_checker_export_corrections'
	);
	$rate         = $totals['rate'];
	$rate_display = cri_link_checker_format_rate( $rate );
	$bar_width    = null === $rate ? 0 : max( 0, min( 100, (float) $rate ) );
	$corrected_n  = (int) $totals['corrected'];
	$remaining_n  = (int) $totals['remaining'];
	$initial_n    = (int) $totals['initial_errors'];
	$corrected_text = ( 0 === $corrected_n || 1 === $corrected_n ) ? 'lien corrigé' : 'liens corrigés';
	if ( $initial_n > 0 ) {
		$summary_text = sprintf( '%1$s %2$s sur %3$s en erreur — reste %4$s à vérifier.', number_format_i18n( $corrected_n ), $corrected_text, number_format_i18n( $initial_n ), number_format_i18n( $remaining_n ) );
	} else {
		$summary_text = 'Aucun lien en erreur au départ.';
	}
	$share = static function ( $value, $total ) {
		if ( $total <= 0 ) {
			return '—';
		}
		return number_format_i18n( round( $value / $total * 100, 1 ), 1 ) . ' % des corrections';
	};
	$export_label = 'all' === $scope ? 'Exporter toutes les corrections (Excel)' : 'Exporter les corrections — ' . $types[ $scope ] . ' (Excel)';
	$pending_redirect_n    = (int) $totals['pending_redirect'];
	$pending_redirect_text = sprintf( '%s %s en attente', number_format_i18n( $pending_redirect_n ), ( 0 === $pending_redirect_n || 1 === $pending_redirect_n ) ? 'redirection' : 'redirections' );
	$contents_total_n      = (int) $totals['contents_total'];
	$contents_total_text   = sprintf( 'sur %s %s', number_format_i18n( $contents_total_n ), ( 0 === $contents_total_n || 1 === $contents_total_n ) ? 'contenu' : 'contenus' );
	?>
	<div class="wrap cri-lc-wrap cri-lc-dashboard">
		<h1>Tableau de bord des liens <span class="title-count">— corrections</span></h1>
		<p class="description cri-lc-dashboard__lead">Vue globale des liens détectés en erreur et des corrections effectuées, par type de contenu ou pour tous les contenus.</p>

		<nav class="cri-lc-tabs" aria-label="Filtrer par type de contenu">
			<a class="cri-lc-tab<?php echo 'all' === $scope ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'scope', 'all', $base_url ) ); ?>"<?php echo 'all' === $scope ? ' aria-current="page"' : ''; ?>>Tous les contenus <span class="cri-lc-tab-count"><?php echo esc_html( number_format_i18n( (int) $grand['corrected'] ) ); ?></span></a>
			<?php foreach ( $types as $type_key => $type_label ) : ?>
				<a class="cri-lc-tab<?php echo $scope === $type_key ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'scope', $type_key, $base_url ) ); ?>"<?php echo $scope === $type_key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $type_label ); ?> <span class="cri-lc-tab-count"><?php echo esc_html( number_format_i18n( (int) $all_stats[ $type_key ]['corrected'] ) ); ?></span></a>
			<?php endforeach; ?>
		</nav>

		<div class="cri-lc-toolbar cri-lc-dashboard__toolbar">
			<a class="button button-primary" href="<?php echo esc_url( $export_url ); ?>"><?php echo esc_html( $export_label ); ?></a>
			<?php if ( 'all' !== $scope ) : ?>
				<a class="button" href="<?php echo esc_url( $export_all_url ); ?>">Exporter tous les types (Excel)</a>
			<?php endif; ?>
		</div>

		<p class="cri-lc-summary-line"><strong><?php echo esc_html( $summary_text ); ?></strong></p>

		<div class="cri-lc-stats">
			<div class="cri-lc-stat cri-lc-stat--warn">
				<span class="cri-lc-stat__label">Liens en erreur au départ</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( $initial_n ) ); ?></span>
				<span class="cri-lc-stat__hint">liens à corriger ou déjà corrigés</span>
			</div>
			<div class="cri-lc-stat cri-lc-stat--ok">
				<span class="cri-lc-stat__label">Corrections effectuées</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( $corrected_n ) ); ?></span>
				<span class="cri-lc-stat__hint"><?php echo esc_html( $rate_display ); ?> des liens en erreur</span>
			</div>
			<div class="cri-lc-stat cri-lc-stat--blue">
				<span class="cri-lc-stat__label">Reste à vérifier</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( $remaining_n ) ); ?></span>
				<span class="cri-lc-stat__hint"><?php echo esc_html( $pending_redirect_text ); ?></span>
			</div>
			<div class="cri-lc-stat cri-lc-stat--gray">
				<span class="cri-lc-stat__label">Contenus analysés</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( (int) $totals['contents_checked'] ) ); ?></span>
				<span class="cri-lc-stat__hint"><?php echo esc_html( $contents_total_text ); ?></span>
			</div>
		</div>

		<div class="cri-lc-rate">
			<div class="cri-lc-rate__track" role="progressbar" aria-label="Part de correction effectuée" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( null === $rate ? 0 : (int) round( $rate ) ); ?>"><div class="cri-lc-rate__bar" style="width:<?php echo esc_attr( $bar_width ); ?>%"></div></div>
			<span class="cri-lc-rate__label"><strong><?php echo esc_html( $rate_display ); ?></strong> corrigé</span>
		</div>

		<h2>Répartition des corrections effectuées</h2>
		<div class="cri-lc-stats">
			<div class="cri-lc-stat cri-lc-stat--blue">
				<span class="cri-lc-stat__label">Redirections 301 / HTTPS</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( (int) $totals['redirect'] ) ); ?></span>
				<span class="cri-lc-stat__hint"><?php echo esc_html( $share( (int) $totals['redirect'], $corrected_n ) ); ?></span>
			</div>
			<div class="cri-lc-stat cri-lc-stat--warn">
				<span class="cri-lc-stat__label">Erreurs 404 → racine</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( (int) $totals['root'] ) ); ?></span>
				<span class="cri-lc-stat__hint"><?php echo esc_html( $share( (int) $totals['root'], $corrected_n ) ); ?></span>
			</div>
			<div class="cri-lc-stat cri-lc-stat--gray">
				<span class="cri-lc-stat__label">Liens grisés (obsolètes)</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( (int) $totals['obsolete'] ) ); ?></span>
				<span class="cri-lc-stat__hint"><?php echo esc_html( $share( (int) $totals['obsolete'], $corrected_n ) ); ?></span>
			</div>
			<div class="cri-lc-stat cri-lc-stat--ok">
				<span class="cri-lc-stat__label">Médias Drupal récupérés</span>
				<span class="cri-lc-stat__value"><?php echo esc_html( number_format_i18n( (int) $totals['media'] ) ); ?></span>
				<span class="cri-lc-stat__hint"><?php echo esc_html( $share( (int) $totals['media'], $corrected_n ) ); ?></span>
			</div>
		</div>

		<h2>Détail par type de contenu</h2>
		<div class="cri-lc-dashboard-table-wrap">
		<table class="wp-list-table widefat fixed striped cri-lc-dashboard-table">
			<thead>
				<tr>
					<th scope="col">Type de contenu</th>
					<th scope="col" class="num">Contenus analysés</th>
					<th scope="col" class="num">Liens en erreur au départ</th>
					<th scope="col" class="num">Corrections effectuées</th>
					<th scope="col">Taux de correction</th>
					<th scope="col" class="num">Redirections 301 / HTTPS</th>
					<th scope="col" class="num">404 → racine</th>
					<th scope="col" class="num">Liens grisés</th>
					<th scope="col" class="num">Médias Drupal</th>
					<th scope="col" class="num">Reste à vérifier</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $stats as $type_key => $row ) : ?>
					<?php $row_bar = null === $row['rate'] ? 0 : max( 0, min( 100, (float) $row['rate'] ) ); ?>
					<tr>
						<td><strong><a href="<?php echo esc_url( add_query_arg( 'scope', $type_key, $base_url ) ); ?>"><?php echo esc_html( $types[ $type_key ] ); ?></a></strong></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['contents_checked'] ) ); ?> / <?php echo esc_html( number_format_i18n( (int) $row['contents_total'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['initial_errors'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['corrected'] ) ); ?></td>
						<td class="cri-lc-rate-cell">
							<?php echo esc_html( cri_link_checker_format_rate( $row['rate'] ) ); ?>
							<span class="cri-lc-mini-rate" aria-hidden="true"><span style="width:<?php echo esc_attr( $row_bar ); ?>%"></span></span>
						</td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['redirect'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['root'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['obsolete'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['media'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $row['remaining'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<?php if ( 'all' === $scope ) : ?>
				<tfoot>
					<tr>
						<th scope="row">Tous les contenus</th>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['contents_checked'] ) ); ?> / <?php echo esc_html( number_format_i18n( (int) $grand['contents_total'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['initial_errors'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['corrected'] ) ); ?></td>
						<td><?php echo esc_html( cri_link_checker_format_rate( $grand['rate'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['redirect'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['root'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['obsolete'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['media'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $grand['remaining'] ) ); ?></td>
					</tr>
				</tfoot>
			<?php endif; ?>
		</table>
		</div>
		<p class="description">Le nombre de liens en erreur au départ additionne les corrections effectuées et les liens restant à vérifier (cassés, invalides, obsolètes ou redirections non encore remplacées). Les délais dépassés sont suivis séparément : <?php echo esc_html( number_format_i18n( (int) $totals['timeout'] ) ); ?> actuellement. Les liens valides et les contenus sans lien ne sont pas comptés.</p>
	</div>
	<?php
}

/**
 * Libellés des statuts d'analyse.
 *
 * @return array<string,string>
 */
function cri_link_checker_status_labels() {
	return array(
		'broken'    => 'À vérifier',
		'timeout'   => 'Délai dépassé',
		'redirect'  => 'Redirections',
		'fixed'     => 'Corrigé',
		'ok'        => 'Valides',
		'manual_ok' => '✋ Validés manuellement',
		'none'      => 'Sans lien',
		'unchecked' => 'Non vérifié',
	);
}

/**
 * Pastille de statut d'un contenu.
 *
 * @param string $status  Statut.
 * @param int    $post_id Identifiant du contenu, facultatif pour afficher le nombre.
 * @return string HTML.
 */
function cri_link_checker_badge_html( $status, $post_id = 0 ) {
	$labels = cri_link_checker_status_labels();
	$status = isset( $labels[ $status ] ) ? $status : 'unchecked';
	$label  = $labels[ $status ];
	$count  = 0;
	if ( $post_id ) {
		if ( 'broken' === $status ) {
			$count = (int) get_post_meta( $post_id, '_cri_link_issues', true );
		} elseif ( 'timeout' === $status ) {
			$count = (int) get_post_meta( $post_id, '_cri_link_timeouts', true );
		} elseif ( 'redirect' === $status ) {
			$count = (int) get_post_meta( $post_id, '_cri_link_redirects', true );
		} elseif ( 'fixed' === $status ) {
			$count = (int) get_post_meta( $post_id, '_cri_link_replaced', true );
		} elseif ( 'manual_ok' === $status ) {
			$count = (int) get_post_meta( $post_id, '_cri_link_manual_count', true );
		}
	}
	if ( $count > 0 ) {
		$label .= ' (' . number_format_i18n( $count ) . ')';
	}
	return '<span class="cri-lc-badge cri-lc-badge--' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
}

/**
 * Compte les contenus d'un type par statut d'analyse.
 *
 * @param string $post_type Type de contenu.
 * @return array<string,int>
 */
function cri_link_checker_counts( $post_type ) {
	static $cache = array();
	if ( isset( $cache[ $post_type ] ) ) {
		return $cache[ $post_type ];
	}
	$base = array(
		'post_type'        => $post_type,
		'post_status'      => cri_link_checker_post_statuses(),
		'posts_per_page'   => 1,
		'fields'           => 'ids',
		'ignore_sticky_posts' => true,
		'suppress_filters' => true,
	);
	$all        = new WP_Query( $base );
	$counts     = array( 'all' => (int) $all->found_posts, 'broken' => 0, 'timeout' => 0, 'redirect' => 0, 'fixed' => 0, 'ok' => 0, 'manual_ok' => 0, 'none' => 0, 'unchecked' => 0 );
	foreach ( array( 'broken', 'timeout', 'redirect', 'fixed', 'ok', 'manual_ok', 'none' ) as $status ) {
		$args = array_merge(
			$base,
			array(
				'meta_key'   => '_cri_link_status',
				'meta_value' => $status,
			)
		);
		$query = new WP_Query( $args );
		$counts[ $status ] = (int) $query->found_posts;
	}
	$unchecked = new WP_Query(
		array_merge(
			$base,
			array(
				'meta_query' => array(
					array(
						'key'     => '_cri_link_status',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		)
	);
	$counts['unchecked'] = (int) $unchecked->found_posts;
	$cache[ $post_type ] = $counts;
	return $counts;
}

/**
 * Ajoute une colonne de statut dans les listes d'administration des contenus.
 */
function cri_link_checker_add_admin_columns() {
	foreach ( array_keys( cri_link_checker_post_types() ) as $type ) {
		add_filter(
			'manage_' . $type . '_posts_columns',
			function ( $columns ) {
				$columns['cri_links'] = 'Liens';
				return $columns;
			},
			20
		);
		add_action(
			'manage_' . $type . '_posts_custom_column',
			function ( $column, $post_id ) use ( $type ) {
				if ( 'cri_links' !== $column ) {
					return;
				}
				$status = (string) get_post_meta( $post_id, '_cri_link_status', true );
				if ( '' === $status ) {
					$status = 'unchecked';
				}
				$url = admin_url( 'edit.php?post_type=' . $type . '&page=cri-link-checker-' . $type . '&link_status=' . $status );
				echo '<a class="cri-lc-admin-column" href="' . esc_url( $url ) . '">' . cri_link_checker_badge_html( $status, (int) $post_id ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			},
			10,
			2
		);
	}
}
add_action( 'admin_init', 'cri_link_checker_add_admin_columns' );

/**
 * Affiche l'écran « Vérifier Liens 🖇️ » d'un type de contenu.
 *
 * @param string $post_type Type de contenu.
 * @param string $label     Libellé du type.
 */
function cri_link_checker_render_page( $post_type = 'page', $label = 'Pages' ) {
	$types = cri_link_checker_post_types();
	if ( ! isset( $types[ $post_type ] ) ) {
		return;
	}
	$object = get_post_type_object( $post_type );
	$cap    = ( $object && ! empty( $object->cap->edit_posts ) ) ? $object->cap->edit_posts : 'edit_posts';
	if ( ! current_user_can( $cap ) ) {
		wp_die( esc_html__( 'Accès refusé.', 'cri' ), '', array( 'response' => 403 ) );
	}

	$allowed_filters = array( 'all', 'broken', 'timeout', 'redirect', 'fixed', 'ok', 'manual_ok', 'unchecked', 'none' );
	$current_filter  = isset( $_GET['link_status'] ) ? sanitize_key( wp_unslash( $_GET['link_status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $current_filter, $allowed_filters, true ) ) {
		$current_filter = 'all';
	}
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$per_page = 25;

	$args = array(
		'post_type'           => $post_type,
		'post_status'         => cri_link_checker_post_statuses(),
		'posts_per_page'      => $per_page,
		'paged'               => $paged,
		'orderby'             => 'modified',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
	);
	if ( '' !== $search ) {
		$args['s'] = $search;
	}
	if ( 'unchecked' === $current_filter ) {
		$args['meta_query'] = array(
			array(
				'key'     => '_cri_link_status',
				'compare' => 'NOT EXISTS',
			),
		);
	} elseif ( in_array( $current_filter, array( 'broken', 'timeout', 'redirect', 'fixed', 'ok', 'manual_ok', 'none' ), true ) ) {
		$args['meta_key']   = '_cri_link_status';
		$args['meta_value'] = $current_filter;
	}
	$query = new WP_Query( $args );

	$base_url = admin_url( 'edit.php?post_type=' . $post_type . '&page=cri-link-checker-' . $post_type );
	$counts = cri_link_checker_counts( $post_type );
	$filters = array(
		'all'       => 'Tous',
		'broken'    => 'À vérifier',
		'timeout'   => 'Délais dépassés',
		'redirect'  => 'Redirections',
		'fixed'     => 'Corrigés',
		'unchecked' => 'Non vérifiés',
		'ok'        => 'Valides',
		'manual_ok' => '✋ Validés manuellement',
		'none'      => 'Sans lien',
	);
	$pending_ids  = get_posts(
		array(
			'post_type'           => $post_type,
			'post_status'         => cri_link_checker_post_statuses(),
			'posts_per_page'      => -1,
			'fields'              => 'ids',
			'orderby'             => 'ID',
			'order'               => 'ASC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'suppress_filters'    => true,
			'meta_query'          => array(
				array(
					'key'     => '_cri_link_status',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);
	$pending_ids  = array_map( 'intval', (array) $pending_ids );
	$fixable_ids  = get_posts(
		array(
			'post_type'           => $post_type,
			'post_status'         => cri_link_checker_post_statuses(),
			'posts_per_page'      => -1,
			'fields'              => 'ids',
			'orderby'             => 'ID',
			'order'               => 'ASC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'suppress_filters'    => true,
			'meta_query'          => array(
				'relation' => 'OR',
				array(
					'key'     => '_cri_link_status',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_cri_link_status',
					'value'   => array( 'broken', 'redirect', 'unchecked', 'timeout' ),
					'compare' => 'IN',
				),
			),
		)
	);
	$fixable_ids  = array_map( 'intval', (array) $fixable_ids );
	$dashboard_url = add_query_arg( array( 'page' => 'cri-link-dashboard', 'scope' => $post_type ), admin_url( 'admin.php' ) );
	$script_data  = array(
		'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'cri_link_checker' ),
		'pendingIds' => $pending_ids,
		'fixableIds' => $fixable_ids,
	);
	?>
	<div class="wrap cri-lc-wrap">
		<h1>Vérifier Liens 🖇️ <span class="title-count">— <?php echo esc_html( $label ); ?></span></h1>
		<p class="description">Analyse les liens hypertextes du contenu et les champs de site web (site web, site web du projet, page Facebook). Les contenus à vérifier sont signalés en rouge, les redirections en orange, les contenus corrigés en bleu. Le bouton « Corriger les liens » enchaîne le remplacement des liens redirigés vers une page valide et la récupération des anciens fichiers Drupal (/sites/default/files/…) présents dans le dossier copié par FTP ; le fichier est ajouté à la médiathèque puis le lien est remplacé. Après traitement, le contenu passe en « Corrigé » ; s’il reste des erreurs, il reste « À vérifier ». Les liens vers un domaine introuvable ou expiré sont convertis en encart grisé « Lien obsolète », sans href, avec explication au survol. La revérification de lot exclut les contenus sans lien, valides et déjà corrigés ; elle ne porte que sur les contenus non vérifiés, à vérifier, en délai dépassé ou en redirection. Le tableau de bord des liens présente la vue globale des corrections ; l’export Excel se trouve uniquement sur cet écran. </p>

		<nav class="cri-lc-tabs" aria-label="Filtrer par état des liens">
			<?php foreach ( $filters as $key => $filter_label ) : ?>
				<?php
				$tab_url = add_query_arg( 'link_status', $key, $base_url );
				if ( '' !== $search ) {
					$tab_url = add_query_arg( 's', $search, $tab_url );
				}
				$is_active = $current_filter === $key;
				?>
				<a class="cri-lc-tab<?php echo $is_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $tab_url ); ?>"<?php echo $is_active ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $filter_label ); ?>
					<span class="cri-lc-tab-count"><?php echo esc_html( number_format_i18n( isset( $counts[ $key ] ) ? $counts[ $key ] : 0 ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="cri-lc-toolbar">
			<button type="button" class="button button-primary" data-cri-lc-fix="all"<?php echo empty( $fixable_ids ) ? ' disabled' : ''; ?>><?php echo esc_html( sprintf( 'Corriger les liens (%s)', number_format_i18n( count( $fixable_ids ) ) ) ); ?></button>
			<button type="button" class="button" data-cri-lc-scan="all"<?php echo empty( $pending_ids ) ? ' disabled' : ''; ?>><?php echo esc_html( sprintf( 'Analyser les contenus non vérifiés (%s)', number_format_i18n( count( $pending_ids ) ) ) ); ?></button>
			<a class="button" href="<?php echo esc_url( $dashboard_url ); ?>" title="Ouvrir le tableau de bord des liens et l’export Excel">Tableau de bord des liens</a>
			<label class="cri-lc-recheck" for="cri-lc-recheck-all"><input type="checkbox" id="cri-lc-recheck-all" data-cri-lc-recheck> Revérifier aussi les contenus déjà analysés (hors valides, corrigés et sans lien)</label>
			<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">
				<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( 'cri-link-checker-' . $post_type ); ?>">
				<input type="hidden" name="link_status" value="<?php echo esc_attr( $current_filter ); ?>">
				<label class="screen-reader-text" for="cri-lc-search">Rechercher un contenu</label>
				<input type="search" id="cri-lc-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Titre ou contenu…">
				<button type="submit" class="button">Filtrer</button>
				<?php if ( '' !== $search ) : ?><a class="button button-link" href="<?php echo esc_url( add_query_arg( 'link_status', $current_filter, $base_url ) ); ?>">Effacer la recherche</a><?php endif; ?>
			</form>
		</div>

		<div class="cri-lc-progress" hidden role="status" aria-live="polite">
			<div class="cri-lc-progress__track"><div class="cri-lc-progress__bar" data-cri-lc-bar></div></div>
			<p class="cri-lc-progress__text" data-cri-lc-text>Analyse des liens…</p>
		</div>

		<?php if ( $query->have_posts() ) : ?>
			<table class="wp-list-table widefat fixed striped cri-lc-table">
				<thead>
					<tr>
						<th scope="col" class="cri-lc-col-title">Contenu</th>
						<th scope="col" class="cri-lc-col-status">Statut</th>
						<th scope="col" class="cri-lc-col-count">Liens</th>
						<th scope="col" class="cri-lc-col-date">Dernière vérification</th>
						<th scope="col" class="cri-lc-col-actions">Actions</th>
					</tr>
				</thead>
				<tbody>
					<?php while ( $query->have_posts() ) : $query->the_post(); ?>
						<?php
						$post_id = (int) get_the_ID();
						$result  = get_post_meta( $post_id, '_cri_link_check', true );
						$status  = (string) get_post_meta( $post_id, '_cri_link_status', true );
						if ( '' === $status ) {
							$status = 'unchecked';
						}
						if ( ! is_array( $result ) ) {
							$result = array();
						}
						$links   = isset( $result['links'] ) && is_array( $result['links'] ) ? $result['links'] : array();
						$checked = isset( $result['checked_at'] ) ? (int) $result['checked_at'] : 0;
						$state   = get_post_status_object( get_post_status( $post_id ) );
						$state_label = $state ? $state->label : (string) get_post_status( $post_id );
						$link_labels = array( 'ok' => 'OK', 'manual_ok' => 'Validé manuellement', 'redirect' => 'Redirection', 'broken' => 'Cassé', 'invalid' => 'Invalide', 'expired' => 'Lien obsolète', 'timeout' => 'Délai dépassé' );
						$single_link = null;
						if ( 1 === count( $links ) ) {
							$first_link = reset( $links );
							if ( is_array( $first_link ) && empty( $first_link['replaced'] ) && isset( $first_link['url'] ) ) {
								$single_link = $first_link;
							}
						}
						$edit_link   = get_edit_post_link( $post_id );
						?>
						<tr>
							<td class="cri-lc-col-title">
								<strong class="cri-lc-item-title"><a href="<?php echo esc_url( $edit_link ); ?>"><?php echo esc_html( get_the_title( $post_id ) ? get_the_title( $post_id ) : '(Sans titre)' ); ?></a></strong>
								<span class="cri-lc-item-meta">ID <?php echo (int) $post_id; ?> · <?php echo esc_html( $state_label ); ?></span>
								<?php if ( $links ) : ?>
									<details class="cri-lc-details">
										<summary>Voir les <?php echo esc_html( number_format_i18n( count( $links ) ) ); ?> lien<?php echo count( $links ) > 1 ? 's' : ''; ?> analysé<?php echo count( $links ) > 1 ? 's' : ''; ?></summary>
										<ul class="cri-lc-links">
											<?php foreach ( $links as $link ) : ?>
												<?php
												$lstatus   = isset( $link['status'] ) ? (string) $link['status'] : 'broken';
												$lurl      = isset( $link['url'] ) ? (string) $link['url'] : '';
												$lreplaced = ! empty( $link['replaced'] );
												$is_obsolete = $lreplaced && 'expired' === $lstatus;
												$lclass    = $is_obsolete ? 'expired' : ( $lreplaced ? 'replaced' : $lstatus );
												$lstate    = $is_obsolete ? 'Lien obsolète' : ( $lreplaced ? 'Remplacé' : ( isset( $link_labels[ $lstatus ] ) ? $link_labels[ $lstatus ] : 'Cassé' ) );
												?>
												<li class="cri-lc-link cri-lc-link--<?php echo esc_attr( $lclass ); ?>">
													<span class="cri-lc-link__state"><?php echo esc_html( $lstate ); ?></span>
													<?php if ( preg_match( '#^https?://#i', $lurl ) ) : ?>
														<a class="cri-lc-url" href="<?php echo esc_url( $lurl ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $lurl ); ?></a>
													<?php else : ?>
														<code class="cri-lc-url"><?php echo esc_html( $lurl ); ?></code>
													<?php endif; ?>
													<?php if ( ! empty( $link['code'] ) ) : ?><span class="cri-lc-code">HTTP <?php echo (int) $link['code']; ?></span><?php endif; ?>
													<?php if ( ! empty( $link['sources'] ) ) : ?><span class="cri-lc-source">Source : <?php echo esc_html( implode( ', ', (array) $link['sources'] ) ); ?></span><?php endif; ?>
													<?php if ( ! empty( $link['final_url'] ) ) : ?><span class="cri-lc-target">→ <?php echo esc_html( (string) $link['final_url'] ); ?></span><?php endif; ?>
													<?php if ( ! empty( $link['manual_replaced_from'] ) ) : ?><span class="cri-lc-target">Ancienne URL : <?php echo esc_html( (string) $link['manual_replaced_from'] ); ?></span><?php endif; ?>
													<?php if ( ! empty( $link['error'] ) ) : ?><span class="cri-lc-error"><?php echo esc_html( (string) $link['error'] ); ?></span><?php endif; ?>
													<?php if ( ! $lreplaced && function_exists( 'cri_link_checker_manual_buttons_html' ) ) : ?>
														<div class="cri-lc-link__actions"><?php echo cri_link_checker_manual_buttons_html( $post_id, $lurl, $lstatus ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Boutons échappés dans la fonction. ?></div>
													<?php endif; ?>
												</li>
											<?php endforeach; ?>
										</ul>
									</details>
								<?php endif; ?>
							</td>
							<td class="cri-lc-col-status"><?php echo cri_link_checker_badge_html( $status, $post_id ); ?></td>
							<td class="cri-lc-col-count">
								<?php if ( $checked ) : ?>
									<span class="cri-lc-count"><?php echo esc_html( number_format_i18n( (int) get_post_meta( $post_id, '_cri_link_total', true ) ) ); ?></span>
								<?php else : ?>—<?php endif; ?>
							</td>
							<td class="cri-lc-col-date">
								<?php echo $checked ? esc_html( wp_date( 'd/m/Y H:i', $checked ) ) : '—'; ?>
							</td>
							<td class="cri-lc-col-actions">
								<div class="cri-lc-actions">
									<?php if ( in_array( $status, array( 'broken', 'redirect', 'unchecked', 'timeout' ), true ) ) : ?>
									<button type="button" class="button button-small" data-cri-lc-fix="one" data-cri-lc-id="<?php echo (int) $post_id; ?>">Corriger</button>
								<?php endif; ?>
								<?php if ( $single_link && function_exists( 'cri_link_checker_manual_buttons_html' ) ) : ?>
									<?php echo cri_link_checker_manual_buttons_html( $post_id, (string) $single_link['url'], isset( $single_link['status'] ) ? (string) $single_link['status'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Boutons échappés dans la fonction. ?>
								<?php endif; ?>
								<button type="button" class="button button-small" data-cri-lc-scan="one" data-cri-lc-id="<?php echo (int) $post_id; ?>">Vérifier</button>
									<a class="button button-link" href="<?php echo esc_url( $edit_link ); ?>">Modifier</a>
								</div>
							</td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>

			<?php
			$pagination_args = array( 'link_status' => $current_filter );
			if ( '' !== $search ) {
				$pagination_args['s'] = $search;
			}
			$pagination_base = add_query_arg( $pagination_args, $base_url );
			$pagination_base = add_query_arg( 'paged', '%#%', $pagination_base );
			$pagination      = paginate_links(
				array(
					'total'     => (int) $query->max_num_pages,
					'current'   => $paged,
					'base'      => $pagination_base,
					'format'    => '',
					'prev_text' => '← Précédent',
					'next_text' => 'Suivant →',
				)
			);
			if ( $pagination ) :
				?>
				<nav class="tablenav" aria-label="Pagination des contenus analysés"><div class="tablenav-pages"><?php echo wp_kses_post( $pagination ); ?></div></nav>
			<?php endif; ?>
		<?php else : ?>
			<p>Aucun contenu ne correspond à ce filtre.</p>
		<?php endif; ?>
		<?php wp_reset_postdata(); ?>
	</div>
	<script>
	window.criLinkCheckerData = <?php echo wp_json_encode( $script_data ); ?>;
	(function () {
		'use strict';
		var cfg = window.criLinkCheckerData || {};
		if (!cfg.ajaxUrl || !cfg.nonce) { return; }
		var busy = false;
		var recheck = document.querySelector('[data-cri-lc-recheck]');
		var scanAll = document.querySelector('[data-cri-lc-scan="all"]');
		var fixAll = document.querySelector('[data-cri-lc-fix="all"]');
		var progress = document.querySelector('.cri-lc-progress');
		var bar = document.querySelector('[data-cri-lc-bar]');
		var text = document.querySelector('[data-cri-lc-text]');
		function update(done, total, label) {
			if (progress) { progress.hidden = false; }
			if (bar) { bar.style.width = (total ? Math.round((done / total) * 100) : 0) + '%'; }
			if (text) { text.textContent = label + ' : ' + done + ' sur ' + total + ' contenu(s) traité(s).'; }
		}
		function ask(id, action, extra) {
			var body = new FormData();
			body.append('action', action || 'cri_link_check_post');
			body.append('nonce', cfg.nonce);
			body.append('post_id', String(id));
			if (extra) {
				Object.keys(extra).forEach(function (key) { body.append(key, extra[key]); });
			}
			return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (response) { return response.json(); })
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error(payload && payload.data && payload.data.message ? payload.data.message : 'Erreur inconnue');
					}
					return payload.data;
				});
		}
		function selectedIds() {
			if (recheck && recheck.checked) { return cfg.fixableIds || []; }
			return cfg.pendingIds || [];
		}
		function refreshButtons() {
			if (scanAll) {
				var ids = selectedIds();
				var count = ids.length;
				if (recheck && recheck.checked) {
					scanAll.textContent = count === 0 ? 'Aucun contenu à revérifier' : 'Revérifier les contenus à contrôler (' + count + ')';
				} else if (count === 0) {
					scanAll.textContent = 'Tous les contenus sont vérifiés';
				} else {
					scanAll.textContent = 'Analyser les contenus non vérifiés (' + count + ')';
				}
				scanAll.disabled = busy || count === 0;
			}
			if (fixAll) {
				var fcount = (cfg.fixableIds || []).length;
				fixAll.textContent = fcount === 0 ? 'Aucun contenu à corriger' : 'Corriger les liens (' + fcount + ')';
				fixAll.disabled = busy || fcount === 0;
			}
			document.querySelectorAll('[data-cri-lc-scan="one"], [data-cri-lc-fix="one"], [data-cri-lc-manual]').forEach(function (button) {
				button.disabled = busy;
			});
		}
		function run(ids, action, label) {
			if (busy || !ids || !ids.length) { return; }
			busy = true;
			refreshButtons();
			var index = 0;
			var errors = 0;
			function step() {
				if (index >= ids.length) {
					update(ids.length, ids.length, label + (errors ? ' — ' + errors + ' erreur(s)' : ''));
					window.setTimeout(function () { window.location.reload(); }, 700);
					return;
				}
				update(index, ids.length, label);
				ask(ids[index], action)
					.then(function () { index++; update(index, ids.length, label); step(); })
					.catch(function () { errors++; index++; update(index, ids.length, label); step(); });
			}
			step();
		}
		document.querySelectorAll('[data-cri-lc-scan]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				var single = button.getAttribute('data-cri-lc-id');
				var ids = single ? [parseInt(single, 10)] : selectedIds();
				run(ids, 'cri_link_check_post', 'Analyse des liens');
			});
		});
		document.querySelectorAll('[data-cri-lc-fix]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				var single = button.getAttribute('data-cri-lc-id');
				var ids = single ? [parseInt(single, 10)] : (cfg.fixableIds || []);
				run(ids, 'cri_link_fix_post', 'Correction des liens');
			});
		});
		function openManualDialog(url) {
			if (typeof window.HTMLDialogElement === 'undefined') {
				var answer = window.prompt('URL de remplacement (facultatif) — laissez vide pour valider l’URL actuelle :', '');
				return Promise.resolve(answer === null ? null : answer.trim());
			}
			return new Promise(function (resolve) {
				var dialog = document.createElement('dialog');
				dialog.className = 'cri-lc-manual-dialog';
				dialog.setAttribute('aria-labelledby', 'cri-lc-manual-dialog-title');
				dialog.innerHTML = '<h2 id="cri-lc-manual-dialog-title">Valider le lien</h2>' +
					'<p>Vous pouvez conserver l’URL actuelle ou saisir une URL de remplacement. La nouvelle adresse sera traitée comme validée manuellement et remplacera l’ancienne dans le contenu et les champs.</p>' +
					'<p class="cri-lc-manual-dialog__current"></p>' +
					'<label for="cri-lc-manual-replacement">URL de remplacement (facultatif)</label>' +
					'<input type="url" id="cri-lc-manual-replacement" class="regular-text" placeholder="https://…" autocomplete="url">' +
					'<div class="cri-lc-manual-dialog__actions">' +
					'<button type="button" class="button" data-cri-lc-dialog-cancel>Annuler</button>' +
					'<button type="button" class="button button-primary" data-cri-lc-dialog-submit>Valider le lien</button>' +
					'</div>';
				document.body.appendChild(dialog);
				dialog.querySelector('.cri-lc-manual-dialog__current').textContent = url;
				var input = dialog.querySelector('#cri-lc-manual-replacement');
				var closed = false;
				function finish(value) {
					if (closed) { return; }
					closed = true;
					if (dialog.open) { dialog.close(); }
					dialog.remove();
					resolve(value);
				}
				dialog.querySelector('[data-cri-lc-dialog-cancel]').addEventListener('click', function () { finish(null); });
				dialog.querySelector('[data-cri-lc-dialog-submit]').addEventListener('click', function () { finish((input.value || '').trim()); });
				input.addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); finish((input.value || '').trim()); } });
				dialog.addEventListener('cancel', function (event) { event.preventDefault(); finish(null); });
				dialog.showModal();
				input.focus();
			});
		}
		function manualAsk(id, url, decision, replacement) {
			if (busy || !id || !url || !decision) { return; }
			busy = true;
			refreshButtons();
			var label = decision === 'validate' ? 'Validation manuelle' : 'Invalidation manuelle';
			update(0, 1, label);
			var extra = { url: url, decision: decision };
			if (decision === 'validate' && replacement) { extra.replacement_url = replacement; }
			ask(id, 'cri_link_manual_url', extra)
				.then(function () { update(1, 1, label); window.setTimeout(function () { window.location.reload(); }, 500); })
				.catch(function (error) {
					busy = false;
					refreshButtons();
					var message = error && error.message ? error.message : 'Erreur inconnue';
					update(1, 1, label + ' — ' + message);
					window.alert(message);
				});
		}
		document.querySelectorAll('[data-cri-lc-manual]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				event.preventDefault();
				var decision = button.getAttribute('data-cri-lc-manual') || '';
				var id = parseInt(button.getAttribute('data-cri-lc-id') || '0', 10);
				var url = button.getAttribute('data-cri-lc-url') || '';
				if (!id || !url || !decision || busy) { return; }
				if (decision === 'invalidate' && !window.confirm('Marquer cette URL comme obsolète ? Le lien sera remplacé par un encart gris sans hyperlien.')) { return; }
				if (decision === 'validate') {
					openManualDialog(url).then(function (replacement) {
						if (replacement === null) { return; }
						manualAsk(id, url, decision, replacement);
					});
					return;
				}
				manualAsk(id, url, decision, '');
			});
		});
		if (recheck) { recheck.addEventListener('change', refreshButtons); }
		refreshButtons();
	})();
	</script>
	<?php
}

/**
 * Reclasse les contenus ayant des liens validés manuellement et initialise leur compteur.
 */
function cri_link_checker_reclassify_manual_results() {
	if ( '1' === (string) get_option( 'cri_link_checker_manual_seeded' ) ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'           => array_keys( cri_link_checker_post_types() ),
			'post_status'         => cri_link_checker_post_statuses(),
			'posts_per_page'      => -1,
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'suppress_filters'    => true,
			'meta_query'          => array(
				array(
					'key'     => '_cri_link_status',
					'compare' => 'EXISTS',
				),
			),
		)
	);
	foreach ( array_map( 'intval', (array) $ids ) as $post_id ) {
		$result = get_post_meta( $post_id, '_cri_link_check', true );
		if ( ! is_array( $result ) ) {
			continue;
		}
		$manual_count = 0;
		if ( ! empty( $result['links'] ) && is_array( $result['links'] ) ) {
			foreach ( $result['links'] as $link ) {
				if ( is_array( $link ) && isset( $link['status'] ) && 'manual_ok' === $link['status'] ) {
					$manual_count++;
				}
			}
		}
		update_post_meta( $post_id, '_cri_link_manual_count', (int) $manual_count );
		if ( empty( $result['summary'] ) || ! is_array( $result['summary'] ) ) {
			continue;
		}
		$summary = array_merge(
			array( 'total' => 0, 'ok' => 0, 'manual_ok' => 0, 'redirect' => 0, 'broken' => 0, 'expired' => 0, 'invalid' => 0, 'timeout' => 0, 'skipped' => 0, 'replaced' => 0 ),
			$result['summary']
		);
		update_post_meta( $post_id, '_cri_link_status', cri_link_checker_status_from_summary( $summary ) );
	}
	update_option( 'cri_link_checker_manual_seeded', '1', false );
}
add_action( 'init', 'cri_link_checker_reclassify_manual_results', 28 );

/**
 * Reclasse les anciens délais dépassés enregistrés comme liens cassés.
 */
function cri_link_checker_reclassify_timeout_results() {
	$version = defined( 'CRI_THEME_VERSION' ) ? CRI_THEME_VERSION : '1';
	if ( get_option( 'cri_link_checker_timeout_seeded' ) === $version ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'           => array_keys( cri_link_checker_post_types() ),
			'post_status'         => cri_link_checker_post_statuses(),
			'posts_per_page'      => -1,
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'suppress_filters'    => true,
			'meta_key'            => '_cri_link_status',
			'meta_value'          => 'broken',
		)
	);
	$recheck = array();
	foreach ( array_map( 'intval', (array) $ids ) as $post_id ) {
		$result = get_post_meta( $post_id, '_cri_link_check', true );
		if ( ! is_array( $result ) || empty( $result['links'] ) || ! is_array( $result['links'] ) ) {
			continue;
		}
		$summary = isset( $result['summary'] ) && is_array( $result['summary'] ) ? $result['summary'] : array();
		$summary = array_merge(
			array( 'total' => 0, 'ok' => 0, 'manual_ok' => 0, 'redirect' => 0, 'broken' => 0, 'expired' => 0, 'invalid' => 0, 'timeout' => 0, 'skipped' => 0, 'replaced' => 0 ),
			$summary
		);
		$changed = false;
		foreach ( $result['links'] as &$link ) {
			if ( is_array( $link ) && isset( $link['status'], $link['error'] ) && 'broken' === $link['status'] && cri_link_checker_is_timeout_error( $link['error'] ) ) {
				$link['status'] = 'timeout';
				$link['error']  = 'Délai dépassé — le serveur n’a pas répondu à temps ; le site n’est pas forcément indisponible.';
				$summary['broken'] = max( 0, (int) $summary['broken'] - 1 );
				$summary['timeout'] = (int) $summary['timeout'] + 1;
				$changed = true;
			}
		}
		unset( $link );
		if ( ! $changed ) {
			continue;
		}
		$result['summary'] = $summary;
		update_post_meta( $post_id, '_cri_link_check', wp_slash( $result ) );
		$issues = (int) $summary['broken'] + (int) $summary['expired'] + (int) $summary['invalid'];
		update_post_meta( $post_id, '_cri_link_status', cri_link_checker_status_from_summary( $summary ) );
		update_post_meta( $post_id, '_cri_link_issues', $issues );
		update_post_meta( $post_id, '_cri_link_timeouts', (int) $summary['timeout'] );
		$recheck[] = $post_id;
	}
	foreach ( array_slice( $recheck, 0, 25 ) as $post_id ) {
		if ( ! wp_next_scheduled( 'cri_link_checker_recheck_timeout_post', array( $post_id ) ) ) {
			wp_schedule_single_event( time() + 60, 'cri_link_checker_recheck_timeout_post', array( $post_id ) );
		}
	}
	update_option( 'cri_link_checker_timeout_seeded', $version, false );
}
add_action( 'init', 'cri_link_checker_reclassify_timeout_results', 27 );

/**
 * Revérifie en arrière-plan un contenu dont un lien avait dépassé le délai.
 *
 * @param int $post_id Identifiant du contenu.
 */
function cri_link_checker_recheck_timeout_post( $post_id ) {
	$post_id = (int) $post_id;
	if ( $post_id > 0 ) {
		cri_link_checker_check_post( $post_id );
	}
}
add_action( 'cri_link_checker_recheck_timeout_post', 'cri_link_checker_recheck_timeout_post', 10, 1 );

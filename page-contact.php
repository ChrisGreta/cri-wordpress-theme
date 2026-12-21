<?php
/**
 * Page Contact : coordonnées à jour et formulaire sécurisé.
 *
 * @package cri-wordpress-theme
 */

$cri_result = cri_contact_handle_submission();
if ( 'success' === $cri_result['status'] && ! headers_sent() ) {
	$cri_target = add_query_arg( 'contact', 'sent', get_permalink( (int) get_queried_object_id() ) );
	wp_safe_redirect( $cri_target . '#formulaire', 303 );
	exit;
}
if ( 'idle' === $cri_result['status'] && isset( $_GET['contact'] ) && 'sent' === sanitize_key( wp_unslash( $_GET['contact'] ) ) ) {
	$cri_result['status'] = 'success';
	$cri_result['notice'] = 'Votre message a bien été envoyé au CRI. Une réponse vous sera adressée à l’adresse indiquée.';
}
$cri_values   = $cri_result['values'];
$cri_errors   = $cri_result['errors'];
$cri_subjects = cri_contact_subjects();
$cri_email    = cri_contact_recipient();
$cri_address  = cri_contact_address_lines();
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'wrap page-layout contact-page' ); ?>>
		<header class="page-head">
			<h1 class="page-title"><?php the_title(); ?></h1>
			<p class="lead">Une question, un projet, une demande de partenariat ? Écrivez directement au CRI ou utilisez le formulaire ci-dessous.</p>
		</header>
		<div class="contact-grid">
			<aside class="contact-card" aria-labelledby="cri-contact-coord-title">
				<h2 id="cri-contact-coord-title">Coordonnées</h2>
				<p class="contact-card__label">Courriel</p>
				<p class="contact-card__value"><a href="<?php echo esc_url( 'mailto:' . $cri_email ); ?>"><?php echo esc_html( $cri_email ); ?></a></p>
				<p class="contact-card__label">Adresse</p>
				<address>
					<?php foreach ( $cri_address as $cri_line ) : ?>
						<?php echo esc_html( $cri_line ); ?><br>
					<?php endforeach; ?>
				</address>
				<p class="contact-card__note">Les informations transmises par le formulaire servent uniquement à répondre à votre demande et ne sont pas conservées sur le site.</p>
			</aside>
			<section class="contact-form-wrap" id="formulaire" aria-labelledby="cri-contact-form-title">
				<h2 id="cri-contact-form-title">Envoyer un message</h2>
				<?php if ( 'success' === $cri_result['status'] ) : ?>
					<div class="notice notice--success" role="status"><?php echo esc_html( $cri_result['notice'] ); ?></div>
				<?php elseif ( 'error' === $cri_result['status'] ) : ?>
					<div class="notice notice--error" role="alert">
						<p>Le message n’a pas pu être envoyé. Merci de vérifier les points suivants :</p>
						<ul>
							<?php foreach ( $cri_errors as $cri_error ) : ?>
								<li><?php echo esc_html( $cri_error ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
				<?php if ( 'success' !== $cri_result['status'] ) : ?>
					<form class="contact-form" method="post" action="<?php echo esc_url( get_permalink() . '#formulaire' ); ?>">
						<?php wp_nonce_field( 'cri_contact_submit', 'cri_contact_nonce' ); ?>
						<p class="contact-form__hp" aria-hidden="true">
							<label for="cri_contact_website">Laisser ce champ vide</label>
							<input type="text" id="cri_contact_website" name="cri_contact_website" value="" tabindex="-1" autocomplete="off">
						</p>
						<div class="contact-form__row">
							<p>
								<label for="cri_contact_name">Nom et prénom <span aria-hidden="true">*</span></label>
								<input type="text" id="cri_contact_name" name="cri_contact_name" value="<?php echo esc_attr( $cri_values['name'] ); ?>" maxlength="120" autocomplete="name" required aria-required="true"<?php echo isset( $cri_errors['name'] ) ? ' aria-invalid="true"' : ''; ?>>
								<?php if ( isset( $cri_errors['name'] ) ) : ?><span class="field-error"><?php echo esc_html( $cri_errors['name'] ); ?></span><?php endif; ?>
							</p>
							<p>
								<label for="cri_contact_email">Courriel <span aria-hidden="true">*</span></label>
								<input type="email" id="cri_contact_email" name="cri_contact_email" value="<?php echo esc_attr( $cri_values['email'] ); ?>" maxlength="190" autocomplete="email" required aria-required="true"<?php echo isset( $cri_errors['email'] ) ? ' aria-invalid="true"' : ''; ?>>
								<?php if ( isset( $cri_errors['email'] ) ) : ?><span class="field-error"><?php echo esc_html( $cri_errors['email'] ); ?></span><?php endif; ?>
							</p>
						</div>
						<p>
							<label for="cri_contact_subject">Objet <span aria-hidden="true">*</span></label>
							<select id="cri_contact_subject" name="cri_contact_subject" required aria-required="true"<?php echo isset( $cri_errors['subject'] ) ? ' aria-invalid="true"' : ''; ?>>
								<option value="">Choisir un objet</option>
								<?php foreach ( $cri_subjects as $cri_subject ) : ?>
									<option value="<?php echo esc_attr( $cri_subject ); ?>"<?php selected( $cri_values['subject'], $cri_subject ); ?>><?php echo esc_html( $cri_subject ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php if ( isset( $cri_errors['subject'] ) ) : ?><span class="field-error"><?php echo esc_html( $cri_errors['subject'] ); ?></span><?php endif; ?>
						</p>
						<p>
							<label for="cri_contact_message">Message <span aria-hidden="true">*</span></label>
							<textarea id="cri_contact_message" name="cri_contact_message" rows="9" maxlength="5000" required aria-required="true"<?php echo isset( $cri_errors['message'] ) ? ' aria-invalid="true"' : ''; ?>><?php echo esc_textarea( $cri_values['message'] ); ?></textarea>
							<?php if ( isset( $cri_errors['message'] ) ) : ?><span class="field-error"><?php echo esc_html( $cri_errors['message'] ); ?></span><?php endif; ?>
						</p>
						<p class="contact-form__consent">
							<input type="checkbox" id="cri_contact_consent" name="cri_contact_consent" value="1" required aria-required="true"<?php echo isset( $cri_errors['consent'] ) ? ' aria-invalid="true"' : ''; ?>>
							<label for="cri_contact_consent">J’accepte que les informations saisies soient transmises par courriel au CRI afin de répondre à ma demande. <span aria-hidden="true">*</span></label>
						</p>
						<?php if ( isset( $cri_errors['consent'] ) ) : ?><span class="field-error"><?php echo esc_html( $cri_errors['consent'] ); ?></span><?php endif; ?>
						<p class="contact-form__hint">* Champs obligatoires. Le formulaire est protégé contre les envois automatiques ; vos données ne sont pas enregistrées sur le site.</p>
						<p><button type="submit" class="btn btn--accent">Envoyer le message</button></p>
					</form>
				<?php endif; ?>
			</section>
		</div>
	</article>
	<?php
endwhile;
get_footer();

<?php
/**
 * Plantilla: portada del curso.
 *
 * @package Convoca\Courses
 *
 * @var array<string, mixed> $course_id, $title, $content, $price, $seats, $enrolled, $progress, $certificate, $cert_codigo, $cert_pdf_url, $cert_verify_url, $modules, $logged_in, $enroll_url, $enroll_nonce, $needs_payment, $enrollment_status, $payment_url, $receipt_url, $mostrar_temario, $mostrar_progreso.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables inyectadas por \Convoca\Courses\Certificate::render_template().
// Aviso de la URL, una sola vez por petición: la misma página suele llevar varios shortcodes (courses#117).
$convoca_courses_message = \Convoca\Courses\Handlers::notice_once();

// Por qué no se abrió la lección: la URL propia de lección redirige aquí con `convoca_aviso`
// (courses#112). Solo lectura: no cambia estado, así que no lleva nonce.
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$convoca_courses_aviso_clave = isset( $_GET['convoca_aviso'] )
	? sanitize_key( wp_unslash( (string) $_GET['convoca_aviso'] ) )
	: '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$convoca_courses_aviso = '';
if ( 'sin_matricula' === $convoca_courses_aviso_clave ) {
	$convoca_courses_aviso = __( 'Para abrir esta lección necesitas matricularte en el curso. La matrícula está en esta misma página.', 'convoca-courses' );
} elseif ( 'bloqueada' === $convoca_courses_aviso_clave ) {
	$convoca_courses_aviso = __( 'Esta lección se abre cuando completes las anteriores.', 'convoca-courses' );
}
?>
<div class="convoca-courses convoca-courses--course">

	<?php if ( '' !== $convoca_courses_message ) : ?>
		<div class="convoca-courses-notice" role="status"><?php echo esc_html( $convoca_courses_message ); ?></div>
	<?php endif; ?>

	<?php if ( '' !== $convoca_courses_aviso ) : ?>
		<div class="convoca-courses-notice convoca-courses-notice--warning" role="alert"><?php echo esc_html( $convoca_courses_aviso ); ?></div>
	<?php endif; ?>

	<header class="convoca-courses__header">
		<?php
		// En la ficha del curso el título lo pinta el tema; repetirlo aquí daba dos títulos
		// seguidos (courses#37). Fuera de la ficha (un shortcode en una página) sí hace falta, y con
		// encabezado de verdad: el título del curso no es un párrafo (courses#127).
		if ( ! is_singular() ) :
			?>
			<h2 class="convoca-courses__title"><?php echo esc_html( (string) $title ); ?></h2>
		<?php endif; ?>

		<ul class="convoca-courses__facts">
			<?php if ( '' !== (string) $price ) : ?>
				<li><span class="convoca-courses__label"><?php esc_html_e( 'Precio', 'convoca-courses' ); ?></span> <?php echo esc_html( (string) $price ); ?></li>
			<?php endif; ?>
			<li>
				<span class="convoca-courses__label"><?php esc_html_e( 'Plazas', 'convoca-courses' ); ?></span>
				<?php
				if ( (int) $seats < 0 ) {
					esc_html_e( 'sin límite', 'convoca-courses' );
				} else {
					echo esc_html( (string) (int) $seats );
				}
				?>
			</li>
			<?php if ( $certificate ) : ?>
				<li><span class="convoca-courses__label"><?php esc_html_e( 'Certificado', 'convoca-courses' ); ?></span> <?php esc_html_e( 'sí', 'convoca-courses' ); ?></li>
			<?php endif; ?>
		</ul>
	</header>

	<div class="convoca-courses__content">
		<?php
		// Lo mismo con la entradilla: si el tema ya pinta el contenido del curso, no se repite.
		if ( ! is_singular() ) {
			echo wp_kses_post( (string) $content );
		}
		?>
	</div>

	<?php if ( ! $enrolled && 'pendiente' === (string) $enrollment_status ) : ?>
		<div class="convoca-courses-notice convoca-courses-notice--locked">
			<p><?php esc_html_e( 'Tu matrícula está pendiente de pago.', 'convoca-courses' ); ?></p>
			<?php if ( '' !== (string) $payment_url ) : ?>
				<p>
					<a class="convoca-courses__button" href="<?php echo esc_url( (string) $payment_url ); ?>">
						<?php esc_html_e( 'Completar el pago', 'convoca-courses' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
	<?php elseif ( $enrolled ) : ?>
		<?php
		// En la ficha completa el programa ya pinta la barra de progreso: dos barras idénticas en la
		// misma página sobran (courses#118).
		$convoca_courses_mostrar_progreso = ! isset( $mostrar_progreso ) || $mostrar_progreso;
		?>
		<?php if ( $convoca_courses_mostrar_progreso ) : ?>
			<div class="convoca-courses__progress" role="status">
				<div class="convoca-courses__bar">
					<span style="width:<?php echo esc_attr( (string) (float) $progress['percent'] ); ?>%"></span>
				</div>
				<p>
					<?php
					printf(
						/* translators: 1: completed lessons, 2: total lessons, 3: percentage. */
						esc_html__( '%1$d de %2$d lecciones completadas (%3$s %%).', 'convoca-courses' ),
						(int) $progress['done'],
						(int) $progress['total'],
						esc_html( (string) $progress['percent'] )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( '' !== (string) $receipt_url ) : ?>
			<p class="convoca-courses__receipt">
				<a href="<?php echo esc_url( (string) $receipt_url ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Ver el recibo del pago', 'convoca-courses' ); ?>
				</a>
			</p>
		<?php endif; ?>

		<?php if ( isset( $cert_codigo ) && '' !== (string) $cert_codigo ) : ?>
			<div class="convoca-courses__certificate">
				<h2 class="convoca-courses__subtitle"><?php esc_html_e( 'Tu certificado', 'convoca-courses' ); ?></h2>
				<p>
					<?php esc_html_e( 'Código de verificación:', 'convoca-courses' ); ?>
					<code><?php echo esc_html( (string) $cert_codigo ); ?></code>
				</p>
				<p>
					<a class="convoca-courses__button" href="<?php echo esc_url( (string) $cert_pdf_url ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Descargar el certificado (PDF)', 'convoca-courses' ); ?>
					</a>
					<a href="<?php echo esc_url( (string) $cert_verify_url ); ?>" target="_blank" rel="noopener">
						<?php esc_html_e( 'Verificar', 'convoca-courses' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>
	<?php elseif ( $logged_in ) : ?>
		<form class="convoca-courses__form" method="post" action="<?php echo esc_url( (string) $enroll_url ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( \Convoca\Courses\Handlers::ACTION_ENROLL ); ?>" />
			<input type="hidden" name="course_id" value="<?php echo esc_attr( (string) (int) $course_id ); ?>" />
			<input type="hidden" name="_convoca_nonce" value="<?php echo esc_attr( (string) $enroll_nonce ); ?>" />
			<button type="submit" class="convoca-courses__button">
				<?php
				if ( $needs_payment && '' !== (string) $price ) {
					printf(
						/* translators: %s: course price. */
						esc_html__( 'Comprar plaza — %s', 'convoca-courses' ),
						esc_html( (string) $price )
					);
				} else {
					esc_html_e( 'Matricularme', 'convoca-courses' );
				}
				?>
			</button>
		</form>
	<?php else : ?>
		<?php
		// Sin cuenta también se puede uno matricular: el alumnado no tiene por qué tener usuario de
		// WordPress. El formulario pide correo y nombre y, si el curso es de pago, lleva al pago. El
		// enlace de siempre se queda como salida para quien ya tenga cuenta.
		$convoca_courses_matricula = \Convoca\Courses\Matricula_Identidad::render( array( 'course' => (int) $course_id ) );
		?>
		<?php if ( '' !== $convoca_courses_matricula ) : ?>
			<?php echo $convoca_courses_matricula; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML propio, ya escapado en su plantilla. ?>
			<p class="convoca-courses__login">
				<a href="<?php echo esc_url( wp_login_url( (string) get_permalink( (int) $course_id ) ) ); ?>">
					<?php esc_html_e( '¿Tienes cuenta de usuario en esta web? Inicia sesión para matricularte con ella.', 'convoca-courses' ); ?>
				</a>
			</p>
		<?php else : ?>
			<p class="convoca-courses__login">
				<a class="convoca-courses__button" href="<?php echo esc_url( wp_login_url( (string) get_permalink( (int) $course_id ) ) ); ?>">
					<?php esc_html_e( 'Inicia sesión para matricularte', 'convoca-courses' ); ?>
				</a>
			</p>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( ! empty( $modules ) && ( ! isset( $mostrar_temario ) || $mostrar_temario ) ) : ?>
		<h2 class="convoca-courses__subtitle"><?php esc_html_e( 'Contenido del curso', 'convoca-courses' ); ?></h2>
		<ol class="convoca-courses__modules">
			<?php foreach ( $modules as $convoca_courses_module ) : ?>
				<li class="convoca-courses__module">
					<h3><?php echo esc_html( (string) $convoca_courses_module['title'] ); ?></h3>
					<?php if ( ! empty( $convoca_courses_module['lessons'] ) ) : ?>
						<ul class="convoca-courses__lessons">
							<?php foreach ( $convoca_courses_module['lessons'] as $convoca_courses_lesson ) : ?>
								<?php $convoca_courses_url = (string) ( $convoca_courses_lesson['url'] ?? '' ); ?>
								<li class="convoca-courses__lesson<?php echo $convoca_courses_lesson['completed'] ? ' is-completed' : ''; ?><?php echo $convoca_courses_lesson['locked'] ? ' is-locked' : ''; ?>">
									<?php if ( '' !== $convoca_courses_url && empty( $convoca_courses_lesson['locked'] ) ) : ?>
										<a class="convoca-courses__lesson-link" href="<?php echo esc_url( $convoca_courses_url ); ?>">
											<span class="convoca-courses__lesson-number"><?php echo esc_html( (string) $convoca_courses_lesson['number'] ); ?></span>
											<span class="convoca-courses__lesson-title"><?php echo esc_html( (string) $convoca_courses_lesson['title'] ); ?></span>
										</a>
									<?php else : ?>
										<span class="convoca-courses__lesson-number"><?php echo esc_html( (string) $convoca_courses_lesson['number'] ); ?></span>
										<span class="convoca-courses__lesson-title"><?php echo esc_html( (string) $convoca_courses_lesson['title'] ); ?></span>
									<?php endif; ?>
									<span class="convoca-courses__lesson-type"><?php echo esc_html( \Convoca\Courses\CPT_Leccion::type_label( (string) $convoca_courses_lesson['type'] ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
</div>
<?php
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

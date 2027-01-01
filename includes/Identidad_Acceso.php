<?php
/**
 * Acceso del alumnado con identidad propia: correo, enlace y código.
 *
 * `[convoca_acceso]` pinta el formulario. No hay contraseñas ni usuarios de WordPress.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Formulario y enlaces de acceso.
 */
class Identidad_Acceso {

	/**
	 * Shortcode.
	 */
	public const SHORTCODE = 'convoca_acceso';

	/**
	 * Acción del formulario.
	 */
	public const ACCION = 'convoca_acceso';

	/**
	 * Acción de salida.
	 */
	public const ACCION_SALIR = 'convoca_acceso_salir';

	/**
	 * Parámetro del enlace.
	 */
	public const PARAM_TOKEN = 'convoca_acceso';

	/**
	 * Parámetro del aviso (caducado, bloqueada, sin_matricula).
	 *
	 * Va aparte del token a propósito: con el mismo nombre, un aviso `convoca_acceso=caducado` se
	 * leía como un token, no validaba y volvía a redirigir al mismo aviso: bucle de 50 saltos
	 * (courses#45).
	 */
	public const PARAM_AVISO = 'convoca_aviso';

	/**
	 * Valores que son aviso y nunca un token.
	 */
	public const AVISOS = array( 'caducado', 'bloqueada', 'sin_matricula', 'salido' );

	/**
	 * Opción con la página pública de acceso.
	 */
	public const OPCION_PAGINA = 'convoca_courses_acceso_page';

	/**
	 * Ruta de esa página.
	 */
	public const SLUG_PAGINA = 'acceso-alumnado';

	/**
	 * Engancha el shortcode y el enlace.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
		add_action( 'template_redirect', array( __CLASS__, 'atender_enlace' ) );

		// Antes que nada: si hay identidad, la respuesta no se puede cachear ni compartir. nginx
		// guardaba la lección de un alumno y la servía a quien ya no tenía acceso (courses#32).
		add_action( 'template_redirect', array( __CLASS__, 'marcar_privado' ), 1 );

		// La página de acceso se crea al activar el plugin (ver `Installer::activate`), no en cada
		// petición: escribir en la base de datos en cada carga sería peor que el problema que resuelve.

		add_action( 'admin_post_nopriv_' . self::ACCION_SALIR, array( __CLASS__, 'salir' ) );
		add_action( 'admin_post_' . self::ACCION_SALIR, array( __CLASS__, 'salir' ) );

		foreach ( array( self::ACCION, self::ACCION . '_codigo' ) as $convoca_accion ) {
			add_action( 'admin_post_nopriv_' . $convoca_accion, array( __CLASS__, 'procesar' ) );
			add_action( 'admin_post_' . $convoca_accion, array( __CLASS__, 'procesar' ) );
		}
	}

	/**
	 * Pone la cookie de sesión y sale.
	 *
	 * @param int $id Identidad.
	 * @return void
	 */
	private static function iniciar( int $id ): void {
		$expira = time() + Identidad::SESION;

		setcookie(
			Identidad::COOKIE,
			$id . '|' . $expira . '|' . Identidad::firma_cookie( $id, $expira ),
			array(
				'expires'  => $expira,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Cierra la sesión de identidad: invalida la cookie en servidor y en cliente.
	 *
	 * @return void
	 */
	public static function salir(): void {
		$nonce = isset( $_POST['_convoca_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['_convoca_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ACCION_SALIR ) ) {
			wp_die( esc_html__( 'La petición ha caducado. Vuelve a intentarlo.', 'convoca-courses' ), '', array( 'response' => 403 ) );
		}

		$id = Identidad::actual();
		Identidad::cerrar_sesion( $id );
		setcookie(
			Identidad::COOKIE,
			'',
			array(
				'expires'  => time() - 3600,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		unset( $_COOKIE[ Identidad::COOKIE ] );

		wp_safe_redirect( add_query_arg( self::PARAM_AVISO, 'salido', self::url_acceso() ) );
		exit;
	}

	/**
	 * Procesa el formulario: enlace + código por correo, o entrada con el código.
	 *
	 * @return void
	 */
	public static function procesar(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- se comprueba justo debajo.
		$accion = isset( $_POST['action'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['action'] ) ) : '';
		$nonce  = isset( $_POST['_convoca_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['_convoca_nonce'] ) ) : '';
		$email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$codigo = isset( $_POST['codigo'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['codigo'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! wp_verify_nonce( $nonce, $accion ) ) {
			wp_die(
				esc_html__( 'La petición ha caducado. Vuelve a intentarlo.', 'convoca-courses' ) . self::enlace_vuelta(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texto escapado y enlace escapado en enlace_vuelta().
				'',
				array( 'response' => 403 )
			);
		}

		// Honeypot y trampa de tiempo: corta el primer envío de un bot sin servicios externos. Va
		// después del nonce y antes del limitador; sin sello no bloquea (página cacheada).
		// Vuelve a la página de acceso con el aviso, no a una pantalla sin salida (courses#126).
		if ( class_exists( '\\Convoca\\Core\\Anti_Bot' ) ) {
			$motivo_bot = \Convoca\Core\Anti_Bot::motivo( $_POST );

			if ( null !== $motivo_bot ) {
				self::volver_con_aviso( 'bot' );
			}
		}

		// El acceso por correo es público: sin límite, se puede tantear el código o inundar de
		// correos a una dirección. 20 intentos cada 10 minutos por IP y acción.
		if ( class_exists( '\\Convoca\\Core\\Utils' ) && ! \Convoca\Core\Utils::check_rate_limit( 'convoca_courses_acceso_' . $accion, 20, 600 ) ) {
			wp_die(
				esc_html__( 'Demasiados intentos. Espera unos minutos y vuelve a probar.', 'convoca-courses' ) . self::enlace_vuelta(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texto escapado y enlace escapado en enlace_vuelta().
				'',
				array( 'response' => 429 )
			);
		}

		// Y por correo, no solo por IP: 5 intentos cada 15 minutos para una dirección concreta.
		if ( class_exists( '\\Convoca\\Core\\Utils' ) && '' !== $email && ! \Convoca\Core\Utils::check_rate_limit( 'convoca_courses_acceso_email_' . md5( strtolower( $email ) ), 5, 900 ) ) {
			wp_die(
				esc_html__( 'Demasiados intentos para este correo. Espera unos minutos.', 'convoca-courses' ) . self::enlace_vuelta(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texto escapado y enlace escapado en enlace_vuelta().
				'',
				array( 'response' => 429 )
			);
		}

		$id = Identidad::alta( $email );

		if ( $id > 0 && class_exists( '\\Convoca\\Core\\Anti_Bot' ) ) {
			// Envío aceptado: el sello se gasta aquí y no al validarlo (core#143).
			\Convoca\Core\Anti_Bot::consumir( $_POST );
		}

		if ( $id <= 0 ) {
			self::volver_con_aviso( 'correo' );
		}

		if ( self::ACCION . '_codigo' === $accion ) {
			if ( ! Identidad::codigo_valido( $id, $codigo ) ) {
				// Vuelve a la página de acceso con el aviso y los dos formularios a mano: pedir otro
				// código o entrar con el enlace (courses#126).
				self::volver_con_aviso( 'codigo' );
			}

			Identidad::consumir( $id );
			self::iniciar( $id );
			// A la página de acceso, que es donde está el saludo y las salidas al curso (courses#98).
			wp_safe_redirect( self::url_acceso() );
			exit;
		}

		self::enviar( $id );

		wp_safe_redirect( add_query_arg( 'convoca_enviado', '1', wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) );
		exit;
	}

	/**
	 * Emite y envía el enlace y el código de acceso.
	 *
	 * @param int $id Identidad.
	 * @return void
	 */
	public static function enviar( int $id ): void {
		$fila = Identidad::por_id( $id );

		if ( null === $fila ) {
			return;
		}

		$email = (string) $fila['email'];
		$par   = Identidad::emitir( $id );

		Notifications::send_to_email(
			$email,
			__( 'Tu acceso al curso', 'convoca-courses' ),
			sprintf(
				/* translators: 1: enlace, 2: código. */
				'%1$s' . "\n\n" . '%2$s' . "\n\n" . '%3$s %4$s' . "\n\n" . '%5$s' . "\n" . '%6$s',
				__( 'Entra con este enlace (caduca en 15 minutos):', 'convoca-courses' ),
				add_query_arg(
					array(
						self::PARAM_TOKEN => $par['token'],
						'id'              => $id,
					),
					home_url( '/' )
				),
				__( 'O usa este código:', 'convoca-courses' ),
				$par['codigo'],
				__( 'Si el enlace ha caducado, pide otro aquí:', 'convoca-courses' ),
				self::url_acceso()
			),
			'acceso_identidad'
		);
	}

	/**
	 * Atiende el enlace del correo.
	 *
	 * @return void
	 */
	public static function atender_enlace(): void {
		if ( self::intentar_enlace() ) {
			exit;
		}
	}

	/**
	 * Comprueba el enlace del correo y, si vale, abre la sesión.
	 *
	 * Separado del hook para poder probarlo sin `exit`.
	 *
	 * @return bool `true` si ha abierto sesión y hay que salir.
	 */
	public static function intentar_enlace(): bool {
		if ( ! isset( $_GET[ self::PARAM_TOKEN ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- es el enlace del correo, va firmado.
			return false;
		}

		$token = sanitize_text_field( wp_unslash( (string) $_GET[ self::PARAM_TOKEN ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id    = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Un aviso no es un token, y sin `id` no hay enlace que validar. Sin esta salida, el aviso
		// se releía como token, fallaba y se redirigía a sí mismo (courses#45).
		if ( $id <= 0 || in_array( $token, self::AVISOS, true ) ) {
			return false;
		}

		if ( ! Identidad::token_valido( $id, $token ) ) {
			// Antes se caía a la portada sin decir nada: el alumnado no sabía si el enlace era malo,
			// si había caducado o si ya estaba dentro (courses#31).
			wp_safe_redirect( add_query_arg( self::PARAM_AVISO, 'caducado', self::url_acceso() ) );
			exit;
		}

		Identidad::consumir( $id );
		self::iniciar( $id );

		wp_safe_redirect( remove_query_arg( self::PARAM_TOKEN, add_query_arg( 'id', $id ) ) );

		return true;
	}

	/**
	 * Marca la respuesta como privada cuando hay identidad de alumnado.
	 *
	 * `X-Accel-Expires: 0` es la instrucción que nginx entiende para no guardar la respuesta en su
	 * caché FastCGI; `Cache-Control: private, no-store` cubre navegadores y proxies intermedios.
	 *
	 * @return void
	 */
	public static function marcar_privado(): void {
		if ( Identidad::actual() <= 0 || headers_sent() ) {
			return;
		}

		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'X-Accel-Expires: 0' );
		header( 'Vary: Cookie', false );
	}

	/**
	 * Página pública con el formulario de acceso, creada una sola vez.
	 *
	 * @return int Identificador de la página; 0 si no se pudo crear.
	 */
	public static function pagina(): int {
		$guardada = (int) get_option( self::OPCION_PAGINA, -1 );

		if ( $guardada > 0 && 'page' === get_post_type( $guardada ) ) {
			return $guardada;
		}

		$existente = get_page_by_path( self::SLUG_PAGINA, 'OBJECT', 'page' );

		if ( $existente instanceof \WP_Post ) {
			update_option( self::OPCION_PAGINA, (int) $existente->ID );

			return (int) $existente->ID;
		}

		return 0;
	}

	/**
	 * URL pública para pedir el acceso.
	 *
	 * @return string
	 */
	public static function url_acceso(): string {
		$id = self::pagina();

		return $id > 0 ? (string) get_permalink( $id ) : home_url( '/' );
	}

	/**
	 * Crea la página de acceso si no existe. Idempotente.
	 *
	 * @return void
	 */
	public static function asegurar_pagina(): void {
		if ( self::pagina() > 0 ) {
			return;
		}

		$id = wp_insert_post(
			array(
				'post_title'   => __( 'Acceso al alumnado', 'convoca-courses' ),
				'post_name'    => self::SLUG_PAGINA,
				'post_content' => '[' . self::SHORTCODE . ']',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);

		if ( $id > 0 ) {
			update_option( self::OPCION_PAGINA, (int) $id );
		}
	}

	/**
	 * Pinta el formulario o el saludo.
	 *
	 * @return string
	 */
	public static function render(): string {
		$id = Identidad::actual();

		if ( $id > 0 ) {
			$fila = Identidad::por_id( $id );
			$mail = null !== $fila ? (string) $fila['email'] : '';

			// Con la sesión abierta, la página no puede ser un callejón sin salida: enlaces a los
			// cursos y a Mi Área, y el botón de salir con el estilo del producto, no con el gris del
			// escritorio de WordPress (courses#98).
			// A la lista de SUS cursos, no al archivo general (courses#100). Si el sitio no tiene la
			// página todavía, se cae al catálogo: mejor eso que un enlace muerto.
			$cursos = '' !== Mis_Cursos::url() ? Mis_Cursos::url() : (string) get_post_type_archive_link( CPT_Curso::TYPE );
			$area   = class_exists( '\\Convoca\\Members\\Mi_Area' ) ? (string) \Convoca\Members\Mi_Area::url_area() : '';

			$acciones = '';
			if ( '' !== $cursos ) {
				$acciones .= '<a class="convoca-boton" href="' . esc_url( $cursos ) . '">'
					. esc_html__( 'Ir a mis cursos', 'convoca-courses' ) . '</a>';
			}
			if ( '' !== $area ) {
				$acciones .= '<a class="convoca-boton" href="' . esc_url( $area ) . '">'
					. esc_html__( 'Mi área', 'convoca-courses' ) . '</a>';
			}

			return '<div class="convoca-acceso"><p>'
				. esc_html( sprintf( /* translators: %s: correo. */ __( 'Has entrado como %s.', 'convoca-courses' ), $mail ) )
				. '</p>'
				. ( '' !== $acciones ? '<div class="convoca-acceso__acciones">' . $acciones . '</div>' : '' )
				. '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
				. '<input type="hidden" name="action" value="' . esc_attr( self::ACCION_SALIR ) . '">'
				. wp_nonce_field( self::ACCION_SALIR, '_convoca_nonce', true, false )
				. '<button type="submit" class="convoca-boton convoca-boton--secundario">' . esc_html__( 'Cerrar sesión', 'convoca-courses' ) . '</button></form></div>';
		}

		$aviso = '';

		// `convoca_aviso` es el parámetro bueno; se acepta `convoca_acceso` con un valor de aviso
		// para que los enlaces que ya están en los correos no se queden sin mensaje (courses#45).
		// Son parámetros de la URL, no de un formulario: no hay nonce que verificar.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$aviso_param = isset( $_GET[ self::PARAM_AVISO ] )
			? sanitize_text_field( wp_unslash( (string) $_GET[ self::PARAM_AVISO ] ) )
			: '';

		if ( '' === $aviso_param && isset( $_GET[ self::PARAM_TOKEN ] ) ) {
			$posible = sanitize_text_field( wp_unslash( (string) $_GET[ self::PARAM_TOKEN ] ) );

			if ( in_array( $posible, self::AVISOS, true ) ) {
				$aviso_param = $posible;
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( 'caducado' === $aviso_param ) {
			$aviso = '<div class="convoca-alert convoca-alert--warning">'
				. esc_html__( 'Ese enlace ha caducado. Pide uno nuevo con tu correo aquí abajo, o entra con el código de 6 cifras.', 'convoca-courses' )
				. '</div>';
		}

		if ( 'salido' === $aviso_param ) {
			$aviso = '<div class="convoca-alert convoca-alert--info">'
				. esc_html__( 'Has cerrado la sesión. Puedes entrar de nuevo con tu correo.', 'convoca-courses' )
				. '</div>';
		}

		if ( isset( $_GET['convoca_enviado'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$aviso = '<div class="convoca-alert convoca-alert--info">'
				. esc_html__( 'Te hemos enviado un enlace y un código. Revisa el correo.', 'convoca-courses' )
				. '</div>';
		}

		if ( 'codigo' === $aviso_param ) {
			$aviso = '<div class="convoca-alert convoca-alert--warning" role="alert">'
				. esc_html__( 'El código no es válido o ha caducado. Pide otro con tu correo aquí abajo o entra con el enlace que te llegó.', 'convoca-courses' )
				. '</div>';
		}

		if ( 'correo' === $aviso_param ) {
			$aviso = '<div class="convoca-alert convoca-alert--warning" role="alert">'
				. esc_html__( 'Ese correo no vale. Revisa cómo lo has escrito y vuelve a intentarlo.', 'convoca-courses' )
				. '</div>';
		}

		if ( 'bot' === $aviso_param ) {
			$aviso = '<div class="convoca-alert convoca-alert--warning" role="alert">'
				. esc_html__( 'El formulario se ha enviado demasiado rápido o sin los campos de seguridad. Espera unos segundos y vuelve a enviarlo.', 'convoca-courses' )
				. '</div>';
		}

		return $aviso . self::formulario();
	}

	/**
	 * Vuelve a la página de acceso con un aviso, sin morir en una pantalla sin salida.
	 *
	 * @param string $clave Clave del aviso (bot, correo, codigo).
	 * @return void
	 */
	private static function volver_con_aviso( string $clave ): void {
		$destino = self::url_acceso();

		if ( '' === $destino ) {
			$referer = wp_get_referer();
			$destino = $referer ? (string) $referer : home_url( '/' );
		}

		wp_safe_redirect( add_query_arg( self::PARAM_AVISO, $clave, $destino ) );
		exit;
	}

	/**
	 * Enlace de vuelta a la página de acceso para los avisos que se quedan en `wp_die`.
	 *
	 * @return string HTML.
	 */
	private static function enlace_vuelta(): string {
		$destino = self::url_acceso();

		if ( '' === $destino ) {
			$referer = wp_get_referer();
			$destino = $referer ? (string) $referer : home_url( '/' );
		}

		return '<p><a href="' . esc_url( $destino ) . '">' . esc_html__( 'Volver a la página de acceso', 'convoca-courses' ) . '</a></p>';
	}

	/**
	 * Formulario: correo para recibir el enlace y código de respaldo.
	 *
	 * @return string
	 */
	private static function formulario(): string {
		$accion = esc_url( admin_url( 'admin-post.php' ) );

		$html  = '<form class="convoca-acceso__form" method="post" action="' . $accion . '">';
		$html .= '<input type="hidden" name="action" value="' . esc_attr( self::ACCION ) . '" />';
		$html .= wp_nonce_field( self::ACCION, '_convoca_nonce', true, false );
		$html .= '<p><label for="convoca-acceso-email">' . esc_html__( 'Tu correo', 'convoca-courses' ) . '</label>';
		$html .= '<input id="convoca-acceso-email" type="email" name="email" required autocomplete="email" /></p>';
		$html .= '<p><button type="submit" class="convoca-boton">' . esc_html__( 'Enviarme el acceso', 'convoca-courses' ) . '</button></p>';
		if ( class_exists( '\\Convoca\\Core\\Anti_Bot' ) ) {
			$html .= \Convoca\Core\Anti_Bot::campos();
		}
		$html .= '</form>';

		$html .= '<form class="convoca-acceso__form" method="post" action="' . $accion . '">';
		$html .= '<input type="hidden" name="action" value="' . esc_attr( self::ACCION . '_codigo' ) . '" />';
		$html .= wp_nonce_field( self::ACCION . '_codigo', '_convoca_nonce', true, false );
		// Una etiqueta compartida por dos campos no nombra a ninguno: el correo y el código llevan la suya.
		$html .= '<p class="convoca-acceso__titulo">' . esc_html__( '¿Ya tienes un código?', 'convoca-courses' ) . '</p>';
		$html .= '<p><label for="convoca-acceso-email-2">' . esc_html__( 'Tu correo', 'convoca-courses' ) . '</label>';
		$html .= '<input id="convoca-acceso-email-2" type="email" name="email" required autocomplete="email" /></p>';
		$html .= '<p><label for="convoca-acceso-codigo">' . esc_html__( 'Código', 'convoca-courses' ) . '</label>';
		$html .= '<input id="convoca-acceso-codigo" type="text" name="codigo" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required autocomplete="one-time-code" /></p>';
		$html .= '<p><button type="submit" class="convoca-boton">' . esc_html__( 'Entrar con el código', 'convoca-courses' ) . '</button></p>';
		if ( class_exists( '\\Convoca\\Core\\Anti_Bot' ) ) {
			$html .= \Convoca\Core\Anti_Bot::campos();
		}
		$html .= '</form>';

		return '<div class="convoca-acceso">' . $html . '</div>';
	}
}

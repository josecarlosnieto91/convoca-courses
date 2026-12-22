<?php
/**
 * Certificado del curso: emisión en PDF y verificación pública.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Certificados.
 *
 * La numeración es propia del módulo y no depende de ningún otro plugin del ecosistema.
 */
class Certificate {

	/**
	 * Adjunto con el logo del certificado.
	 */
	public const OPTION_LOGO = 'convoca_courses_certificado_logo';

	/**
	 * Texto de la firma.
	 */
	public const OPTION_FIRMA = 'convoca_courses_certificado_firma';

	/**
	 * Cargo de quien firma.
	 */
	public const OPTION_FIRMA_CARGO = 'convoca_courses_certificado_firma_cargo';

	/**
	 * Prefijo de los códigos de certificado.
	 */
	public const CODE_PREFIX = 'CC';

	/**
	 * Emite el certificado si el curso lo pide y el progreso está al 100 %.
	 *
	 * @param int $enrollment_id Identificador de la matrícula.
	 * @return string Código emitido, vacío si no procede.
	 */
	/**
	 * Emite el certificado cuando el intento sale aprobado.
	 *
	 * El intento no se usa: el certificado se pide por matrícula y `maybe_issue()` vuelve a comprobar
	 * progreso, nota mínima y si ya había código.
	 *
	 * @param int                  $attempt_id Intento corregido.
	 * @param int                  $course_id  Curso.
	 * @param int                  $user_id    Persona.
	 * @param array<string, mixed> $resultado  Resultado de la corrección.
	 * @return void
	 */
	public static function on_exam_submitted( int $attempt_id, int $course_id, int $user_id, array $resultado ): void {
		if ( empty( $resultado['aprobado'] ) ) {
			return;
		}

		// Identidad propia: la matrícula se busca por el intento, no por el usuario.
		$intento = Attempts::get( $attempt_id );
		if ( null !== $intento && (int) ( $intento['identidad_id'] ?? 0 ) > 0 ) {
			$enrollment = Enrollment::find_por_identidad( (int) $intento['identidad_id'], $course_id, true );
			if ( $enrollment > 0 ) {
				self::maybe_issue( $enrollment );
			}

			return;
		}

		$enrollment = Enrollment::active_id( $user_id, $course_id );
		if ( $enrollment > 0 ) {
			self::maybe_issue( $enrollment );
		}
	}

	/**
	 * Emite el certificado si el curso ya cumple todo lo que exige.
	 *
	 * Idempotente: si ya hay código, devuelve el que hay.
	 *
	 * @param int $enrollment_id Matrícula.
	 * @return string
	 */
	public static function maybe_issue( int $enrollment_id ): string {
		if ( CPT_Matricula::TYPE !== get_post_type( $enrollment_id ) ) {
			return '';
		}

		$course_id    = CPT_Matricula::course_id( $enrollment_id );
		$user_id      = CPT_Matricula::user_id( $enrollment_id );
		$identidad_id = (int) get_post_meta( $enrollment_id, Identidad::META_MATRICULA, true );

		if ( 0 === $course_id || ( 0 === $user_id && $identidad_id <= 0 ) || ! CPT_Curso::issues_certificate( $course_id ) ) {
			return '';
		}

		$existing = CPT_Matricula::get_string( $enrollment_id, 'cert_codigo' );
		if ( '' !== $existing ) {
			return $existing;
		}

		// Un certificado solo se emite a quien tiene la matrícula viva. `maybe_issue` se llama
		// también desde `set_status`: sin esta puerta, una matrícula pendiente o cancelada salía
		// con certificado y con acceso (courses#85).
		$estado = CPT_Matricula::status( $enrollment_id );
		if ( ! in_array( $estado, array( 'activa', 'completada' ), true ) ) {
			return '';
		}

		// Dos pestañas a la vez emitían dos códigos válidos. La emisión va bajo el cerrojo de la
		// matrícula y se relee el código ya emitido (courses#85).
		$lock_key = 'convoca_courses_cert_' . $enrollment_id;
		$locked   = class_exists( '\Convoca\Core\Utils' ) && \Convoca\Core\Utils::acquire_lock( $lock_key, 10 );

		if ( ! $locked ) {
			return '';
		}

		$existing = CPT_Matricula::get_string( $enrollment_id, 'cert_codigo' );
		if ( '' !== $existing ) {
			\Convoca\Core\Utils::release_lock( $lock_key );

			return $existing;
		}

		try {
			return self::emitir( $enrollment_id, $course_id, $user_id, $identidad_id );
		} finally {
			\Convoca\Core\Utils::release_lock( $lock_key );
		}
	}

	/**
	 * Emite el certificado con el cerrojo ya tomado.
	 *
	 * @param int $enrollment_id Matrícula.
	 * @param int $course_id     Curso.
	 * @param int $user_id       Usuario de WordPress (0 si no hay).
	 * @param int $identidad_id  Identidad (0 si no hay).
	 * @return string Código, o '' si aún no toca.
	 */
	private static function emitir( int $enrollment_id, int $course_id, int $user_id, int $identidad_id ): string {
		$progress = $identidad_id > 0 ? Progress::for_course_identidad( $identidad_id, $course_id ) : array(
			'done'  => 0,
			'total' => 0,
		);

		// Compatibilidad con el progreso que quedó guardado en el usuario antes de que la identidad
		// mandara: si el suyo está más avanzado, se tiene en cuenta para no dejar sin certificado a
		// quien ya completó el curso (courses#39).
		$dueno = $user_id;

		// Una matrícula por identidad no guarda `user_id`. Si el alumno hizo el examen con una sesión
		// abierta en el navegador, su progreso quedó en ese usuario: el intento conserva el vínculo.
		if ( $dueno <= 0 && $identidad_id > 0 ) {
			$dueno = self::usuario_del_intento( $identidad_id, $course_id );
		}

		if ( $dueno > 0 ) {
			$del_usuario = Progress::for_course( $dueno, $course_id );

			if ( (int) $del_usuario['done'] > (int) $progress['done'] ) {
				$progress = $del_usuario;
			}
		}

		if ( $progress['total'] <= 0 || $progress['done'] < $progress['total'] ) {
			return '';
		}

		// Curso que evalúa: el certificado exige aprobado, no solo haber visto las lecciones.
		// Es la puerta que impide certificar a quien no ha demostrado nada.
		if ( Gradebook::has_evaluation( $course_id ) ) {
			$notas = Gradebook::for_user( $user_id, $course_id, $identidad_id );

			if ( ! $notas['aprobado'] && $user_id > 0 ) {
				$notas = Gradebook::for_user( $user_id, $course_id, 0 );
			}

			if ( ! $notas['aprobado'] ) {
				return '';
			}
		}

		$code = self::generate_code( $course_id, $enrollment_id );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'cert_codigo', $code );
		update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'cert_fecha', current_time( 'mysql' ) );

		// La nota del certificado se congela aquí: un certificado no puede cambiar de nota después.
		if ( Gradebook::has_evaluation( $course_id ) ) {
			$notas = Gradebook::for_user( $user_id, $course_id, $identidad_id );
			update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'cert_nota', null === $notas['nota'] ? '' : (float) $notas['nota'] );
		}

		if ( 'completada' !== CPT_Matricula::status( $enrollment_id ) ) {
			update_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'estado', 'completada' );
		}

		// El registro propio se escribe al emitir: la validación no puede depender de que la matrícula
		// siga existiendo. Un certificado no se revoca, ni al desistir ni al borrar la matrícula.
		self::registrar( $enrollment_id, $code );

		/**
		 * Certificado emitido.
		 *
		 * @param int    $enrollment_id Identificador de la matrícula.
		 * @param string $code          Código público del certificado.
		 */
		do_action( 'convoca_courses_certificate_issued', $enrollment_id, $code );

		// Aviso de cierre a quien la organización haya decidido (o al administrador).
		Notifications::aviso_cierre( $enrollment_id );

		// El alumnado por identidad no tiene usuario de WordPress, y era el único que no recibía el
		// aviso: se emitió el certificado y no salió ningún correo (courses#99).
		if ( $user_id > 0 || $identidad_id > 0 ) {
			Notifications::certificate_issued( $user_id, $course_id, $code, self::verify_url( $code ), $identidad_id );
		}

		return $code;
	}

	/**
	 * Guarda el certificado en el registro propio, independiente de la matrícula.
	 *
	 * @param int    $enrollment_id Matrícula.
	 * @param string $code          Código público.
	 * @return void
	 */
	public static function registrar( int $enrollment_id, string $code ): void {
		global $wpdb;

		$code = self::normalize( $code );
		if ( '' === $code || null !== self::registro( $code ) ) {
			return;
		}

		$course_id = CPT_Matricula::course_id( $enrollment_id );
		$user_id   = CPT_Matricula::user_id( $enrollment_id );
		$user      = $user_id > 0 ? get_userdata( $user_id ) : null;

		if ( null === $user ) {
			$identidad_id = (int) get_post_meta( $enrollment_id, Identidad::META_MATRICULA, true );
			$fila         = Identidad::por_id( $identidad_id );

			if ( null !== $fila ) {
				$user = (object) array(
					'display_name' => (string) $fila['nombre'],
					'user_email'   => (string) $fila['email'],
				);
			}
		}

		$nota = CPT_Matricula::get_string( $enrollment_id, 'cert_nota', '' );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- tabla propia.
			$wpdb->prefix . Installer::CERTIFICADOS_TABLE,
			array(
				'codigo'       => $code,
				'curso_id'     => $course_id,
				'curso_titulo' => (string) get_the_title( $course_id ),
				'persona'      => $user ? (string) $user->display_name : '',
				'email'        => $user ? (string) $user->user_email : '',
				'nota'         => '' === $nota ? 0.0 : (float) $nota,
				'fecha'        => gmdate( 'Y-m-d', (int) strtotime( (string) current_time( 'mysql' ) ) ),
				'emitido_utc'  => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%f', '%s', '%s' )
		);
	}

	/**
	 * Fila del registro de certificados.
	 *
	 * @param string $code Código normalizado.
	 * @return array<string, mixed>|null
	 */
	public static function registro( string $code ): ?array {
		global $wpdb;

		$tabla = $wpdb->prefix . Installer::CERTIFICADOS_TABLE;
		$fila  = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- tabla propia.
			$wpdb->prepare( 'SELECT * FROM ' . $tabla . ' WHERE codigo = %s', self::normalize( $code ) ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- el nombre de la tabla no es una entrada.
			'ARRAY_A'
		);

		return is_array( $fila ) ? $fila : null;
	}

	/**
	 * Forma canónica de un código: mayúsculas y solo letras y números.
	 *
	 * La gente escribe el código como quiere (con guiones, con espacios, en minúsculas). La búsqueda
	 * normaliza la entrada y el código se guarda ya normalizado, así que no puede haber dos formas del
	 * mismo certificado.
	 *
	 * @param string $code Código tal cual lo escribe la persona.
	 * @return string
	 */
	public static function normalize( string $code ): string {
		return strtoupper( (string) preg_replace( '/[^A-Za-z0-9]/', '', $code ) );
	}

	/**
	 * URL pública de verificación de un código.
	 *
	 * @param string $code Código del certificado.
	 * @return string
	 */
	public static function verify_url( string $code ): string {
		return home_url( '/verificar-curso/?codigo=' . self::normalize( $code ) );
	}

	/**
	 * Genera el código público del certificado.
	 *
	 * @param int $course_id     Curso.
	 * @param int $enrollment_id Matrícula.
	 * @return string
	 */
	public static function generate_code( int $course_id, int $enrollment_id ): string {
		$body = self::normalize(
			sprintf(
				'%s-%d-%d-%s',
				self::CODE_PREFIX,
				$course_id,
				$enrollment_id,
				substr( strtoupper( wp_generate_password( 8, false, false ) ), 0, 8 )
			)
		);

		// Se comprueba que no exista ya: la numeración es única.
		if ( self::find_by_code( $body ) > 0 ) {
			return self::generate_code( $course_id, $enrollment_id );
		}

		return $body;
	}

	/**
	 * Busca la matrícula dueña de un código de certificado.
	 *
	 * @param string $code Código.
	 * @return int Identificador de la matrícula, 0 si no existe.
	 */
	public static function find_by_code( string $code ): int {
		$code = self::normalize( $code );
		if ( '' === $code ) {
			return 0;
		}

		$found = get_posts(
			array(
				'post_type'      => CPT_Matricula::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- búsqueda por código único, conjunto pequeño.
					array(
						'key'   => CPT_Base::META_PREFIX . 'cert_codigo',
						'value' => $code,
					),
				),
			)
		);

		return ! empty( $found ) ? (int) $found[0] : 0;
	}

	/**
	 * Datos del certificado para pintarlo (`firma` es un array con texto y cargo).
	 *
	 * @param string $code Código.
	 * @return array<string, mixed>|null
	 */
	public static function data( string $code ): ?array {
		$code = self::normalize( $code );
		$reg  = self::registro( $code );

		// El registro propio es la fuente: quien borra la matrícula (baja, desistimiento, supresión de
		// datos) no invalida el certificado, porque los certificados no se revocan.
		if ( null !== $reg ) {
			$nota = (float) $reg['nota'];

			return array(
				'code'   => $code,
				'course' => (string) $reg['curso_titulo'],
				'person' => (string) $reg['persona'],
				'date'   => (string) $reg['fecha'],
				'center' => (string) get_bloginfo( 'name' ),
				'nota'   => $nota > 0 ? number_format_i18n( $nota, 2 ) : '',
				'verify' => self::verify_url( $code ),
				// El bloque de verificación sale siempre: con QR si hay PRO y librería, y si no con la
				// URL impresa. Nunca un rótulo sin nada debajo (courses#29).
				'qr'     => Certificate_QR::image( self::verify_url( $code ) ),
				'logo'   => self::logo_data_uri(),
				'firma'  => self::firma(),
			);
		}

		$enrollment_id = self::find_by_code( $code );
		if ( 0 === $enrollment_id ) {
			return null;
		}

		$course_id = CPT_Matricula::course_id( $enrollment_id );
		$user_id   = CPT_Matricula::user_id( $enrollment_id );
		$user      = $user_id > 0 ? get_userdata( $user_id ) : null;

		// Alumnado sin cuenta: el nombre sale de su identidad.
		if ( null === $user ) {
			$identidad_id = (int) get_post_meta( $enrollment_id, Identidad::META_MATRICULA, true );
			$fila         = Identidad::por_id( $identidad_id );

			if ( null !== $fila ) {
				$user = (object) array(
					'display_name' => (string) $fila['nombre'],
					'user_email'   => (string) $fila['email'],
				);
			}
		}

		$nota = CPT_Matricula::get_string( $enrollment_id, 'cert_nota', '' );

		return array(
			'code'   => self::normalize( $code ),
			'course' => (string) get_the_title( $course_id ),
			'person' => $user ? (string) $user->display_name : '',
			'date'   => (string) CPT_Matricula::get_string( $enrollment_id, 'cert_fecha' ),
			'center' => (string) get_bloginfo( 'name' ),
			'nota'   => '' === $nota ? '' : number_format_i18n( (float) $nota, 2 ),
			'verify' => self::verify_url( $code ),
			'qr'     => Certificate_QR::image( self::verify_url( $code ) ),
			'logo'   => self::logo_data_uri(),
			'firma'  => self::firma(),
		);
	}

	/**
	 * Usuario con el que se hizo el último intento de una identidad en un curso.
	 *
	 * Sirve para recuperar el progreso que quedó guardado en la sesión del navegador antes de que la
	 * identidad mandara (courses#39).
	 *
	 * @param int $identidad_id Identidad.
	 * @param int $course_id    Curso.
	 * @return int Usuario, o 0.
	 */
	private static function usuario_del_intento( int $identidad_id, int $course_id ): int {
		global $wpdb;

		$tabla = Installer::table( Installer::ATTEMPTS_TABLE );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tabla propia, valores preparados.
		$usuario = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT user_id FROM {$tabla} WHERE identidad_id = %d AND course_id = %d ORDER BY id DESC LIMIT 1",
				$identidad_id,
				$course_id
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return (int) $usuario;
	}

	/**
	 * Logo del certificado como data URI.
	 *
	 * Dompdf corre con `isRemoteEnabled=false`, así que una URL no sirve: hay que incrustar los bytes.
	 * Se toma el logo configurado en este plugin y, si no lo hay, el del tema: un certificado sin
	 * identidad visual no parece un certificado (courses#30).
	 *
	 * @return string Data URI, o cadena vacía si no hay logo legible.
	 */
	private static function logo_data_uri(): string {
		$id = (int) get_option( self::OPTION_LOGO, 0 );

		if ( $id <= 0 ) {
			$id = (int) get_theme_mod( 'custom_logo', 0 );
		}

		if ( $id <= 0 ) {
			return '';
		}

		$ruta = get_attached_file( $id );

		if ( ! is_string( $ruta ) || '' === $ruta || ! is_readable( $ruta ) ) {
			return '';
		}

		$tipo = (string) get_post_mime_type( $id );
		if ( ! in_array( $tipo, array( 'image/png', 'image/jpeg' ), true ) ) {
			$tipo = 'image/png';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local de uploads, no una URL.
		$bytes = file_get_contents( $ruta );

		if ( false === $bytes || '' === $bytes ) {
			return '';
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- formato obligatorio del data URI.
		return 'data:' . $tipo . ';base64,' . base64_encode( $bytes );
	}

	/**
	 * Tipografías del tema empaquetadas, con su familia y peso.
	 *
	 * @return array<int, array{familia: string, peso: string, fichero: string}>
	 */
	private static function fuentes_empaquetadas(): array {
		return array(
			array(
				'familia' => 'Outfit',
				'peso'    => '600',
				'fichero' => 'Outfit-SemiBold.ttf',
			),
			array(
				'familia' => 'Outfit',
				'peso'    => '700',
				'fichero' => 'Outfit-Bold.ttf',
			),
			array(
				'familia' => 'Lato',
				'peso'    => '400',
				'fichero' => 'Lato-Regular.ttf',
			),
			array(
				'familia' => 'Lato',
				'peso'    => '700',
				'fichero' => 'Lato-Bold.ttf',
			),
			array(
				'familia' => 'Lato',
				'peso'    => '900',
				'fichero' => 'Lato-Black.ttf',
			),
		);
	}

	/**
	 * Firma del certificado: quién lo expide y con qué cargo.
	 *
	 * Cada instalación lo configura en Ajustes; si no, firma el nombre del sitio.
	 *
	 * @return array{texto: string, cargo: string}
	 */
	private static function firma(): array {
		$texto = (string) get_option( self::OPTION_FIRMA, '' );
		$cargo = (string) get_option( self::OPTION_FIRMA_CARGO, '' );

		if ( '' === $texto ) {
			$texto = (string) get_bloginfo( 'name' );
		}

		return array(
			'texto' => $texto,
			'cargo' => $cargo,
		);
	}

	/**
	 * ¿Está disponible Dompdf para generar PDF?
	 *
	 * La librería la aporta Convoca Core (su `vendor/` la incluye). Si Core no la carga, los
	 * certificados e informes no pueden generarse: el panel avisa en vez de fallar en silencio.
	 *
	 * @return bool
	 */
	public static function dompdf_disponible(): bool {
		return class_exists( '\Dompdf\Dompdf' );
	}

	/**
	 * Ruta del PDF de un certificado en la carpeta privada.
	 *
	 * @param string $code Código del certificado.
	 * @return string Ruta absoluta; vacía si no se puede crear la carpeta.
	 */
	public static function ruta_pdf( string $code ): string {
		$code = self::normalize( $code );
		if ( '' === $code ) {
			return '';
		}

		$dir = Material::directorio_privado( 'certificados' );
		if ( '' === $dir ) {
			return '';
		}

		$nombre = 'certificado-' . substr( hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ), 0, 32 ) . '.pdf';

		return trailingslashit( $dir ) . $nombre;
	}

	/**
	 * Genera el PDF del certificado. Devuelve la ruta o cadena vacía.
	 *
	 * @param string $code Código del certificado.
	 * @return string Ruta absoluta del PDF.
	 */
	public static function pdf_path( string $code ): string {
		$data = self::data( $code );
		if ( null === $data ) {
			return '';
		}

		$path = self::ruta_pdf( (string) $data['code'] );
		if ( '' === $path ) {
			return '';
		}

		$uploads = wp_get_upload_dir();

		// Un certificado generado antes de la corrección vivía en uploads público: se mueve a la
		// carpeta privada en vez de dejarlo expuesto.
		$legado = trailingslashit( (string) $uploads['basedir'] ) . 'convoca-courses/certificado-' . sanitize_file_name( (string) $data['code'] ) . '.pdf';
		if ( ! file_exists( $path ) && is_file( $legado ) ) {
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- mover a la carpeta privada.
			@rename( $legado, $path );
		}

		if ( file_exists( $path ) ) {
			return $path;
		}

		if ( ! class_exists( '\Dompdf\Dompdf' ) || ! self::dompdf_disponible() ) {
			return '';
		}

		// En el PDF el QR va como fichero: Dompdf no decodifica los data URI y acababa imprimiendo
		// el texto alternativo en el hueco (courses#29).
		$data['qr'] = Certificate_QR::image( (string) ( $data['verify'] ?? self::verify_url( $code ) ), true );

		// Las fuentes se registran en Dompdf por código, no con `@font-face`: el CSS con `file://` no
		// le bastaba y volvía a Helvetica (courses#35).

		$html = self::render_template( 'certificado.php', $data, false );

		try {
			$dompdf   = new \Dompdf\Dompdf(
				array(
					'isRemoteEnabled'      => false,
					'isHtml5ParserEnabled' => true,
					// El QR vive en uploads, dentro de la raíz del sitio: sin chroot Dompdf no lo lee.
					'chroot'               => ABSPATH,
				)
			);
			$metricas = $dompdf->getFontMetrics();

			foreach ( self::fuentes_empaquetadas() as $convoca_fuente ) {
				$convoca_ruta = CONVOCA_COURSES_DIR . 'assets/fonts/' . $convoca_fuente['fichero'];

				if ( is_readable( $convoca_ruta ) ) {
					$metricas->registerFont(
						array(
							'family' => $convoca_fuente['familia'],
							'style'  => 'normal',
							'weight' => $convoca_fuente['peso'],
						),
						$convoca_ruta
					);
				}
			}

			$dompdf->loadHtml( $html, 'UTF-8' );
			$dompdf->setPaper( 'A4', 'landscape' );
			$dompdf->render();

			$bytes = $dompdf->output();
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- escritura en uploads del propio plugin, WP_Filesystem pide credenciales en muchos hostings.
			file_put_contents( $path, $bytes );
		} catch ( \Throwable $e ) {
			if ( class_exists( '\Convoca\Core\Logger' ) ) {
				\Convoca\Core\Logger::error( 'No se ha podido generar el PDF del certificado: ' . $e->getMessage(), 'Convoca Courses', 0 );
			}
			return '';
		}

		return file_exists( $path ) ? $path : '';
	}

	/**
	 * Pinta una plantilla del módulo y devuelve el HTML.
	 *
	 * @param string              $template Nombre del fichero en templates/.
	 * @param array<string,mixed> $vars     Variables disponibles en la plantilla.
	 * @param bool                $print_html Si se imprime (true) o se devuelve (false).
	 * @return string
	 */
	public static function render_template( string $template, array $vars, bool $print_html = true ): string {
		$file = CONVOCA_COURSES_DIR . 'templates/' . $template;
		if ( ! file_exists( $file ) ) {
			return '';
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- contexto controlado de plantilla propia.
		extract( $vars, EXTR_SKIP );

		ob_start();
		include $file;
		$html = (string) ob_get_clean();

		if ( $print_html ) {
			// La plantilla ya escapa cada dato.
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML construido por la plantilla, escapado campo a campo.
		}

		return $html;
	}
}

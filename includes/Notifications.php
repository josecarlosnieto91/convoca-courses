<?php
/**
 * Avisos al alumnado por la cola de correo del ecosistema.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Avisos del módulo.
 *
 * En este ecosistema no se llama a `wp_mail()` desde un plugin: el correo sale por
 * `Convoca\Core\Mailer`, que es el punto único (identidad visual, remitente y copia a la asociación).
 * Si el núcleo no está, el aviso **no se pierde**: se apunta en una lista de pendientes para que se
 * pueda reenviar cuando vuelva, y queda en el registro.
 */
class Notifications {

	/**
	 * Opción donde se apuntan los avisos que no se han podido enviar.
	 */
	public const PENDING_OPTION = 'convoca_courses_pending_notices';

	/**
	 * Manda un aviso a una persona.
	 *
	 * @param int                  $user_id   Destinatario.
	 * @param string               $subject   Asunto.
	 * @param string               $body      Cuerpo (texto o HTML).
	 * @param string               $template  Nombre de la plantilla, para el registro.
	 * @param array<string, mixed> $extra     Datos que se guardan si el aviso queda pendiente.
	 * @return bool Verdadero si salió.
	 */
	public static function send( int $user_id, string $subject, string $body, string $template, array $extra = array() ): bool {
		// Sin destinatario no hay nada que encolar: `send(0, …)` no puede salir nunca y llenaba la
		// cola de pendientes en cada pasada del cron (courses#50). Queda en el registro.
		if ( $user_id <= 0 ) {
			if ( class_exists( '\Convoca\Core\Logger' ) ) {
				\Convoca\Core\Logger::warning(
					sprintf( 'Aviso "%s" sin destinatario: no se encola.', $subject ),
					'Convoca Courses',
					0
				);
			}

			return false;
		}

		$user = get_userdata( $user_id );
		if ( ! $user || '' === (string) $user->user_email ) {
			self::record_pending( $user_id, $subject, $body, $template, $extra, 'sin correo' );
			return false;
		}

		if ( ! class_exists( '\Convoca\Core\Mailer' ) ) {
			self::record_pending( $user_id, $subject, $body, $template, $extra, 'sin Mailer del nucleo' );
			return false;
		}

		$sent = (bool) \Convoca\Core\Mailer::send(
			(string) $user->user_email,
			$subject,
			$body,
			array(
				'plugin'    => 'convoca-courses',
				'template'  => $template,
				'entity_id' => $user_id,
			)
		);

		if ( ! $sent ) {
			self::record_pending( $user_id, $subject, $body, $template, $extra, 'envio fallido' );
		}

		return $sent;
	}

	/**
	 * Aviso de tarea corregida.
	 *
	 * @param int    $user_id   Alumno.
	 * @param int    $task_id   Tarea.
	 * @param int    $course_id Curso.
	 * @param float  $nota      Nota puesta.
	 * @param string $comentario Comentario del corrector.
	 * @param int    $identidad_id Identidad (0 si va con usuario).
	 * @return bool
	 */
	public static function task_graded( int $user_id, int $task_id, int $course_id, float $nota, string $comentario, int $identidad_id = 0 ): bool {
		$subject = sprintf(
			/* translators: %s: task title. */
			__( 'Tarea corregida: %s', 'convoca-courses' ),
			(string) get_the_title( $task_id )
		);

		$lineas = array(
			sprintf(
				/* translators: 1: course title, 2: task title. */
				__( 'Curso: %1$s. Tarea: %2$s.', 'convoca-courses' ),
				(string) get_the_title( $course_id ),
				(string) get_the_title( $task_id )
			),
			sprintf(
				/* translators: %s: score, 0-100. */
				__( 'Nota: %s sobre 100.', 'convoca-courses' ),
				number_format_i18n( $nota, 2 )
			),
		);

		if ( '' !== trim( $comentario ) ) {
			$lineas[] = __( 'Comentario:', 'convoca-courses' ) . ' ' . $comentario;
		}

		$course_url = $course_id > 0 ? (string) get_permalink( $course_id ) : '';

		return self::send_to_alumno(
			$user_id,
			$identidad_id,
			$subject,
			implode( "\n\n", $lineas ),
			'tarea-corregida',
			array(
				'task_id'   => $task_id,
				'course_id' => $course_id,
				'url'       => $course_url,
			)
		);
	}

	/**
	 * Aviso de certificado emitido.
	 *
	 * @param int    $user_id       Alumno.
	 * @param int    $course_id     Curso.
	 * @param string $code          Código del certificado.
	 * @param string $verify_url    URL de verificación.
	 * @param int    $identidad_id  Identidad cuando no hay usuario de WordPress (0 si va con usuario).
	 * @return bool
	 */
	public static function certificate_issued( int $user_id, int $course_id, string $code, string $verify_url = '', int $identidad_id = 0 ): bool {
		$subject = sprintf(
			/* translators: %s: course title. */
			__( 'Certificado emitido: %s', 'convoca-courses' ),
			(string) get_the_title( $course_id )
		);

		$lineas = array(
			sprintf(
				/* translators: %s: certificate code. */
				__( 'Tu certificado del curso ya está disponible. Código: %s', 'convoca-courses' ),
				$code
			),
		);

		if ( '' !== $verify_url ) {
			$lineas[] = $verify_url;
		}

		return self::send_to_alumno(
			$user_id,
			$identidad_id,
			$subject,
			implode( "\n\n", $lineas ),
			'certificado',
			array(
				'course_id' => $course_id,
				'meta'      => array( 'cert_codigo' => $code ),
			)
		);
	}

	/**
	 * Recordatorio de inactividad.
	 *
	 * @param int $user_id      Alumno.
	 * @param int $course_id    Curso.
	 * @param int $identidad_id Identidad cuando no hay usuario de WordPress (0 si va con usuario).
	 * @return bool
	 */
	public static function reminder_inactive( int $user_id, int $course_id, int $identidad_id = 0 ): bool {
		$subject = sprintf(
			/* translators: %s: course title. */
			__( 'Te esperamos en %s', 'convoca-courses' ),
			(string) get_the_title( $course_id )
		);

		$body = __( 'Hace días que no avanzas en el curso. Cuando quieras, lo tienes donde lo dejaste.', 'convoca-courses' );

		$course_url = (string) get_permalink( $course_id );
		if ( '' !== $course_url ) {
			$body .= "\n\n" . $course_url;
		}

		return self::send_to_alumno( $user_id, $identidad_id, $subject, $body, 'recordatorio-inactividad', array( 'course_id' => $course_id ) );
	}

	/**
	 * Recordatorio de examen pendiente.
	 *
	 * @param int $user_id      Alumno.
	 * @param int $course_id    Curso.
	 * @param int $identidad_id Identidad cuando no hay usuario de WordPress (0 si va con usuario).
	 * @return bool
	 */
	public static function reminder_exam( int $user_id, int $course_id, int $identidad_id = 0 ): bool {
		$subject = sprintf(
			/* translators: %s: course title. */
			__( 'Te queda el examen de %s', 'convoca-courses' ),
			(string) get_the_title( $course_id )
		);

		$body = __( 'Has completado las lecciones y el examen sigue pendiente. Puedes hacerlo cuando quieras.', 'convoca-courses' );

		$course_url = (string) get_permalink( $course_id );
		if ( '' !== $course_url ) {
			$body .= "\n\n" . $course_url;
		}

		return self::send_to_alumno( $user_id, $identidad_id, $subject, $body, 'recordatorio-examen', array( 'course_id' => $course_id ) );
	}

	/**
	 * Envía al alumno por donde se le pueda avisar: usuario o identidad.
	 *
	 * El alumnado matriculado por correo no tiene cuenta de WordPress; antes se intentaba con
	 * `user_id = 0`, no salía y quedaba en la cola para siempre (courses#50).
	 *
	 * @param int                 $user_id      Usuario (0 si va con identidad).
	 * @param int                 $identidad_id Identidad (0 si va con usuario).
	 * @param string              $subject      Asunto.
	 * @param string              $body         Cuerpo.
	 * @param string              $template     Plantilla.
	 * @param array<string,mixed> $extra        Datos extra.
	 * @return bool
	 */
	private static function send_to_alumno( int $user_id, int $identidad_id, string $subject, string $body, string $template, array $extra = array() ): bool {
		if ( $identidad_id > 0 ) {
			return self::send_to_identidad( $identidad_id, $subject, $body, $template, $extra );
		}

		return self::send( $user_id, $subject, $body, $template, $extra );
	}

	/**
	 * Mensaje del profesorado al alumnado de un curso.
	 *
	 * @param int    $user_id      Alumno (0 si va por identidad).
	 * @param int    $course_id    Curso.
	 * @param string $subject      Asunto.
	 * @param string $body         Cuerpo.
	 * @param int    $identidad_id Identidad cuando no hay usuario de WordPress.
	 * @return bool
	 */
	public static function group_message( int $user_id, int $course_id, string $subject, string $body, int $identidad_id = 0 ): bool {
		return self::send_to_alumno( $user_id, $identidad_id, $subject, $body, 'mensaje-grupo', array( 'course_id' => $course_id ) );
	}

	/**
	 * A quién se avisa cuando termina un curso.
	 *
	 * Lo decide cada instalación en *Ajustes → Entidad*; si no hay correo configurado, al administrador de
	 * WordPress. No se inventa un buzón fijo: cada organización tiene el suyo.
	 *
	 * @return string
	 */
	public static function destinatario_avisos(): string {
		$entidad = Entidad::datos();
		$correo  = isset( $entidad['email_avisos'] ) ? (string) $entidad['email_avisos'] : '';

		if ( '' !== $correo && is_email( $correo ) ) {
			return $correo;
		}

		return (string) get_option( 'admin_email', '' );
	}

	/**
	 * Nombre y correo del alumno de una matrícula.
	 *
	 * Una matrícula hecha por identidad (enlace o código de correo) NO guarda `nombre` ni `email` en
	 * sus metas: viven en la tabla de identidades. Sin este respaldo, los avisos a la entidad salían
	 * con los dos campos vacíos (courses#97).
	 *
	 * @param int $enrollment_id Matrícula.
	 * @return array{0: string, 1: string} Nombre y correo.
	 */
	public static function datos_alumno( int $enrollment_id ): array {
		$nombre = (string) get_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'nombre', true );
		$email  = (string) get_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'email', true );

		if ( '' !== $nombre && '' !== $email ) {
			return array( $nombre, $email );
		}

		$identidad_id = (int) get_post_meta( $enrollment_id, Identidad::META_MATRICULA, true );

		if ( $identidad_id > 0 ) {
			$fila = Identidad::por_id( $identidad_id );

			if ( is_array( $fila ) ) {
				$nombre = '' !== $nombre ? $nombre : (string) ( $fila['nombre'] ?? '' );
				$email  = '' !== $email ? $email : (string) ( $fila['email'] ?? '' );
			}
		}

		if ( '' === $nombre || '' === $email ) {
			$user_id = CPT_Matricula::user_id( $enrollment_id );
			$user    = $user_id > 0 ? get_userdata( $user_id ) : null;

			if ( $user ) {
				$nombre = '' !== $nombre ? $nombre : (string) ( $user->display_name ?? '' );
				$email  = '' !== $email ? $email : (string) ( $user->user_email ?? '' );
			}
		}

		return array( $nombre, $email );
	}

	/**
	 * Avisa a la entidad (o al administrador) de que alguien ha terminado el curso.
	 *
	 * @param int $enrollment_id Matrícula.
	 * @return bool
	 */
	public static function aviso_cierre( int $enrollment_id ): bool {
		if ( $enrollment_id <= 0 || '1' === (string) get_post_meta( $enrollment_id, '_convoca_aviso_cierre', true ) ) {
			return false;
		}

		$course_id               = CPT_Matricula::course_id( $enrollment_id );
		$destino                 = self::destinatario_avisos();
		list( $nombre, $alumno ) = self::datos_alumno( $enrollment_id );
		$codigo                  = (string) get_post_meta( $enrollment_id, CPT_Base::META_PREFIX . 'cert_codigo', true );

		if ( '' === $destino ) {
			return false;
		}

		$cuerpo = sprintf(
			/* translators: 1: curso, 2: alumno, 3: correo, 4: código */
			__( "Curso terminado: %1\$s\nAlumno: %2\$s\nCorreo: %3\$s\nCertificado: %4\$s", 'convoca-courses' ),
			$course_id > 0 ? (string) get_the_title( $course_id ) : '',
			'' !== $nombre ? $nombre : $alumno,
			$alumno,
			$codigo
		);

		$enviado = self::send_to_email(
			$destino,
			__( 'Curso terminado', 'convoca-courses' ),
			$cuerpo,
			'curso_terminado'
		);

		if ( $enviado ) {
			update_post_meta( $enrollment_id, '_convoca_aviso_cierre', '1' );
		}

		return $enviado;
	}

	/**
	 * Envía un aviso a una identidad del alumnado (sin usuario de WordPress).
	 *
	 * @param int                 $identidad_id Identidad.
	 * @param string              $subject      Asunto.
	 * @param string              $body         Cuerpo.
	 * @param string              $template     Plantilla.
	 * @param array<string,mixed> $extra        Datos extra.
	 * @return bool
	 */
	public static function send_to_identidad( int $identidad_id, string $subject, string $body, string $template, array $extra = array() ): bool {
		$fila = Identidad::por_id( $identidad_id );

		if ( null === $fila ) {
			self::record_pending_email( '', $subject, $body, $template, $extra, 'sin identidad' );
			return false;
		}

		return self::send_to_email( (string) $fila['email'], $subject, $body, $template, $extra );
	}

	/**
	 * Envía un aviso a un correo, sin usuario de WordPress.
	 *
	 * El alumnado sin cuenta no tiene `user_id`, así que `send()` no sirve: el resto del camino es el mismo
	 * —Mailer del núcleo, y si no está o falla, apuntado para reenviar y en el registro—.
	 *
	 * @param string              $email    Correo de destino.
	 * @param string              $subject  Asunto.
	 * @param string              $body     Cuerpo.
	 * @param string              $template Plantilla.
	 * @param array<string,mixed> $extra    Datos extra.
	 * @return bool
	 */
	public static function send_to_email( string $email, string $subject, string $body, string $template, array $extra = array() ): bool {
		$email = sanitize_email( $email );

		if ( '' === $email || ! is_email( $email ) ) {
			self::record_pending_email( $email, $subject, $body, $template, $extra, 'sin correo' );
			return false;
		}

		if ( ! class_exists( '\Convoca\Core\Mailer' ) ) {
			self::record_pending_email( $email, $subject, $body, $template, $extra, 'sin Mailer del nucleo' );
			return false;
		}

		$sent = (bool) \Convoca\Core\Mailer::send(
			$email,
			$subject,
			$body,
			array(
				'plugin'   => 'convoca-courses',
				'template' => $template,
			)
		);

		if ( ! $sent ) {
			self::record_pending_email( $email, $subject, $body, $template, $extra, 'envio fallido' );
		}

		return $sent;
	}

	/**
	 * Apunta un aviso que no se ha podido enviar, con correo en vez de usuario.
	 *
	 * @param string              $email    Correo.
	 * @param string              $subject  Asunto.
	 * @param string              $body     Cuerpo.
	 * @param string              $template Plantilla.
	 * @param array<string,mixed> $extra    Datos extra.
	 * @param string              $motivo   Motivo.
	 * @return void
	 */
	public static function record_pending_email( string $email, string $subject, string $body, string $template, array $extra, string $motivo ): void {
		$pending = get_option( self::PENDING_OPTION, array() );

		if ( ! is_array( $pending ) ) {
			$pending = array();
		}

		$pending[] = array(
			'email'    => $email,
			'subject'  => $subject,
			'body'     => $body,
			'template' => $template,
			'extra'    => $extra,
			'motivo'   => $motivo,
			'creado'   => (string) current_time( 'mysql' ),
		);

		if ( count( $pending ) > 200 ) {
			$pending = array_slice( $pending, -200 );
		}

		update_option( self::PENDING_OPTION, $pending, false );

		if ( class_exists( '\Convoca\Core\Logger' ) ) {
			\Convoca\Core\Logger::warning(
				sprintf( 'Aviso "%s" apuntado como pendiente (%s).', $subject, $motivo ),
				'Convoca Courses',
				0
			);
		}
	}

	/**
	 * Apunta un aviso que no se ha podido enviar.
	 *
	 * @param int                  $user_id  Destinatario.
	 * @param string               $subject  Asunto.
	 * @param string               $body     Cuerpo.
	 * @param string               $template Plantilla.
	 * @param array<string, mixed> $extra    Datos extra.
	 * @param string               $motivo   Por qué no salió.
	 * @return void
	 */
	private static function record_pending( int $user_id, string $subject, string $body, string $template, array $extra, string $motivo ): void {
		$pending = get_option( self::PENDING_OPTION, array() );
		if ( ! is_array( $pending ) ) {
			$pending = array();
		}

		$pending[] = array(
			'user_id'  => $user_id,
			'subject'  => $subject,
			'body'     => $body,
			'template' => $template,
			'extra'    => $extra,
			'motivo'   => $motivo,
			'creado'   => (string) current_time( 'mysql' ),
		);

		// Se guardan los últimos 200: una lista sin tope en una opción es una bomba de relojería.
		if ( count( $pending ) > 200 ) {
			$pending = array_slice( $pending, -200 );
		}

		update_option( self::PENDING_OPTION, $pending, false );

		if ( class_exists( '\Convoca\Core\Logger' ) ) {
			\Convoca\Core\Logger::warning(
				sprintf( 'Aviso "%s" apuntado como pendiente (%s).', $subject, $motivo ),
				'Convoca Courses',
				$user_id
			);
		}
	}

	/**
	 * Avisos pendientes de envío.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function pending(): array {
		$pending = get_option( self::PENDING_OPTION, array() );

		return is_array( $pending ) ? $pending : array();
	}

	/**
	 * Vacía la lista de pendientes (cuando ya se han reenviado o se descartan a mano).
	 *
	 * @return void
	 */
	public static function clear_pending(): void {
		delete_option( self::PENDING_OPTION );
	}
}

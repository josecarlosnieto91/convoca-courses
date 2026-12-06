<?php
/**
 * Material de las lecciones: servido solo a quien tiene acceso.
 *
 * Los adjuntos no se enlazan por la URL de `uploads/`: se sirven por un endpoint que comprueba la matrícula
 * en cada petición. Para que la URL directa tampoco valga, el fichero se mueve a una carpeta que nginx
 * bloquea (`uploads/convoca-privado/`).
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Protección del material del curso.
 */
class Material {

	/**
	 * Carpeta, dentro de uploads, que nginx no sirve.
	 */
	public const CARPETA = 'convoca-privado';

	/**
	 * Meta del curso: su material es público aunque el curso tenga precio.
	 */
	public const META_PUBLICO = '_convoca_material_publico';

	/**
	 * Engancha el endpoint y la migración.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', array( __CLASS__, 'register_rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		// Al guardar una lección, su adjunto pasa a la carpeta privada si el curso se cobra
		// (auditoría 2026-12, courses#74).
		add_action( 'save_post_' . CPT_Leccion::TYPE, array( __CLASS__, 'quizas_mover_a_privado' ), 20, 1 );
	}

	/**
	 * Mueve el adjunto de una lección a la carpeta privada cuando el curso es de pago.
	 *
	 * @param int $leccion_id Lección guardada.
	 * @return void
	 */
	public static function quizas_mover_a_privado( int $leccion_id ): void {
		if ( wp_is_post_revision( $leccion_id ) || wp_is_post_autosave( $leccion_id ) ) {
			return;
		}

		$adjunto = CPT_Leccion::get_int( $leccion_id, 'adjunto_id' );
		if ( $adjunto <= 0 ) {
			return;
		}

		$curso = Hierarchy::course_of_lesson( $leccion_id );
		if ( $curso <= 0 || ! self::privado( $curso ) ) {
			return;
		}

		self::mover_a_privado( $adjunto );
	}

	/**
	 * Migración única: mueve a la carpeta privada los adjuntos de lecciones de cursos de pago.
	 *
	 * Se lanza a mano (`wp eval 'Convoca\\Courses\\Material::migrar_privados();'`) y devuelve
	 * cuántos ficheros movió.
	 *
	 * @param int $limit Máximo de lecciones por pasada.
	 * @return int
	 */
	public static function migrar_privados( int $limit = 500 ): int {
		$lecciones = get_posts(
			array(
				'post_type'      => CPT_Leccion::TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => $limit,
				'fields'         => 'ids',
			)
		);

		$movidos = 0;
		foreach ( $lecciones as $leccion_id ) {
			$adjunto = CPT_Leccion::get_int( (int) $leccion_id, 'adjunto_id' );
			if ( $adjunto <= 0 ) {
				continue;
			}
			$curso = Hierarchy::course_of_lesson( (int) $leccion_id );
			if ( $curso <= 0 || ! self::privado( $curso ) ) {
				continue;
			}
			if ( self::mover_a_privado( $adjunto ) ) {
				++$movidos;
			}
		}

		return $movidos;
	}

	/**
	 * Regla del endpoint.
	 *
	 * @return void
	 */
	public static function register_rewrite(): void {
		add_rewrite_rule(
			'^convoca-material/(\d+)/(\d+)/?$',
			'index.php?convoca_material_adjunto=$matches[1]&convoca_material_leccion=$matches[2]',
			'top'
		);
	}

	/**
	 * Variables de la URL.
	 *
	 * @param array<int, string> $vars Variables.
	 * @return array<int, string>
	 */
	public static function query_vars( array $vars ): array {
		$vars[] = 'convoca_material_adjunto';
		$vars[] = 'convoca_material_leccion';

		return $vars;
	}

	/**
	 * Regenera las reglas una vez por versión.
	 *
	 * @return void
	 */
	public static function maybe_flush(): void {
		$guardada = (string) get_option( 'convoca_courses_material_rewrite', '' );

		if ( defined( 'CONVOCA_COURSES_VERSION' ) && CONVOCA_COURSES_VERSION === $guardada ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( 'convoca_courses_material_rewrite', defined( 'CONVOCA_COURSES_VERSION' ) ? CONVOCA_COURSES_VERSION : '1' );
	}

	/**
	 * ¿El material de este curso es privado?
	 *
	 * Por defecto es privado cuando el curso se vende y público cuando es gratuito; el curso puede forzar
	 * lo contrario con la opción `_convoca_material_publico`.
	 *
	 * @param int $course_id Curso.
	 * @return bool
	 */
	public static function privado( int $course_id ): bool {
		if ( $course_id <= 0 ) {
			return true;
		}

		$opcion = (string) get_post_meta( $course_id, self::META_PUBLICO, true );
		if ( '1' === $opcion ) {
			return false;
		}
		if ( '0' === $opcion ) {
			return true;
		}

		$precio = Pricing::for_user( $course_id, 0 );

		return (float) $precio['precio'] > 0;
	}

	/**
	 * URL del material de una lección.
	 *
	 * @param int $attachment_id Adjunto.
	 * @param int $lesson_id     Lección.
	 * @return string
	 */
	public static function url( int $attachment_id, int $lesson_id ): string {
		if ( $attachment_id <= 0 ) {
			return '';
		}

		return home_url( user_trailingslashit( 'convoca-material/' . $attachment_id . '/' . $lesson_id ) );
	}

	/**
	 * Sirve el fichero si hay permiso.
	 *
	 * @return void
	 */
	public static function maybe_serve(): void {
		$adjunto = (int) get_query_var( 'convoca_material_adjunto' );

		if ( $adjunto <= 0 ) {
			return;
		}

		$leccion = (int) get_query_var( 'convoca_material_leccion' );

		// El adjunto tiene que ser EL de la lección, y la lección estar publicada.
		// Sin esta comprobación cualquier ID de la biblioteca se servía usando una
		// lección de un curso gratuito como llave (IDOR de material).
		$adjunto_de_la_leccion = $leccion > 0 ? CPT_Leccion::get_int( $leccion, 'adjunto_id' ) : 0;

		if ( $leccion <= 0 || $adjunto !== $adjunto_de_la_leccion || 'publish' !== get_post_status( $leccion ) ) {
			status_header( 404 );
			wp_die(
				esc_html__( 'El material no corresponde a esa lección.', 'convoca-courses' ),
				esc_html__( 'No encontrado', 'convoca-courses' ),
				array( 'response' => 404 )
			);
		}

		$curso = Hierarchy::course_of_lesson( $leccion );

		if ( self::privado( $curso ) && ! Access::can_view_lesson( get_current_user_id(), $leccion ) ) {
			status_header( 403 );
			wp_die(
				esc_html__( 'Este material es para el alumnado matriculado.', 'convoca-courses' ),
				esc_html__( 'Acceso restringido', 'convoca-courses' ),
				array( 'response' => 403 )
			);
		}

		$ruta = get_attached_file( $adjunto );
		if ( ! is_string( $ruta ) || '' === $ruta || ! file_exists( $ruta ) ) {
			status_header( 404 );
			wp_die(
				esc_html__( 'El fichero no está disponible.', 'convoca-courses' ),
				esc_html__( 'No encontrado', 'convoca-courses' ),
				array( 'response' => 404 )
			);
		}

		nocache_headers();
		header( 'Content-Type: ' . (string) get_post_mime_type( $adjunto ) );
		header( 'Content-Length: ' . (string) filesize( $ruta ) );
		header( 'Content-Disposition: attachment; filename="' . basename( $ruta ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- servimos el fichero protegido.
		readfile( $ruta );
		exit;
	}

	/**
	 * Mueve un adjunto a la carpeta privada, de forma idempotente.
	 *
	 * @param int $attachment_id Adjunto.
	 * @return bool
	 */
	public static function mover_a_privado( int $attachment_id ): bool {
		$ruta = get_attached_file( $attachment_id );

		if ( ! is_string( $ruta ) || '' === $ruta || ! file_exists( $ruta ) ) {
			return false;
		}

		$subidas = wp_get_upload_dir();
		$destino = trailingslashit( $subidas['basedir'] ) . self::CARPETA;
		$nombre  = basename( $ruta );

		if ( dirname( $ruta ) === $destino ) {
			return true;
		}

		if ( ! wp_mkdir_p( $destino ) ) {
			return false;
		}

		$nuevo = trailingslashit( $destino ) . $nombre;
		if ( file_exists( $nuevo ) ) {
			$nuevo = trailingslashit( $destino ) . wp_unique_filename( $destino, $nombre );
		}

		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- mover dentro de uploads.
		if ( ! @rename( $ruta, $nuevo ) ) {
			return false;
		}

		update_attached_file( $attachment_id, $nuevo );

		return true;
	}
}

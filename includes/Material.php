<?php
/**
 * Material de las lecciones: servido solo a quien tiene acceso.
 *
 * Los adjuntos no se enlazan por la URL de `uploads/`: se sirven por un endpoint que comprueba la matrícula
 * en cada petición. Para que la URL directa tampoco valga, el fichero se mueve a una carpeta privada
 * (`uploads/convoca-privado/`) que se protege con `.htaccess` (Apache) y con la regla que trae
 * `servidor/nginx-convoca-courses.conf` (nginx). La protección no depende de una sola capa: el endpoint
 * comprueba el permiso aunque el servidor web esté mal configurado.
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
	 * Opción con el estado de la migración de adjuntos existentes.
	 */
	public const MIGRACION_OPTION = 'convoca_courses_material_migracion';

	/**
	 * Lecciones que se revisan por pasada automática.
	 */
	public const LOTE = 100;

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
		// Una actualización no vuelve a guardar las lecciones antiguas: la migración se ejecuta
		// sola, por lotes, hasta terminarla (auditoría 2026-12, H-012).
		add_action( 'init', array( __CLASS__, 'maybe_migrar' ), 20 );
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
	 * cuántos ficheros movió. La actualización la ejecuta sola `maybe_migrar()`.
	 *
	 * @param int $limit Máximo de lecciones por pasada.
	 * @return int
	 */
	public static function migrar_privados( int $limit = 500 ): int {
		$limit   = max( 1, $limit );
		$movidos = 0;
		$offset  = 0;

		do {
			$lote     = self::procesar_lote( $offset, $limit );
			$movidos += (int) $lote['movidos'];
			$offset  += (int) $lote['procesados'];
		} while ( (int) $lote['procesados'] === $limit );

		return $movidos;
	}

	/**
	 * Ejecuta la migración automática de adjuntos por lotes.
	 *
	 * Guarda la versión del plugin, el desplazamiento del lote y si ya terminó, para que una
	 * actualización con muchos ficheros no bloquee la primera petición ni se repita en cada una.
	 *
	 * @return void
	 */
	public static function maybe_migrar(): void {
		if ( ! self::migracion_necesaria() ) {
			return;
		}

		$version = self::version();
		$estado  = get_option( self::MIGRACION_OPTION, array() );
		$estado  = is_array( $estado ) ? $estado : array();

		if ( (string) ( $estado['version'] ?? '' ) !== $version ) {
			$estado = array(
				'version'  => $version,
				'hecho'    => false,
				'offset'   => 0,
				'movidos'  => 0,
				'fallidos' => 0,
			);
		}

		$offset = max( 0, (int) ( $estado['offset'] ?? 0 ) );
		$lote   = self::procesar_lote( $offset, self::LOTE );

		$estado['offset']   = $offset + (int) $lote['procesados'];
		$estado['movidos']  = (int) ( $estado['movidos'] ?? 0 ) + (int) $lote['movidos'];
		$estado['fallidos'] = (int) ( $estado['fallidos'] ?? 0 ) + (int) $lote['fallidos'];
		$estado['hecho']    = (int) $lote['procesados'] < self::LOTE;

		if ( $estado['hecho'] ) {
			$estado['offset'] = 0;
		}

		update_option( self::MIGRACION_OPTION, $estado, false );
	}

	/**
	 * ¿Queda migración pendiente para esta versión del plugin?
	 *
	 * @return bool
	 */
	public static function migracion_pendiente(): bool {
		$estado = get_option( self::MIGRACION_OPTION, array() );
		$estado = is_array( $estado ) ? $estado : array();

		if ( (string) ( $estado['version'] ?? '' ) !== self::version() || empty( $estado['hecho'] ) ) {
			return true;
		}

		return (int) ( $estado['fallidos'] ?? 0 ) > 0;
	}

	/**
	 * Versión que identifica la migración hecha.
	 *
	 * @return string
	 */
	private static function version(): string {
		return defined( 'CONVOCA_COURSES_VERSION' ) ? (string) CONVOCA_COURSES_VERSION : '1';
	}

	/**
	 * ¿Falta ejecutar la migración de esta versión?
	 *
	 * @return bool
	 */
	private static function migracion_necesaria(): bool {
		$estado = get_option( self::MIGRACION_OPTION, array() );
		$estado = is_array( $estado ) ? $estado : array();

		return (string) ( $estado['version'] ?? '' ) !== self::version() || empty( $estado['hecho'] );
	}

	/**
	 * Procesa un lote de lecciones y mueve los adjuntos de cursos de pago.
	 *
	 * @param int $offset Desde qué lección empieza el lote.
	 * @param int $limit  Cuántas lecciones revisa.
	 * @return array{procesados: int, movidos: int, fallidos: int}
	 */
	private static function procesar_lote( int $offset, int $limit ): array {
		$lecciones = get_posts(
			array(
				'post_type'      => CPT_Leccion::TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => max( 1, $limit ),
				'offset'         => max( 0, $offset ),
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);

		$movidos  = 0;
		$fallidos = 0;

		foreach ( (array) $lecciones as $leccion_id ) {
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
			} else {
				++$fallidos;
			}
		}

		return array(
			'procesados' => count( (array) $lecciones ),
			'movidos'    => $movidos,
			'fallidos'   => $fallidos,
		);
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
	 * Carpeta privada dentro de uploads, creando subcarpeta y protección si hace falta.
	 *
	 * @param string $subcarpeta Subcarpeta relativa (por ejemplo `informes`).
	 * @return string Ruta absoluta; vacía si no se puede crear.
	 */
	public static function directorio_privado( string $subcarpeta = '' ): string {
		$subidas = wp_get_upload_dir();
		// `trim()` deja el valor fuera de `non-empty-string`: la comprobación de vacío sigue
		// teniendo sentido si uploads no está configurado y los stubs nuevos de WordPress lo saben.
		$basedir = trim( (string) $subidas['basedir'] );

		if ( '' === $basedir ) {
			return '';
		}

		$base = trailingslashit( $basedir ) . self::CARPETA;
		$dir  = '' !== $subcarpeta ? trailingslashit( $base ) . trim( $subcarpeta, '/\\' ) : $base;

		if ( ! wp_mkdir_p( $dir ) ) {
			return '';
		}

		self::proteger_carpeta( $base );

		return $dir;
	}

	/**
	 * Deja `.htaccess` en la carpeta privada para denegar el acceso directo en Apache.
	 *
	 * Es defensa en profundidad: nginx no lee `.htaccess`, así que el paquete incluye además la regla
	 * de `servidor/nginx-convoca-courses.conf` y los endpoints comprueban el permiso igualmente.
	 *
	 * @param string $base Carpeta privada.
	 * @return void
	 */
	private static function proteger_carpeta( string $base ): void {
		$htaccess = trailingslashit( $base ) . '.htaccess';

		if ( file_exists( $htaccess ) ) {
			return;
		}

		$reglas = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
			. "<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- fichero de protección local.
		file_put_contents( $htaccess, $reglas );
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

		$destino = self::directorio_privado();
		if ( '' === $destino ) {
			return false;
		}

		$nombre = basename( $ruta );

		if ( dirname( $ruta ) === $destino ) {
			return true;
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

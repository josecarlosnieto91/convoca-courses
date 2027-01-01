<?php
/**
 * Ciclo de vida: tablas propias, capabilities y reescrituras.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Instalador del módulo.
 */
class Installer {

	/**
	 * Opción con la versión de esquema ya aplicada.
	 */
	public const DB_OPTION = 'convoca_courses_db_version';

	/**
	 * Ganchos de cron que programa el módulo.
	 *
	 * Lista única para la desactivación. `uninstall.php` no carga el plugin y repite los tres nombres;
	 * la prueba de desinstalación comprueba que no se le olvide ninguno (courses#106).
	 */
	public const CRON_HOOKS = array(
		'convoca_courses_access_log_purge',
		'convoca_courses_purgar_pruebas',
		'convoca_courses_reminders',
	);

	/**
	 * Opción que decide si al desinstalar se conservan los datos.
	 */
	public const KEEP_DATA_OPTION = 'convoca_courses_keep_data';

	/**
	 * Opción que marca que ya se decidió el desbloqueo secuencial de los cursos antiguos.
	 */
	public const SEQ_MIGRATED_OPTION = 'convoca_courses_seq_migrated';

	/**
	 * Opción con la versión del plugin que repartió las capabilities.
	 */
	public const CAPS_OPTION = 'convoca_courses_caps_version';

	/**
	 * Versión en la que se aseguraron las páginas del área de alumnado.
	 */
	public const PAGINAS_OPTION = 'convoca_courses_paginas_version';

	/**
	 * Nombre de la tabla de progreso (sin prefijo).
	 */
	public const PROGRESS_TABLE = 'convoca_course_progress';

	/**
	 * Tabla de identidades del alumnado.
	 */
	public const IDENTIDADES_TABLE = 'convoca_identidades';

	/**
	 * Banco de preguntas (sin prefijo).
	 */
	public const QUESTIONS_TABLE = 'convoca_course_questions';

	/**
	 * Intentos de examen (sin prefijo).
	 */
	public const ATTEMPTS_TABLE = 'convoca_course_attempts';

	/**
	 * Respuestas de un intento (sin prefijo).
	 */
	public const ANSWERS_TABLE = 'convoca_course_answers';

	/**
	 * Entregas de tareas (sin prefijo).
	 */
	public const SUBMISSIONS_TABLE = 'convoca_course_submissions';

	/**
	 * Prueba del consentimiento del artículo 103.m, aparte de la matrícula y con su propio plazo.
	 */
	public const PRUEBAS_TABLE = 'convoca_consent_pruebas';

	/**
	 * Registro de certificados emitidos: la validación no puede depender de que la matrícula siga viva.
	 */
	public const CERTIFICADOS_TABLE = 'convoca_certificados';

	/**
	 * Registro inalterable de conexiones y actividad.
	 */
	public const ACCESS_LOG_TABLE = 'convoca_course_access_log';

	/**
	 * Estado SCORM por lección y persona.
	 */
	public const SCORM_STATE_TABLE = 'convoca_course_scorm_state';

	/**
	 * Respuestas de la encuesta de calidad.
	 */
	public const SURVEYS_TABLE = 'convoca_course_surveys';

	/**
	 * Activación: crea tablas, capabilities y reescribe reglas.
	 *
	 * @return void
	 */
	public static function activate(): void {
		self::create_tables();
		self::add_capabilities();

		// Los tipos de contenido tienen que existir ANTES de reescribir las reglas: si no, el flush
		// de la activación se guarda sin las URLs de /cursos/ y el archivo del curso da 404 hasta que
		// alguien vuelve a guardar los enlaces permanentes.
		Plugin::instance()->register_types();

		Verification::register_rewrite();
		flush_rewrite_rules();

		// Sin esta página, quien recibe un enlace caducado no tiene dónde pedir otro (courses#31).
		Identidad_Acceso::asegurar_pagina();

		// Y la de «mis cursos», que es a donde lleva el enlace del estado con sesión (courses#100).
		Mis_Cursos::asegurar_pagina();

		Access_Log::schedule();

		update_option( self::DB_OPTION, CONVOCA_COURSES_DB_VERSION, false );
	}

	/**
	 * Desactivación: se quitan los cron del módulo y se limpian las reglas de reescritura. Los datos
	 * se quedan.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		self::unschedule_crons();
		flush_rewrite_rules();
	}

	/**
	 * Desprograma todos los cron del módulo (courses#106).
	 *
	 * @return void
	 */
	public static function unschedule_crons(): void {
		foreach ( self::CRON_HOOKS as $gancho ) {
			wp_clear_scheduled_hook( $gancho );
		}
	}

	/**
	 * Definición del esquema, sin tocar la base de datos.
	 *
	 * Es el único sitio donde vive el SQL: así se puede comprobar en una prueba unitaria qué tablas,
	 * columnas e índices se esperan, sin necesitar WordPress ni MySQL.
	 *
	 * `dbDelta` es quisquilloso: quiere dos espacios tras `PRIMARY KEY`, una definición por línea y
	 * nada de `IF NOT EXISTS`. Cualquier cambio aquí se mide contra una base de datos real.
	 *
	 * @param string $prefix  Prefijo de las tablas del sitio.
	 * @param string $collate Juego de caracteres y colación (de `$wpdb->get_charset_collate()`).
	 * @return array<string, string> Sentencias `CREATE TABLE` indexadas por nombre de tabla sin prefijo.
	 */
	public static function schema( string $prefix, string $collate ): array {
		$sql = array();

		$sql[ self::PROGRESS_TABLE ] = "CREATE TABLE {$prefix}" . self::PROGRESS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			course_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			identidad_id bigint(20) unsigned NOT NULL DEFAULT 0,
			lesson_id bigint(20) unsigned NOT NULL,
			completed_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY quien_lesson (user_id,identidad_id,lesson_id),
			KEY course_user (course_id,user_id),
			KEY course_identidad (course_id,identidad_id)
		) {$collate};";

		$sql[ self::IDENTIDADES_TABLE ] = "CREATE TABLE {$prefix}" . self::IDENTIDADES_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			nombre varchar(190) NOT NULL DEFAULT '',
			creado datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			verificado datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			token_hash char(64) NOT NULL DEFAULT '',
			token_expira datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			codigo_hash char(64) NOT NULL DEFAULT '',
			codigo_expira datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			wp_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
		) {$collate};";

		$sql[ self::QUESTIONS_TABLE ] = "CREATE TABLE {$prefix}" . self::QUESTIONS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			course_id bigint(20) unsigned NOT NULL,
			exam_id bigint(20) unsigned NOT NULL DEFAULT 0,
			tipo varchar(20) NOT NULL DEFAULT 'unica',
			enunciado longtext NOT NULL,
			opciones longtext NOT NULL,
			correctas longtext NOT NULL,
			puntos decimal(6,2) NOT NULL DEFAULT 1.00,
			explicacion longtext NOT NULL,
			orden int(11) NOT NULL DEFAULT 0,
			creado_en datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY course_exam (course_id,exam_id),
			KEY exam (exam_id)
		) {$collate};";

		$sql[ self::ATTEMPTS_TABLE ] = "CREATE TABLE {$prefix}" . self::ATTEMPTS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			exam_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			identidad_id bigint(20) unsigned NOT NULL DEFAULT 0,
			enrollment_id bigint(20) unsigned NOT NULL DEFAULT 0,
			intento int(11) unsigned NOT NULL DEFAULT 1,
			preguntas longtext NOT NULL,
			iniciado_en datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			terminado_en datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			puntuacion decimal(5,2) NOT NULL DEFAULT 0.00,
			aprobado tinyint(1) NOT NULL DEFAULT 0,
			estado varchar(20) NOT NULL DEFAULT 'abierto',
			PRIMARY KEY  (id),
			UNIQUE KEY intento_identidad (exam_id,user_id,identidad_id,intento),
			KEY course_user (course_id,user_id),
			KEY course_identidad (course_id,identidad_id)
		) {$collate};";

		$sql[ self::ANSWERS_TABLE ] = "CREATE TABLE {$prefix}" . self::ANSWERS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			attempt_id bigint(20) unsigned NOT NULL,
			question_id bigint(20) unsigned NOT NULL,
			respuesta longtext NOT NULL,
			acertada tinyint(1) NOT NULL DEFAULT 0,
			puntos_obtenidos decimal(6,2) NOT NULL DEFAULT 0.00,
			respondida_en datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY intento_pregunta (attempt_id,question_id)
		) {$collate};";

		$sql[ self::SUBMISSIONS_TABLE ] = "CREATE TABLE {$prefix}" . self::SUBMISSIONS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			identidad_id bigint(20) unsigned NOT NULL DEFAULT 0,
			enrollment_id bigint(20) unsigned NOT NULL DEFAULT 0,
			contenido longtext NOT NULL,
			adjunto_id bigint(20) unsigned NOT NULL DEFAULT 0,
			entregada_en datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			estado varchar(20) NOT NULL DEFAULT 'entregada',
			nota decimal(5,2) NOT NULL DEFAULT 0.00,
			comentario longtext NOT NULL,
			corregida_por bigint(20) unsigned NOT NULL DEFAULT 0,
			corregida_en datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY tarea_persona (task_id,user_id,identidad_id),
			KEY course_user (course_id,user_id),
			KEY course_identidad (course_id,identidad_id)
		) {$collate};";

		$sql[ self::PRUEBAS_TABLE ] = "CREATE TABLE {$prefix}" . self::PRUEBAS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			matricula_id bigint(20) unsigned NOT NULL DEFAULT 0,
			curso_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email varchar(190) NOT NULL DEFAULT '',
			consentimiento_texto longtext NOT NULL,
			renuncia_texto longtext NOT NULL,
			huella char(64) NOT NULL DEFAULT '',
			fecha_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			ip varchar(45) NOT NULL DEFAULT '',
			agente varchar(255) NOT NULL DEFAULT '',
			ambito varchar(40) NOT NULL DEFAULT '',
			version varchar(20) NOT NULL DEFAULT '',
			confirmacion_enviada datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			conservar_hasta date NOT NULL DEFAULT '0000-00-00',
			PRIMARY KEY  (id),
			KEY matricula (matricula_id),
			KEY email (email),
			KEY conservar_hasta (conservar_hasta)
		) {$collate};";

		$sql[ self::CERTIFICADOS_TABLE ] = "CREATE TABLE {$prefix}" . self::CERTIFICADOS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			codigo varchar(64) NOT NULL,
			curso_id bigint(20) unsigned NOT NULL DEFAULT 0,
			curso_titulo varchar(255) NOT NULL DEFAULT '',
			persona varchar(190) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			nota decimal(5,2) NOT NULL DEFAULT 0.00,
			fecha date NOT NULL DEFAULT '0000-00-00',
			emitido_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY codigo (codigo)
		) {$collate};";

		$sql[ self::ACCESS_LOG_TABLE ] = "CREATE TABLE {$prefix}" . self::ACCESS_LOG_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			event varchar(40) NOT NULL DEFAULT '',
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			identidad_id bigint(20) unsigned NOT NULL DEFAULT 0,
			course_id bigint(20) unsigned NOT NULL DEFAULT 0,
			lesson_id bigint(20) unsigned NOT NULL DEFAULT 0,
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			ip varchar(45) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			session_id char(64) NOT NULL DEFAULT '',
			duration int(11) unsigned NOT NULL DEFAULT 0,
			data longtext NOT NULL,
			prev_hash char(64) NOT NULL DEFAULT '',
			hash char(64) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY course_created (course_id,created_utc),
			KEY user_created (user_id,created_utc),
			KEY identidad_created (identidad_id,created_utc),
			KEY event_created (event,created_utc)
		) {$collate};";

		$sql[ self::SCORM_STATE_TABLE ] = "CREATE TABLE {$prefix}" . self::SCORM_STATE_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			lesson_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			identidad_id bigint(20) unsigned NOT NULL DEFAULT 0,
			lesson_status varchar(40) NOT NULL DEFAULT '',
			score_raw decimal(8,2) NOT NULL DEFAULT 0.00,
			score_max decimal(8,2) NOT NULL DEFAULT 0.00,
			score_min decimal(8,2) NOT NULL DEFAULT 0.00,
			session_time varchar(40) NOT NULL DEFAULT '',
			suspend_data longtext NOT NULL,
			location varchar(255) NOT NULL DEFAULT '',
			updated_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY leccion_persona (lesson_id,user_id,identidad_id),
			KEY course_user (course_id,user_id),
			KEY course_identidad (course_id,identidad_id)
		) {$collate};";

		$sql[ self::SURVEYS_TABLE ] = "CREATE TABLE {$prefix}" . self::SURVEYS_TABLE . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			course_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			identidad_id bigint(20) unsigned NOT NULL DEFAULT 0,
			answers longtext NOT NULL,
			comentario text NOT NULL,
			created_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_utc datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY curso_persona (course_id,user_id,identidad_id),
			KEY course_created (course_id,created_utc)
		) {$collate};";

		return $sql;
	}

	/**
	 * Sustituye los índices únicos que impedían tener varias identidades.
	 *
	 * `dbDelta` añade columnas pero no cambia índices existentes. Sin este paso, todas las identidades
	 * comparten `user_id = 0` y la segunda no puede completar la misma lección ni repetir un examen.
	 *
	 * @return void
	 */
	public static function migrar_indices_identidad(): void {
		global $wpdb;

		$cambios = array(
			$wpdb->prefix . self::PROGRESS_TABLE    => array(
				'viejo'    => 'user_lesson',
				'nuevo'    => 'quien_lesson',
				'columnas' => '(user_id,identidad_id,lesson_id)',
			),
			$wpdb->prefix . self::ATTEMPTS_TABLE    => array(
				'viejo'    => 'intento',
				'nuevo'    => 'intento_identidad',
				'columnas' => '(exam_id,user_id,identidad_id,intento)',
			),
			$wpdb->prefix . self::SUBMISSIONS_TABLE => array(
				// Sin esto, todas las identidades comparten (task_id, user_id = 0) y solo la primera
				// puede entregar cada tarea (courses#53).
				'viejo'    => 'tarea_alumno',
				'nuevo'    => 'tarea_persona',
				'columnas' => '(task_id,user_id,identidad_id)',
			),
		);

		foreach ( $cambios as $tabla => $cambio ) {
			$indices = $wpdb->get_results( 'SHOW INDEX FROM ' . $tabla, 'ARRAY_A' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- esquema propio.

			if ( ! is_array( $indices ) ) {
				continue;
			}

			$nombres = array();
			foreach ( $indices as $indice ) {
				$nombres[ (string) $indice['Key_name'] ] = true;
			}

			// El índice viejo se borra SIEMPRE que exista, aunque el nuevo ya esté: `dbDelta` crea el nuevo
			// antes de llegar aquí, y dejar los dos deja en pie el índice que choca con `user_id = 0`.
			if ( isset( $nombres[ $cambio['viejo'] ] ) ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- migración propia de la tabla del plugin.
				$wpdb->query( 'ALTER TABLE ' . $tabla . ' DROP INDEX ' . $cambio['viejo'] );
			}

			if ( ! isset( $nombres[ $cambio['nuevo'] ] ) ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- migración propia de la tabla del plugin.
				$wpdb->query( 'ALTER TABLE ' . $tabla . ' ADD UNIQUE KEY ' . $cambio['nuevo'] . ' ' . $cambio['columnas'] );
			}
		}
	}

	/**
	 * Crea o actualiza las tablas propias con dbDelta.
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		foreach ( self::schema( $wpdb->prefix, $wpdb->get_charset_collate() ) as $statement ) {
			dbDelta( $statement );
		}
	}

	/**
	 * ¿Hay que aplicar el esquema?
	 *
	 * Función pura para poder probarla sin WordPress: la migración se dispara cuando la versión
	 * guardada no es la del código, y también cuando no hay versión guardada (instalación nueva).
	 *
	 * @param string $installed Versión de esquema guardada en opciones ('' si no hay).
	 * @param string $code      Versión de esquema que espera el código.
	 * @return bool
	 */
	public static function needs_upgrade( string $installed, string $code ): bool {
		return $installed !== $code;
	}

	/**
	 * Aplica el esquema si la versión guardada no coincide con la del código.
	 *
	 * @return void
	 */
	public static function maybe_upgrade(): void {
		$installed = (string) get_option( self::DB_OPTION, '' );

		if ( ! self::needs_upgrade( $installed, CONVOCA_COURSES_DB_VERSION ) ) {
			return;
		}

		self::create_tables();
		self::migrar_indices_identidad();
		self::migrate_sequential_default();

		// Las capabilities también se refrescan al actualizar: una instalación que viene de la 0.2.3
		// no tiene `convoca_grade_courses` (la añadió la 0.3.0) y sin esto no hay forma de dar tutor
		// sin tocar la base a mano. Medido en la demo: el administrador no tenía la capability del
		// módulo y el panel funcionaba solo por el respaldo de `manage_options`.
		self::add_capabilities();

		update_option( self::DB_OPTION, CONVOCA_COURSES_DB_VERSION, false );
	}

	/**
	 * Deja el desbloqueo secuencial como estaba en los cursos anteriores a la 0.3.0.
	 *
	 * Desde la 0.3.0 un curso nuevo nace secuencial (`CPT_Curso::is_sequential()` devuelve `true` por
	 * defecto). Aplicar eso a los cursos que ya están en marcha encerraría al alumnado a mitad de
	 * temario, así que aquí se les escribe un `0` explícito la primera vez y se marca la opción: a
	 * partir de ahí, cambiarlo es una decisión de quien administra, no un efecto de la actualización.
	 *
	 * @return void
	 */
	public static function migrate_sequential_default(): void {
		if ( '1' === (string) get_option( self::SEQ_MIGRATED_OPTION, '' ) ) {
			return;
		}

		$clave  = CPT_Base::META_PREFIX . 'desbloqueo_secuencial';
		$cursos = get_posts(
			array(
				'post_type'   => CPT_Curso::TYPE,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- se ejecuta una sola vez, en la migración.
					array(
						'key'     => $clave,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		foreach ( $cursos as $curso_id ) {
			update_post_meta( (int) $curso_id, $clave, '0' );
		}

		update_option( self::SEQ_MIGRATED_OPTION, '1', false );
	}

	/**
	 * Crea, si faltan, las páginas del área de alumnado.
	 *
	 * Va en `init` y no en el arranque: `wp_insert_post()` necesita WordPress cargado y en
	 * `plugins_loaded` todavía no lo está (en el arnés de integración reventaba el bootstrap). Se
	 * ejecuta una vez por versión: una ACTUALIZACIÓN no pasa por `activate()`, y sin esto un sitio ya
	 * instalado se quedaba sin `/mis-cursos/` y el enlace del estado volvía al archivo (courses#102).
	 *
	 * @return void
	 */
	public static function asegurar_paginas(): void {
		$hecho = (string) get_option( self::PAGINAS_OPTION, '' );

		if ( CONVOCA_COURSES_VERSION === $hecho ) {
			return;
		}

		Identidad_Acceso::asegurar_pagina();
		Mis_Cursos::asegurar_pagina();

		update_option( self::PAGINAS_OPTION, CONVOCA_COURSES_VERSION, false );
	}

	/**
	 * Reparte las capabilities cuando cambia la versión del plugin.
	 *
	 * No basta con hacerlo en la activación ni con la versión de esquema: una instalación que actualiza
	 * de la 0.2.3 a la 0.3.x no vuelve a activarse, así que una capability nueva (`convoca_grade_courses`)
	 * no llegaba nunca a los roles. Medido en la demo el 22-10-2026.
	 *
	 * @return void
	 */
	public static function maybe_upgrade_capabilities(): void {
		$repartida = (string) get_option( self::CAPS_OPTION, '' );

		if ( CONVOCA_COURSES_VERSION === $repartida ) {
			return;
		}

		self::add_capabilities();
		update_option( self::CAPS_OPTION, CONVOCA_COURSES_VERSION, false );
	}

	/**
	 * Capabilities propias. Se dan al rol administrador y se pueden repartir con un plugin de roles.
	 *
	 * @return void
	 */
	public static function add_capabilities(): void {
		$caps = array(
			'convoca_manage_courses',
			'convoca_enroll_courses',
			'convoca_view_certificates',
			'convoca_grade_courses',
		);

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Retira las capabilities propias.
	 *
	 * @return void
	 */
	public static function remove_capabilities(): void {
		$caps = array(
			'convoca_manage_courses',
			'convoca_enroll_courses',
			'convoca_view_certificates',
			'convoca_grade_courses',
		);

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( $caps as $cap ) {
				$role->remove_cap( $cap );
			}
		}
	}

	/**
	 * Nombre completo de la tabla de progreso.
	 *
	 * @return string
	 */
	public static function progress_table(): string {
		return self::table( self::PROGRESS_TABLE );
	}

	/**
	 * Nombre completo de una tabla del módulo.
	 *
	 * @param string $name Nombre sin prefijo.
	 * @return string
	 */
	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . $name;
	}
}

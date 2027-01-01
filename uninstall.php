<?php
/**
 * Desinstalación: se borra todo salvo que el sitio haya pedido conservar los datos.
 *
 * @package Convoca\Courses
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$convoca_courses_keep = (bool) get_option( 'convoca_courses_keep_data', false );

if ( ! $convoca_courses_keep ) {
	global $wpdb;

	// Entradas del módulo y su meta.
	// Todos los tipos que registra el plugin, no cuatro (courses#89): faltaban los exámenes, las tareas y
	// las convocatorias, y con ellos se quedaban sus metas en la base.
	$convoca_courses_types = array(
		'convoca_curso',
		'convoca_modulo',
		'convoca_leccion',
		'convoca_matricula',
		'convoca_examen',
		'convoca_tarea',
		'convoca_convocatoria',
	);
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- desinstalación: hay que localizar las entradas del módulo antes de borrarlas.
	$convoca_courses_posts = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( " . implode( ', ', array_fill( 0, count( $convoca_courses_types ), '%s' ) ) . ' )',
			$convoca_courses_types
		)
	);

	// phpcs:enable WordPress.DB.DirectDatabaseQuery

	foreach ( (array) $convoca_courses_posts as $convoca_courses_post_id ) {
		wp_delete_post( (int) $convoca_courses_post_id, true );
	}

	// Tablas del módulo, todas menos el registro de accesos (courses#89).
	//
	// `convoca_course_access_log` NO se borra: el producto lo presenta como **prueba** —quién entró, cuándo y
	// a qué lección— y una desinstalación que la tira destruye la evidencia que la asociación puede necesitar
	// para justificar una formación ante un tercero. Se deja, y se documenta en el README.
	$convoca_courses_tables = array(
		'convoca_course_progress',
		'convoca_course_scorm_state',
		'convoca_course_surveys',
		'convoca_course_questions',
		'convoca_course_attempts',
		'convoca_course_answers',
		'convoca_course_submissions',
		'convoca_identidades',
		'convoca_consent_pruebas',
		'convoca_certificados',
		// `convoca_course_access_log` NO va aquí a propósito (#89): es la prueba de accesos que el
		// producto promete conservar. Si algún día se decide borrarla, se cambia la decisión y su
		// prueba (CierresDeAuditoriaTest::test_el_registro_de_accesos_se_conserva), no la lista.
	);

	foreach ( $convoca_courses_tables as $convoca_courses_table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nombre de tabla propio y desinstalación explícita.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$convoca_courses_table}" );
	}

	// Opciones: todas las del módulo, incluidas las que guardan correo, tokens, datos de la entidad,
	// condiciones, firma/logo, embudo, páginas y versiones (H-055).
	$convoca_courses_opciones = array(
		'convoca_courses_db_version',
		'convoca_courses_video',
		'convoca_courses_keep_data',
		'convoca_courses_access_log_retention',
		'convoca_courses_acceso_page',
		'convoca_courses_caps_version',
		'convoca_courses_material_rewrite',
		'convoca_courses_material_migracion',
		'convoca_courses_pagina_mis_cursos',
		'convoca_courses_paginas_version',
		'convoca_courses_rewrite_version',
		'convoca_courses_pending_notices',
		'convoca_courses_reminders_sent',
		'convoca_courses_entidad',
		'convoca_courses_condiciones_texto',
		'convoca_courses_consentimiento_texto',
		'convoca_courses_renuncia_activa',
		'convoca_courses_renuncia_texto',
		'convoca_courses_renuncia_texto_fecha',
		'convoca_courses_plantilla_propia',
		'convoca_courses_certificado_logo',
		'convoca_courses_certificado_firma',
		'convoca_courses_certificado_firma_cargo',
		'convoca_courses_embudo',
		'convoca_courses_desistir_page',
		'convoca_courses_docente_secret',
		'convoca_courses_seq_migrated',
	);

	foreach ( $convoca_courses_opciones as $convoca_courses_opcion ) {
		delete_option( $convoca_courses_opcion );
	}

	// `convoca_courses_access_log_anchor` NO se borra mientras se conserve la tabla de accesos:
	// sin el ancla, la cadena que queda tras una purga no se puede verificar (H-055).
	wp_clear_scheduled_hook( 'convoca_courses_purgar_pruebas' );
	wp_clear_scheduled_hook( 'convoca_courses_access_log_purge' );
	// El de recordatorios se programa solo con la licencia PRO; sin esto quedaba huérfano (courses#106).
	wp_clear_scheduled_hook( 'convoca_courses_reminders' );

	// Transients del módulo (fallos de código, avisos del editor...). `LIKE` cubre los que llevan
	// identificador al final.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- desinstalación explícita.
	$wpdb->query(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_convoca_courses_%' OR option_name LIKE '_transient_timeout_convoca_courses_%'"
	);

	// Semillas de sesión de identidad: una opción por sesión abierta. Sin esto quedaban en la base
	// identificando a personas por su correo (courses#89).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- desinstalación explícita.
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'convoca_identidad_sesion_%'" );

	// Capabilities. `convoca_grade_courses` faltaba: el rol la conservaba tras desinstalar.
	foreach ( array( 'administrator', 'editor', 'author', 'contributor' ) as $convoca_courses_role_name ) {
		$convoca_courses_role = get_role( $convoca_courses_role_name );
		if ( ! $convoca_courses_role ) {
			continue;
		}
		foreach ( array( 'convoca_manage_courses', 'convoca_enroll_courses', 'convoca_view_certificates', 'convoca_grade_courses' ) as $convoca_courses_cap ) {
			$convoca_courses_role->remove_cap( $convoca_courses_cap );
		}
	}
}

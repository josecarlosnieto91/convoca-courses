<?php
/**
 * Arranque del módulo.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Punto único de enganche.
 */
final class Plugin {

	/**
	 * Instancia única.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Devuelve la instancia.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor privado: se usa instance().
	 */
	private function __construct() {}

	/**
	 * Engancha todo lo del módulo.
	 *
	 * @return void
	 */
	public function boot(): void {
		Installer::maybe_upgrade();
		Installer::maybe_upgrade_capabilities();

		// Las páginas del área de alumnado, una vez por versión y con WordPress ya cargado.
		add_action( 'init', array( Installer::class, 'asegurar_paginas' ), 5 );
		add_action( 'init', array( $this, 'register_types' ) );
		// Las capacidades por entrada del módulo necesitan su traducción (ver CPT_Base).
		add_filter( 'map_meta_cap', array( CPT_Base::class, 'bridge_meta_caps' ), 10, 2 );
		add_action( 'init', array( Verification::class, 'register_rewrite' ) );
		add_filter( 'query_vars', array( Verification::class, 'query_vars' ) );
		add_action( 'template_redirect', array( Verification::class, 'maybe_serve' ) );

		Shortcodes::register();
		Handlers::register();

		// Funciones PRO: registro, SCORM, encuesta e informes.
		Access_Log::register();
		SCORM::register();
		Survey::register();
		Reports::register();

		// Aprobar el examen tiene que cerrar el círculo: completar las lecciones pide el certificado
		// antes de que exista nota, y hasta ahora nadie volvía a preguntar después.
		add_action( 'convoca_courses_exam_submitted', array( Certificate::class, 'on_exam_submitted' ), 10, 4 );

		// Enviar una matrícula a la papelera es una baja: se marca cancelada para que no quede un
		// estado incoherente si se restaura (courses#43).
		add_action( 'wp_trash_post', array( Enrollment::class, 'al_papelera' ) );
		add_action( 'untrashed_post', array( Enrollment::class, 'al_restaurar' ) );

		// El recibo del pago lleva el nombre de quien paga: el alumno o su ficha de socio.
		add_filter( 'convoca_gateway_receipt_payer_name', array( Socio::class, 'nombre_pagador' ), 10, 2 );

		// Plantilla propia de la ficha: apagada por defecto, manda el tema.
		Course_Template::register();

		// Datos estructurados: el curso como `Course`, para que el buscador lo entienda.
		Course_SEO::register();

		// Desistimiento sin cuenta, por enlace firmado.
		Desistimiento::register();

		// Acceso del alumnado con identidad propia (sin usuario de WordPress).
		Identidad_Acceso::register();
		Matricula_Identidad::register();
		// La prueba del consentimiento se conserva cinco años en su propia tabla y se purga sola.
		Prueba_Consentimiento::register();
		Assets::register();

		$fields = new Admin_Fields();
		$fields->register();

		$columns = new Admin_Columns();
		$columns->register();

		$exam_admin = new Admin_Examen();
		$exam_admin->register();

		$entregas = new Admin_Entregas();
		$entregas->register();

		Reminders::register();
		Lesson_Links::register();
		Material::register();
		Cursos_Para_Socio::init();
		Mis_Cursos::init();

		if ( is_admin() ) {
			Settings::register();
			Admin_Embudo::register();

			( new Admin_SCORM() )->register();
			( new Admin_Registro() )->register();
			( new Admin_Informes() )->register();
		}

		// Resultado del cobro: los ganchos que ya dispara Convoca Gateway. Si el gateway no está, no
		// existen y no pasa nada; la matrícula se queda como esté.
		// Los nombres vigentes: los viejos (`convoca_payment_*`) los sigue disparando el gateway por
		// compatibilidad, y escuchar ahí suelta un aviso de hook deprecado en CADA pago. Lo cazó el
		// chequeo diario de contratos de Andromeda (21/10), no el CI de este repo.
		add_action( 'convoca_gateway_payment_completed', array( Course_Payment::class, 'on_payment_completed' ), 10, 4 );
		add_action( 'convoca_gateway_payment_failed', array( Course_Payment::class, 'on_payment_failed' ), 10, 2 );

		add_action( 'before_delete_post', array( $this, 'cleanup_on_delete' ) );
	}

	/**
	 * Registra los tipos de contenido del módulo.
	 *
	 * @return void
	 */
	public function register_types(): void {
		CPT_Curso::register();
		CPT_Modulo::register();
		CPT_Leccion::register();
		CPT_Matricula::register();
		CPT_Examen::register();
		CPT_Tarea::register();
		Cohorts::register();
		REST_Proteccion::register();
	}

	/**
	 * Limpia los datos dependientes al borrar definitivamente un contenido del módulo.
	 *
	 * @param int $post_id Identificador del post borrado.
	 * @return void
	 */
	public function cleanup_on_delete( int $post_id ): void {
		$type = get_post_type( $post_id );

		if ( CPT_Leccion::TYPE === $type ) {
			Progress::delete_for_lesson( $post_id );
			return;
		}

		if ( CPT_Curso::TYPE === $type ) {
			Progress::delete_for_course( $post_id );
			return;
		}

		if ( CPT_Examen::TYPE === $type ) {
			Questions::delete_for_exam( $post_id );
			Attempts::delete_for_exam( $post_id );
			return;
		}

		if ( CPT_Tarea::TYPE === $type ) {
			Task::delete_for_task( $post_id );
		}
	}
}

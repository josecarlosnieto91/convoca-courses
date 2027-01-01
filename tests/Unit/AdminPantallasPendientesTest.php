<?php
/**
 * Pantallas y plantillas del panel que quedaron pendientes en el banco (courses#121–#133).
 *
 * Cubre: accesibilidad del editor de examen (#121), campos de la tarea (#122), matrícula manual
 * oculta con caja de lectura (#123), ajustes con etiquetas y selector de medios (#124), columnas y
 * filtros de lecciones y matrículas (#125), entregas con etiquetas y vacíos (#130), pie en la
 * verificación pública (#131), avisos PRO con enlace a la licencia (#132) y etiquetas de menú
 * coherentes con los H1 y secciones de ajustes (#133).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Admin_Columns;
use Convoca\Courses\Admin_Fields;
use Convoca\Courses\Admin_Informes;
use Convoca\Courses\Admin_Registro;
use Convoca\Courses\Admin_SCORM;
use Convoca\Courses\CPT_Base;
use Convoca\Courses\CPT_Curso;
use Convoca\Courses\CPT_Leccion;
use Convoca\Courses\CPT_Matricula;
use Convoca\Courses\CPT_Modulo;
use Convoca\Courses\CPT_Tarea;
use Convoca\Courses\Certificate;
use Convoca\Courses\Identidad;
use Convoca\Courses\Settings;
use PHPUnit\Framework\TestCase;

/**
 * Pantallas pendientes del panel.
 */
final class AdminPantallasPendientesTest extends TestCase {

	/**
	 * Estado previo de los dobles.
	 *
	 * @var array<string, mixed>
	 */
	private array $previo = array();

	/**
	 * Prepara el arnés.
	 */
	protected function setUp(): void {
		$this->previo = array(
			'meta'     => $GLOBALS['convoca_test_meta'] ?? array(),
			'tipos'    => $GLOBALS['convoca_test_post_types'] ?? array(),
			'cpts'     => $GLOBALS['convoca_test_cpt_registrados'] ?? array(),
			'titulos'  => $GLOBALS['convoca_courses_titulos'] ?? array(),
			'usuarios' => $GLOBALS['convoca_courses_usuarios'] ?? array(),
			'caps'     => $GLOBALS['convoca_test_caps'] ?? array(),
			'nonce'    => $GLOBALS['convoca_courses_nonce_ok'] ?? null,
			'opciones' => $GLOBALS['convoca_courses_opciones'] ?? array(),
			'filtros'  => $GLOBALS['convoca_courses_filtros'] ?? array(),
			'submenus' => $GLOBALS['convoca_courses_submenus'] ?? array(),
			'guiones'  => $GLOBALS['convoca_courses_guiones'] ?? array(),
			'medios'   => $GLOBALS['convoca_courses_medios'] ?? null,
			'sitio'    => $GLOBALS['convoca_courses_sitio'] ?? null,
			'get'      => $_GET, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- se guarda para restaurarlo en tearDown.
			'post'     => $_POST, // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ídem.
		);

		$GLOBALS['convoca_test_meta']            = array();
		$GLOBALS['convoca_test_post_types']      = array();
		$GLOBALS['convoca_test_cpt_registrados'] = array();
		$GLOBALS['convoca_courses_titulos']      = array();
		$GLOBALS['convoca_courses_usuarios']     = array();
		$GLOBALS['convoca_test_caps']            = array( 'convoca_manage_courses' => true );
		$GLOBALS['convoca_courses_nonce_ok']     = true;
		$GLOBALS['convoca_courses_opciones']     = array();
		$GLOBALS['convoca_courses_filtros']      = array( 'convoca_courses_has_pro' => false );
		$GLOBALS['convoca_courses_submenus']     = array();
		$GLOBALS['convoca_courses_guiones']      = array();
		$GLOBALS['convoca_courses_medios']       = null;
		$GLOBALS['convoca_courses_sitio']        = 'Academia de prueba';
		$_GET                                    = array();
		$_POST                                   = array();
	}

	/**
	 * Restaura los dobles.
	 */
	protected function tearDown(): void {
		$GLOBALS['convoca_test_meta']            = $this->previo['meta'];
		$GLOBALS['convoca_test_post_types']      = $this->previo['tipos'];
		$GLOBALS['convoca_test_cpt_registrados'] = $this->previo['cpts'];
		$GLOBALS['convoca_courses_titulos']      = $this->previo['titulos'];
		$GLOBALS['convoca_courses_usuarios']     = $this->previo['usuarios'];
		$GLOBALS['convoca_test_caps']            = $this->previo['caps'];
		$GLOBALS['convoca_courses_opciones']     = $this->previo['opciones'];
		$GLOBALS['convoca_courses_filtros']      = $this->previo['filtros'];
		$GLOBALS['convoca_courses_submenus']     = $this->previo['submenus'];
		$GLOBALS['convoca_courses_guiones']      = $this->previo['guiones'];
		$GLOBALS['convoca_courses_sitio']        = $this->previo['sitio'];

		if ( null === $this->previo['nonce'] ) {
			unset( $GLOBALS['convoca_courses_nonce_ok'] );
		} else {
			$GLOBALS['convoca_courses_nonce_ok'] = $this->previo['nonce'];
		}
		if ( null === $this->previo['medios'] ) {
			unset( $GLOBALS['convoca_courses_medios'] );
		} else {
			$GLOBALS['convoca_courses_medios'] = $this->previo['medios'];
		}

		$_GET  = $this->previo['get'];
		$_POST = $this->previo['post'];
	}

	/**
	 * Crea un WP_Post mínimo.
	 *
	 * @param string $tipo Tipo.
	 * @param int    $id   Identificador.
	 * @return \WP_Post
	 */
	private function post( string $tipo, int $id = 61 ): \WP_Post {
		$post            = new \WP_Post();
		$post->ID        = $id;
		$post->post_type = $tipo;

		return $post;
	}

	/**
	 * #121: el editor de examen tiene encabezado h3 y casillas/opciones con etiqueta accesible.
	 */
	public function test_editor_de_examen_con_etiquetas_y_h3(): void {
		$html = Certificate::render_template(
			'metabox-preguntas.php',
			array(
				'post_id'       => 955,
				'curso_id'      => 5,
				'preguntas'     => array(),
				'editar'        => null,
				'tipos'         => array( 'unica', 'multiple', 'vf' ),
				'opciones_vf'   => array( 'Verdadero', 'Falso' ),
				'action_url'    => 'https://example.test/wp-admin/admin-post.php',
				'action'        => 'convoca_exam_question',
				'action_delete' => 'convoca_exam_question_delete',
				'nonce'         => 'n',
				'nonce_delete'  => 'nd',
				'aviso'         => '',
				'bank'          => false,
				'bank_export'   => '',
				'bank_action'   => '',
				'bank_nonce'    => '',
			),
			false
		);

		$this->assertStringContainsString( '<h3>Añadir pregunta</h3>', $html );
		$this->assertStringNotContainsString( '<h4>', $html, 'sin h4 bajo el h2 del metabox' );
		$this->assertStringContainsString( 'for="convoca_correcta_0"', $html );
		$this->assertStringContainsString( 'id="convoca_correcta_0"', $html );
		$this->assertStringContainsString( 'Correcta: opción 1', $html );
		$this->assertStringContainsString( 'for="convoca_opcion_0"', $html );
		$this->assertStringContainsString( 'id="convoca_opcion_0"', $html );
	}

	/**
	 * #122: la caja de la tarea pinta y guarda curso, módulo, plazo, peso y adjunto.
	 */
	public function test_tarea_guarda_sus_campos(): void {
		$GLOBALS['convoca_test_post_types'][5]  = CPT_Curso::TYPE;
		$GLOBALS['convoca_test_post_types'][9]  = CPT_Modulo::TYPE;
		$GLOBALS['convoca_test_post_types'][10] = CPT_Modulo::TYPE;
		$GLOBALS['convoca_test_meta'][9]        = array( CPT_Base::META_PREFIX . 'curso_id' => '5' );
		$GLOBALS['convoca_test_meta'][10]       = array( CPT_Base::META_PREFIX . 'curso_id' => '77' );

		$_POST = array(
			Admin_Fields::NONCE => 'bueno',
			'convoca_curso_id'  => '5',
			'convoca_modulo_id' => '9',
			'convoca_plazo'     => '2027-02-15',
			'convoca_peso'      => '25',
			'convoca_adjunto'   => '1',
			'convoca_task_exam' => '0',
		);

		( new Admin_Fields() )->save( 956, $this->post( CPT_Tarea::TYPE, 956 ) );

		$m = $GLOBALS['convoca_test_meta'][956];
		$this->assertSame( '5', (string) $m['_convoca_curso_id'] );
		$this->assertSame( '9', (string) $m['_convoca_modulo_id'] );
		$this->assertSame( '2027-02-15', $m['_convoca_plazo'] );
		$this->assertSame( 25.0, (float) $m['_convoca_peso'] );
		$this->assertSame( '1', $m['_convoca_adjunto'] );

		// Un módulo de otro curso no se acepta.
		$_POST['convoca_modulo_id'] = '10';
		( new Admin_Fields() )->save( 956, $this->post( CPT_Tarea::TYPE, 956 ) );
		$this->assertSame( '0', (string) $GLOBALS['convoca_test_meta'][956]['_convoca_modulo_id'] );
	}

	/**
	 * #122: la caja de la tarea tiene los campos y ya no pide guardar antes de elegir curso.
	 */
	public function test_caja_de_tarea_con_campos(): void {
		$GLOBALS['convoca_test_post_types'][5]   = CPT_Curso::TYPE;
		$GLOBALS['convoca_test_post_types'][956] = CPT_Tarea::TYPE;
		$GLOBALS['convoca_courses_titulos'][5]   = 'Curso con tareas';

		ob_start();
		( new Admin_Fields() )->render_task_box( $this->post( CPT_Tarea::TYPE, 956 ) );
		$html = (string) ob_get_clean();

		foreach ( array( 'convoca_curso_id', 'convoca_modulo_id', 'convoca_plazo', 'convoca_peso', 'convoca_adjunto', 'convoca_task_exam' ) as $campo ) {
			$this->assertStringContainsString( 'name="' . $campo . '"', $html, 'falta el campo ' . $campo );
		}
		$this->assertStringNotContainsString( 'Guarda primero la tarea con su curso para poder elegir examen.', $html );
	}

	/**
	 * #123: «Añadir Matrícula» queda oculto y la caja de edición enseña los datos.
	 */
	public function test_matricula_sin_alta_en_el_panel_y_caja_de_lectura(): void {
		$reflexion = new \ReflectionMethod( CPT_Matricula::class, 'args' );
		$args      = (array) $reflexion->invoke( null );

		$this->assertSame( 'do_not_allow', $args['capabilities']['create_posts'], 'no se crean matrículas huérfanas desde wp-admin' );

		$GLOBALS['convoca_test_post_types'][5]   = CPT_Curso::TYPE;
		$GLOBALS['convoca_courses_titulos'][5]   = 'Curso matriculado';
		$GLOBALS['convoca_courses_usuarios'][29] = (object) array(
			'ID'           => 29,
			'display_name' => 'Alumna de Prueba',
			'user_email'   => 'alumna@example.test',
		);
		$GLOBALS['convoca_test_meta'][196]       = array(
			'_convoca_curso_id'    => '5',
			'_convoca_user_id'     => '29',
			'_convoca_estado'      => 'completada',
			'_convoca_importe'     => '120',
			'_convoca_moneda'      => 'EUR',
			'_convoca_cert_codigo' => 'CC177196KMJQLMLM',
		);

		ob_start();
		( new Admin_Fields() )->render_matricula_box( $this->post( CPT_Matricula::TYPE, 196 ) );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Curso matriculado', $html );
		$this->assertStringContainsString( 'Alumna de Prueba', $html );
		$this->assertStringContainsString( 'Completada', $html );
		$this->assertStringContainsString( 'CC177196KMJQLMLM', $html );
		$this->assertStringContainsString( 'verificar-curso', $html );
	}

	/**
	 * #124 y #133: ajustes con aria-labelledby, selector de logo, secciones y estado PRO.
	 */
	public function test_ajustes_con_etiquetas_y_selector_de_logo(): void {
		$GLOBALS['convoca_test_caps']['convoca_manage_courses'] = true;

		ob_start();
		Settings::render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'aria-labelledby="convoca-condiciones-titulo"', $html );
		$this->assertStringContainsString( 'aria-labelledby="convoca-consentimiento-titulo"', $html );
		$this->assertStringContainsString( 'aria-labelledby="convoca-renuncia-titulo"', $html );
		$this->assertStringContainsString( 'id="convoca-cert-logo-elegir"', $html );
		$this->assertStringContainsString( 'Elegir logo', $html );
		$this->assertStringContainsString( 'Datos del sitio y desinstalación', $html );
		$this->assertStringContainsString( 'Sección no activa sin licencia PRO', $html );
		$this->assertStringContainsString( 'page=convoca-license', $html );

		// Medios solo en la pantalla de ajustes.
		$_GET['page'] = Settings::PAGE;
		Settings::assets();
		$this->assertTrue( (bool) $GLOBALS['convoca_courses_medios'], 'la biblioteca de medios se encola en ajustes' );
		$guiones = (array) $GLOBALS['convoca_courses_guiones'];
		$this->assertNotEmpty( $guiones );
		$this->assertSame( 'convoca-courses-ajustes', $guiones[0]['handle'] );
		$this->assertStringContainsString( 'assets/js/ajustes.js', $guiones[0]['src'] );

		$_GET['page']                      = 'otra-pantalla';
		$GLOBALS['convoca_courses_medios'] = null;
		Settings::assets();
		$this->assertNull( $GLOBALS['convoca_courses_medios'] ?? null );
	}

	/**
	 * #125: columnas legibles y filtro por curso en lecciones y matrículas.
	 */
	public function test_columnas_legibles_y_filtro_por_curso(): void {
		$GLOBALS['convoca_test_post_types'][5]                 = CPT_Curso::TYPE;
		$GLOBALS['convoca_test_post_types'][9]                 = CPT_Modulo::TYPE;
		$GLOBALS['convoca_test_post_types'][80]                = CPT_Leccion::TYPE;
		$GLOBALS['convoca_courses_titulos'][5]                 = 'Curso de prueba';
		$GLOBALS['convoca_courses_titulos'][9]                 = 'Módulo 1';
		$GLOBALS['convoca_test_titulos'][5]                    = 'Curso de prueba';
		$GLOBALS['convoca_test_titulos'][9]                    = 'Módulo 1';
		$GLOBALS['convoca_test_meta'][9]                       = array( CPT_Base::META_PREFIX . 'curso_id' => '5' );
		$GLOBALS['convoca_test_meta'][80]                      = array(
			'_convoca_tipo'      => 'pdf',
			'_convoca_modulo_id' => '9',
		);
		$GLOBALS['convoca_courses_usuarios'][29]               = (object) array(
			'ID'           => 29,
			'display_name' => 'Alumna de Prueba',
			'user_email'   => 'alumna@example.test',
		);
		$GLOBALS['convoca_test_meta'][196]                     = array(
			'_convoca_curso_id'    => '5',
			'_convoca_user_id'     => '29',
			'_convoca_estado'      => 'activa',
			'_convoca_pago'        => 'gateway',
			'_convoca_pago_id'     => '308',
			'_convoca_cert_codigo' => 'CC177196KMJQLMLM',
		);
		$GLOBALS['convoca_test_cpt_registrados']               = array( 'pago' );
		$GLOBALS['convoca_test_caps']['convoca_view_payments'] = true;

		$columnas = new Admin_Columns();

		ob_start();
		$columnas->leccion_cell( 'convoca_tipo', 80 );
		$tipo = (string) ob_get_clean();
		ob_start();
		$columnas->leccion_cell( 'convoca_modulo', 80 );
		$modulo = (string) ob_get_clean();
		ob_start();
		$columnas->matricula_cell( 'convoca_estado', 196 );
		$estado = (string) ob_get_clean();
		ob_start();
		$columnas->matricula_cell( 'convoca_cert', 196 );
		$cert = (string) ob_get_clean();
		ob_start();
		$columnas->matricula_cell( 'convoca_persona', 196 );
		$persona = (string) ob_get_clean();

		$this->assertSame( 'PDF', $tipo, 'el tipo de lección se traduce' );
		$this->assertStringContainsString( 'Curso de prueba', $modulo, 'el módulo lleva su curso' );
		$this->assertStringContainsString( 'Activa', $estado );
		$this->assertStringContainsString( 'pago #308', $estado );
		$this->assertStringContainsString(
			'href="https://example.org/wp-admin/admin.php?page=conv-gateway-payments-detail&id=308"',
			$estado,
			'el pago enlaza a su pantalla real en Gateway'
		);
		$this->assertStringContainsString( 'verificar-curso', $cert, 'el certificado enlaza a la verificación' );
		$this->assertStringContainsString( 'Alumna de Prueba', $persona );

		ob_start();
		$columnas->filtro_curso( CPT_Leccion::TYPE );
		$filtro = (string) ob_get_clean();
		$this->assertStringContainsString( 'name="convoca_curso_filter"', $filtro );
		$this->assertStringContainsString( 'Curso de prueba', $filtro );

		$query = new class() {
			/**
			 * Argumentos de la consulta.
			 *
			 * @var array<string, mixed>
			 */
			public array $args = array( 'post_type' => CPT_Matricula::TYPE );

			/**
			 * Lee un argumento.
			 *
			 * @param string $clave Clave.
			 * @return mixed
			 */
			public function get( string $clave ) {
				return $this->args[ $clave ] ?? '';
			}

			/**
			 * Escribe un argumento.
			 *
			 * @param string $clave Clave.
			 * @param mixed  $valor Valor.
			 * @return void
			 */
			public function set( string $clave, $valor ): void {
				$this->args[ $clave ] = $valor;
			}
		};

		$_GET['convoca_curso_filter'] = '5';
		$columnas->filtrar_por_curso( $query );
		$this->assertSame( '_convoca_curso_id', $query->args['meta_query'][0]['key'] );
		$this->assertSame( 5, $query->args['meta_query'][0]['value'] );
	}

	/**
	 * #125: el enlace al pago apunta a la pantalla real de Gateway y, sin acceso, deja texto plano.
	 *
	 * El CPT `pago` de Gateway se registra con `show_ui=false` y `_edit_link=''`: su
	 * `get_edit_post_link()` devuelve vacío y antes la celda nunca enlazaba.
	 */
	public function test_enlace_al_pago_usa_el_detalle_de_gateway(): void {
		$GLOBALS['convoca_test_cpt_registrados'] = array( 'pago' );
		$GLOBALS['convoca_test_meta'][197]       = array(
			'_convoca_curso_id' => '5',
			'_convoca_user_id'  => '29',
			'_convoca_estado'   => 'activa',
			'_convoca_pago'     => 'gateway',
			'_convoca_pago_id'  => '45',
		);

		$columnas = new Admin_Columns();

		$GLOBALS['convoca_test_caps']['convoca_view_payments'] = true;
		ob_start();
		$columnas->matricula_cell( 'convoca_estado', 197 );
		$con_enlace = (string) ob_get_clean();

		$this->assertStringContainsString( 'Activa', $con_enlace );
		$this->assertStringContainsString( 'pago #45', $con_enlace );
		$this->assertStringContainsString(
			'href="https://example.org/wp-admin/admin.php?page=conv-gateway-payments-detail&id=45"',
			$con_enlace,
			'el pago enlaza a la pantalla de detalle de Gateway'
		);
		$this->assertStringNotContainsString(
			'post.php?post=45',
			$con_enlace,
			'no inventa una pantalla de edición que el CPT pago no tiene'
		);

		$GLOBALS['convoca_test_caps']['convoca_view_payments'] = false;
		ob_start();
		$columnas->matricula_cell( 'convoca_estado', 197 );
		$sin_acceso = (string) ob_get_clean();

		$this->assertStringNotContainsString( '<a ', $sin_acceso, 'sin acceso al pago queda el texto plano' );
		$this->assertSame( 'Activa · pago #45', $sin_acceso );

		// Sin Gateway activo (tipo `pago` sin registrar) tampoco hay pantalla a la que enlazar.
		$GLOBALS['convoca_test_cpt_registrados']               = array();
		$GLOBALS['convoca_test_caps']['convoca_view_payments'] = true;
		ob_start();
		$columnas->matricula_cell( 'convoca_estado', 197 );
		$sin_gateway = (string) ob_get_clean();

		$this->assertStringNotContainsString( '<a ', $sin_gateway );
		$this->assertSame( 'Activa · pago #45', $sin_gateway );
	}

	/**
	 * #125: `parse_query` recibe `post_type` en array y no debe convertir el array a texto.
	 */
	public function test_filtro_por_curso_con_post_type_en_array_no_avisa(): void {
		$columnas = new Admin_Columns();
		$avisos   = array();

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- la prueba captura los avisos de PHP para exigir que no haya ninguno.
		set_error_handler(
			static function ( int $errno, string $errstr ) use ( &$avisos ): bool {
				unset( $errno );
				$avisos[] = $errstr;
				return true;
			}
		);

		try {
			$ajeno   = $this->query_doble( array( 'post_type' => array( 'post', 'page' ) ) );
			$mixto   = $this->query_doble( array( 'post_type' => array( 'post', CPT_Matricula::TYPE ) ) );
			$leccion = $this->query_doble( array( 'post_type' => array( CPT_Leccion::TYPE ) ) );
			$texto   = $this->query_doble( array( 'post_type' => CPT_Matricula::TYPE ) );

			$_GET['convoca_curso_filter'] = '5';

			$columnas->filtrar_por_curso( $ajeno );
			$columnas->filtrar_por_curso( $mixto );
			$columnas->filtrar_por_curso( $leccion );
			$columnas->filtrar_por_curso( $texto );
		} finally {
			restore_error_handler();
		}

		$this->assertSame( array(), $avisos, 'ningún aviso de PHP con post_type en array' );
		$this->assertArrayNotHasKey( 'meta_query', $ajeno->args, 'un tipo ajeno no toca la consulta' );
		$this->assertSame( '_convoca_curso_id', $mixto->args['meta_query'][0]['key'], 'un array con matrículas sí filtra' );
		$this->assertSame( 5, $mixto->args['meta_query'][0]['value'] );
		$this->assertArrayHasKey( 'meta_query', $leccion->args, 'un array con lecciones sí filtra' );
		$this->assertArrayHasKey( 'meta_query', $texto->args, 'el post_type en cadena sigue filtrando' );
	}

	/**
	 * Doble mínimo de `WP_Query` para probar `parse_query`.
	 *
	 * @param array<string, mixed> $args Argumentos de la consulta.
	 * @return object
	 */
	private function query_doble( array $args ): object {
		return new class( $args ) {
			/**
			 * Argumentos de la consulta.
			 *
			 * @var array<string, mixed>
			 */
			public array $args;

			/**
			 * Guarda los argumentos iniciales.
			 *
			 * @param array<string, mixed> $args Argumentos.
			 */
			public function __construct( array $args ) {
				$this->args = $args;
			}

			/**
			 * Lee un argumento.
			 *
			 * @param string $clave Clave.
			 * @return mixed
			 */
			public function get( string $clave ) {
				return $this->args[ $clave ] ?? '';
			}

			/**
			 * Escribe un argumento.
			 *
			 * @param string $clave Clave.
			 * @param mixed  $valor Valor.
			 * @return void
			 */
			public function set( string $clave, $valor ): void {
				$this->args[ $clave ] = $valor;
			}
		};
	}

	/**
	 * #130: entregas con vacíos por caso y etiquetas en los dos textareas.
	 */
	public function test_entregas_con_vacios_y_etiquetas(): void {
		$base = array(
			'page'         => 'convoca-courses-entregas',
			'course_id'    => 0,
			'course_title' => '',
			'cursos'       => array(),
			'entregas'     => array(),
			'notice'       => '',
			'action_url'   => 'https://example.test/wp-admin/admin-post.php',
			'action'       => 'convoca_courses_task_grade',
			'bulk'         => false,
			'group'        => true,
			'group_action' => 'convoca_courses_group_email',
			'group_nonce'  => 'n',
			'alumnos'      => 3,
		);

		$sin_curso = Certificate::render_template( 'entregas.php', $base, false );
		$this->assertStringContainsString( 'Elige un curso para ver sus entregas.', $sin_curso );

		$sin_entregas = Certificate::render_template(
			'entregas.php',
			array_merge(
				$base,
				array(
					'course_id'    => 5,
					'course_title' => 'Curso',
				)
			),
			false
		);
		$this->assertStringContainsString( 'tareas ni entregas', $sin_entregas );

		$con_entrega = Certificate::render_template(
			'entregas.php',
			array_merge(
				$base,
				array(
					'course_id'    => 5,
					'course_title' => 'Curso',
					'entregas'     => array(
						array(
							'id'           => 77,
							'user_id'      => 29,
							'identidad_id' => 0,
							'task_id'      => 956,
							'entregada_en' => '2027-01-01 10:00:00',
							'estado'       => 'entregada',
							'adjunto_id'   => 0,
							'contenido'    => 'Mi tarea',
							'nota'         => '',
							'comentario'   => '',
							'corregida_en' => '',
						),
					),
				)
			),
			false
		);
		$this->assertStringContainsString( 'for="convoca_comentario_77"', $con_entrega );
		$this->assertStringContainsString( 'id="convoca_comentario_77"', $con_entrega );
		$this->assertStringContainsString( 'for="convoca_mensaje"', $con_entrega );
		$this->assertStringContainsString( 'id="convoca_mensaje"', $con_entrega );
	}

	/**
	 * #129: la fecha de entrega sale en el formato del sitio, no en ISO.
	 */
	public function test_entregas_formatea_la_fecha_de_entrega(): void {
		$GLOBALS['convoca_courses_opciones']['date_format'] = 'd/m/Y';
		$GLOBALS['convoca_courses_opciones']['time_format'] = 'H:i';

		$html = Certificate::render_template(
			'entregas.php',
			array(
				'page'         => 'convoca-courses-entregas',
				'course_id'    => 13,
				'course_title' => 'Curso QA',
				'cursos'       => array(),
				'entregas'     => array(
					array(
						'id'           => 1,
						'user_id'      => 29,
						'identidad_id' => 0,
						'task_id'      => 21,
						'entregada_en' => '2027-01-01 13:26:16',
						'estado'       => 'entregada',
						'adjunto_id'   => 0,
						'contenido'    => 'Mi tarea',
						'nota'         => '',
						'comentario'   => '',
						'corregida_en' => '0000-00-00 00:00:00',
					),
				),
				'notice'       => '',
				'action_url'   => 'https://example.test/wp-admin/admin-post.php',
				'action'       => 'convoca_courses_task_grade',
				'bulk'         => false,
				'group'        => false,
				'group_action' => 'convoca_courses_group_email',
				'group_nonce'  => 'n',
				'alumnos'      => 0,
			),
			false
		);

		$this->assertStringContainsString( '01/01/2027 13:26', $html, 'la fecha de entrega va en el formato del sitio' );
		$this->assertStringNotContainsString( '2027-01-01 13:26:16', $html, 'no se pinta la fecha ISO de la base de datos' );
	}

	/**
	 * #131: la verificación pública tiene pie con enlace al sitio y al catálogo.
	 */
	public function test_verificacion_publica_con_vuelta_al_sitio(): void {
		$GLOBALS['convoca_test_post_types'] = array();

		$html = Certificate::render_template(
			'verificar.php',
			array(
				'code'  => '',
				'data'  => null,
				'valid' => false,
			),
			false
		);

		$this->assertStringContainsString( 'convoca-courses-verify__pie', $html );
		$this->assertStringContainsString( 'Academia de prueba', $html );
		$this->assertStringContainsString( 'Ver cursos', $html );
		$this->assertMatchesRegularExpression( '/<a href="[^"]*">Academia de prueba<\/a>/', $html );
	}

	/**
	 * #132: los avisos PRO enlazan a la pantalla de licencia.
	 */
	public function test_avisos_pro_enlazan_a_la_licencia(): void {
		$GLOBALS['convoca_courses_filtros'] = array( 'convoca_courses_has_pro' => false );
		$GLOBALS['convoca_test_caps']       = array( 'convoca_manage_courses' => true );

		foreach ( array( new Admin_SCORM(), new Admin_Registro(), new Admin_Informes() ) as $pantalla ) {
			ob_start();
			$pantalla->render();
			$html = (string) ob_get_clean();

			$this->assertStringContainsString( 'page=convoca-license', $html, get_class( $pantalla ) . ' debe enlazar a la licencia' );
		}
	}

	/**
	 * #133: menú y H1 coinciden y las secciones de CPT no dicen «Todos:».
	 */
	public function test_menus_coherentes_con_su_h1(): void {
		( new Admin_Registro() )->menu();
		( new Admin_SCORM() )->menu();

		$submenus = (array) $GLOBALS['convoca_courses_submenus'];
		$this->assertSame( 'Registro de conexiones', $submenus[ Admin_Registro::PAGE ]['titulo'] );
		$this->assertSame( 'Registro de conexiones', $submenus[ Admin_Registro::PAGE ]['menu'] );
		$this->assertSame( 'Paquetes SCORM', $submenus[ Admin_SCORM::PAGE ]['titulo'] );
		$this->assertSame( 'Paquetes SCORM', $submenus[ Admin_SCORM::PAGE ]['menu'] );

		CPT_Modulo::register();
		$this->assertSame( 'Módulos', $GLOBALS['_cc_cpt'][ CPT_Modulo::TYPE ]['labels']['all_items'] );
	}
}

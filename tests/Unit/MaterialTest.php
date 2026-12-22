<?php
/**
 * Material del curso: enlace por endpoint y decisión de privacidad.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Material;
use PHPUnit\Framework\TestCase;

/**
 * Protección del material.
 */
final class MaterialTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_test_posts']       = array();
		$GLOBALS['convoca_test_post_types']  = array();
		$GLOBALS['convoca_test_meta']        = array();
		$GLOBALS['convoca_courses_opciones'] = array();
	}

	/**
	 * El enlace no puede ser la URL pelada del fichero.
	 */
	public function test_el_enlace_va_por_el_endpoint(): void {
		$url = Material::url( 77, 12 );

		$this->assertStringContainsString( 'convoca-material/77/12', $url );
		$this->assertStringNotContainsString( 'wp-content/uploads', $url );
	}

	/**
	 * La carpeta privada lleva su propia denegación: no depende solo de una regla de nginx.
	 */
	public function test_la_carpeta_privada_se_protege_con_htaccess(): void {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- la prueba necesita un directorio y un fichero de verdad.
		$base = sys_get_temp_dir() . '/convoca-mat-prot-' . random_int( 1000, 9999 );
		$mes  = $base . '/2026/10';
		mkdir( $mes, 0777, true );
		file_put_contents( $mes . '/tema.pdf', 'PDF' );

		$GLOBALS['convoca_test_uploads']     = array(
			'basedir' => $base,
			'baseurl' => 'http://ejemplo.test/uploads',
		);
		$GLOBALS['convoca_test_attached'][9] = $mes . '/tema.pdf';

		$this->assertTrue( Material::mover_a_privado( 9 ) );

		$htaccess = $base . '/convoca-privado/.htaccess';
		$this->assertFileExists( $htaccess, 'sin .htaccess, Apache sirve el PDF privado' );
		$this->assertStringContainsString( 'Require all denied', (string) file_get_contents( $htaccess ) );
		$this->assertStringNotContainsString( 'uploads/convoca-privado', Material::url( 9, 12 ) );

		unlink( $base . '/convoca-privado/tema.pdf' );
		unlink( $htaccess );
		rmdir( $base . '/convoca-privado' );
		rmdir( $mes );
		rmdir( $base . '/2026' );
		rmdir( $base );
		// phpcs:enable WordPress.WP.AlternativeFunctions
	}

	/**
	 * El paquete documenta y trae la regla de nginx que bloquea la carpeta privada.
	 */
	public function test_la_regla_de_servidor_esta_documentada(): void {
		$conf = dirname( __DIR__, 2 ) . '/servidor/nginx-convoca-courses.conf';

		$this->assertFileExists( $conf, 'falta la regla de nginx de convoca-privado' );
		$contenido = (string) file_get_contents( $conf ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del propio repo.
		$this->assertStringContainsString( 'convoca-privado', $contenido );
		$this->assertStringContainsString( 'deny all', $contenido );
	}

	/**
	 * La migración de adjuntos se engancha en `init`: una actualización no vuelve a guardar las lecciones.
	 */
	public function test_la_migracion_se_engancha_en_init(): void {
		$GLOBALS['convoca_courses_enganches'] = array();
		Material::register();

		$encontrado = false;
		foreach ( $GLOBALS['convoca_courses_enganches'] as $enganche ) {
			if ( 'init' === $enganche['gancho'] && array( Material::class, 'maybe_migrar' ) === $enganche['callback'] ) {
				$encontrado = true;
			}
		}

		$this->assertTrue( $encontrado, 'falta enganchar Material::maybe_migrar() en init' );
	}

	/**
	 * Al actualizar, los adjuntos de lecciones antiguas de cursos de pago se mueven solos a la carpeta privada.
	 */
	public function test_la_migracion_automatica_mueve_adjuntos_existentes(): void {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- la prueba necesita un directorio y un fichero de verdad.
		$base = sys_get_temp_dir() . '/convoca-mat-migra-' . random_int( 1000, 9999 );
		$mes  = $base . '/2026/10';
		mkdir( $mes, 0777, true );
		file_put_contents( $mes . '/tema.pdf', 'PDF' );

		$GLOBALS['convoca_test_uploads']                               = array(
			'basedir' => $base,
			'baseurl' => 'http://ejemplo.test/uploads',
		);
		$GLOBALS['convoca_courses_opciones']                           = array(
			Material::MIGRACION_OPTION => array(
				'version' => '0.0.1',
				'hecho'   => false,
			),
		);
		$GLOBALS['convoca_test_post_types']                            = array( 12 => 'convoca_leccion' );
		$GLOBALS['convoca_test_meta'][12]['_convoca_adjunto_id']       = 7;
		$GLOBALS['convoca_test_meta'][12]['_convoca_modulo_id']        = 30;
		$GLOBALS['convoca_test_meta'][30]['_convoca_curso_id']         = 40;
		$GLOBALS['convoca_test_meta'][40]['_convoca_material_publico'] = '0';
		$GLOBALS['convoca_test_attached'][7]                           = $mes . '/tema.pdf';

		$this->assertTrue( Material::migracion_pendiente(), 'una versión anterior deja la migración pendiente' );

		Material::maybe_migrar();

		$this->assertSame( $base . '/convoca-privado/tema.pdf', $GLOBALS['convoca_test_attached'][7] );
		$this->assertFileDoesNotExist( $mes . '/tema.pdf' );
		$this->assertFalse( Material::migracion_pendiente(), 'tras la pasada queda marcada como terminada' );

		$estado = get_option( Material::MIGRACION_OPTION, array() );
		$this->assertSame( CONVOCA_COURSES_VERSION, $estado['version'] );
		$this->assertTrue( $estado['hecho'] );

		unlink( $base . '/convoca-privado/tema.pdf' );
		unlink( $base . '/convoca-privado/.htaccess' );
		rmdir( $base . '/convoca-privado' );
		rmdir( $mes );
		rmdir( $base . '/2026' );
		rmdir( $base );
		// phpcs:enable WordPress.WP.AlternativeFunctions
	}

	/**
	 * Sin adjunto no hay enlace.
	 */
	public function test_sin_adjunto_no_hay_enlace(): void {
		$this->assertSame( '', Material::url( 0, 12 ) );
	}

	/**
	 * El curso puede declarar su material público aunque se venda.
	 */
	public function test_material_publico_forzado(): void {
		$GLOBALS['convoca_test_meta'][40]['_convoca_material_publico'] = '1';

		$this->assertFalse( Material::privado( 40 ) );
	}

	/**
	 * Y privado aunque sea gratuito.
	 */
	public function test_material_privado_forzado(): void {
		$GLOBALS['convoca_test_meta'][41]['_convoca_material_publico'] = '0';

		$this->assertTrue( Material::privado( 41 ) );
	}

	/**
	 * Sin curso no se puede decidir: se protege.
	 */
	public function test_sin_curso_se_protege(): void {
		$this->assertTrue( Material::privado( 0 ) );
	}

	/**
	 * La URL del endpoint declara sus variables.
	 */
	public function test_query_vars_del_endpoint(): void {
		$vars = Material::query_vars( array( 'p' ) );

		$this->assertContains( 'convoca_material_adjunto', $vars );
		$this->assertContains( 'convoca_material_leccion', $vars );
	}

	/**
	 * La regla del endpoint se registra y las reglas se regeneran una vez por versión.
	 */
	public function test_regla_y_regeneracion(): void {
		$GLOBALS['convoca_test_rewrites']    = array();
		$GLOBALS['convoca_test_flush']       = 0;
		$GLOBALS['convoca_courses_opciones'] = array();

		Material::register_rewrite();
		$this->assertNotEmpty( $GLOBALS['convoca_test_rewrites'] );
		$this->assertStringContainsString( 'convoca-material', $GLOBALS['convoca_test_rewrites'][0][0] );

		Material::maybe_flush();
		$this->assertSame( 1, (int) $GLOBALS['convoca_test_flush'] );

		Material::maybe_flush();
		$this->assertSame( 1, (int) $GLOBALS['convoca_test_flush'], 'con la misma versión no se repite' );
	}

	/**
	 * Mover el adjunto a la carpeta privada es idempotente.
	 */
	public function test_mover_a_privado_mueve_el_fichero(): void {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- la prueba necesita un directorio y un fichero de verdad.
		$base = sys_get_temp_dir() . '/convoca-mat-test-' . random_int( 1000, 9999 );
		$mes  = $base . '/2026/10';
		mkdir( $mes, 0777, true );
		file_put_contents( $mes . '/tema.pdf', 'PDF' );

		$GLOBALS['convoca_test_uploads']     = array(
			'basedir' => $base,
			'baseurl' => 'http://ejemplo.test/uploads',
		);
		$GLOBALS['convoca_test_attached'][7] = $mes . '/tema.pdf';

		$this->assertTrue( Material::mover_a_privado( 7 ), 'el fichero se mueve' );
		$this->assertSame( $base . '/convoca-privado/tema.pdf', $GLOBALS['convoca_test_attached'][7] );
		$this->assertFileDoesNotExist( $mes . '/tema.pdf' );

		$this->assertTrue( Material::mover_a_privado( 7 ), 'volver a llamarlo no falla' );

		unlink( $base . '/convoca-privado/tema.pdf' );
		unlink( $base . '/convoca-privado/.htaccess' );
		rmdir( $base . '/convoca-privado' );
		rmdir( $mes );
		rmdir( $base . '/2026' );
		rmdir( $base );
		// phpcs:enable WordPress.WP.AlternativeFunctions
	}

	/**
	 * Sin fichero no hay nada que mover.
	 */
	public function test_mover_sin_fichero_devuelve_falso(): void {
		$GLOBALS['convoca_test_attached'][8] = '/no/existe.pdf';

		$this->assertFalse( Material::mover_a_privado( 8 ) );
	}

	/**
	 * Al guardar una lección de un curso de pago, el adjunto se va a la carpeta privada.
	 */
	public function test_guardar_una_leccion_de_pago_mueve_su_adjunto(): void {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- la prueba necesita un fichero de verdad.
		$base = sys_get_temp_dir() . '/convoca-mat-hook-' . random_int( 1000, 9999 );
		$mes  = $base . '/2026/10';
		mkdir( $mes, 0777, true );
		file_put_contents( $mes . '/tema.pdf', 'PDF' );

		$GLOBALS['convoca_test_uploads'] = array(
			'basedir' => $base,
			'baseurl' => 'http://ejemplo.test/uploads',
		);

		$GLOBALS['convoca_test_meta'][12]['_convoca_adjunto_id']       = 7;
		$GLOBALS['convoca_test_meta'][12]['_convoca_modulo_id']        = 30;
		$GLOBALS['convoca_test_meta'][30]['_convoca_curso_id']         = 40;
		$GLOBALS['convoca_test_meta'][40]['_convoca_material_publico'] = '0';
		$GLOBALS['convoca_test_attached'][7]                           = $mes . '/tema.pdf';

		Material::quizas_mover_a_privado( 12 );

		$this->assertSame( $base . '/convoca-privado/tema.pdf', $GLOBALS['convoca_test_attached'][7] );
		$this->assertFileDoesNotExist( $mes . '/tema.pdf' );

		unlink( $base . '/convoca-privado/tema.pdf' );
		unlink( $base . '/convoca-privado/.htaccess' );
		rmdir( $base . '/convoca-privado' );
		rmdir( $mes );
		rmdir( $base . '/2026' );
		rmdir( $base );
		// phpcs:enable WordPress.WP.AlternativeFunctions
	}

	/**
	 * Un adjunto que no es el de la lección no se sirve: IDOR del material.
	 */
	public function test_un_adjunto_que_no_es_de_la_leccion_da_404(): void {
		$GLOBALS['convoca_test_query_vars']                      = array(
			'convoca_material_adjunto' => 99,
			'convoca_material_leccion' => 12,
		);
		$GLOBALS['convoca_test_meta'][12]['_convoca_adjunto_id'] = 77;
		$GLOBALS['convoca_test_posts'][12]                       = new \WP_Post(
			array(
				'ID'          => 12,
				'post_type'   => 'convoca_leccion',
				'post_status' => 'publish',
			)
		);

		$GLOBALS['convoca_test_attached'][99] = '/no/existe.pdf';

		try {
			Material::maybe_serve();
			$this->fail( 'Se ha servido un adjunto que no es de la lección.' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 404, $GLOBALS['convoca_test_status'] );
			$this->assertStringContainsString( 'no corresponde', $e->getMessage(), 'Se corta por vinculación, no por fichero ausente.' );
		}
	}

	/**
	 * Una lección en borrador no sirve material, aunque el adjunto sea suyo.
	 */
	public function test_una_leccion_no_publicada_no_sirve_material(): void {
		$GLOBALS['convoca_test_query_vars']                      = array(
			'convoca_material_adjunto' => 77,
			'convoca_material_leccion' => 13,
		);
		$GLOBALS['convoca_test_meta'][13]['_convoca_adjunto_id'] = 77;
		$GLOBALS['convoca_test_posts'][13]                       = new \WP_Post(
			array(
				'ID'          => 13,
				'post_type'   => 'convoca_leccion',
				'post_status' => 'draft',
			)
		);

		$GLOBALS['convoca_test_attached'][77] = '/no/existe.pdf';

		try {
			Material::maybe_serve();
			$this->fail( 'Se ha servido el material de una lección sin publicar.' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 404, $GLOBALS['convoca_test_status'] );
			$this->assertStringContainsString( 'no corresponde', $e->getMessage() );
		}
	}

	/**
	 * Sin lección no hay adjunto que servir.
	 */
	public function test_sin_leccion_no_se_sirve_ningun_adjunto(): void {
		$GLOBALS['convoca_test_query_vars'] = array( 'convoca_material_adjunto' => 77 );

		$GLOBALS['convoca_test_attached'][77] = '/no/existe.pdf';

		try {
			Material::maybe_serve();
			$this->fail( 'Se ha servido un adjunto sin lección.' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 404, $GLOBALS['convoca_test_status'] );
			$this->assertStringContainsString( 'no corresponde', $e->getMessage() );
		}
	}

	/**
	 * La plantilla no puede volver a enlazar el fichero directamente.
	 */
	public function test_la_leccion_no_usa_la_url_del_fichero(): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- código del propio plugin.
		$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/includes/Shortcodes.php' );

		$this->assertStringNotContainsString( 'wp_get_attachment_url( $attachment )', $fuente );
		$this->assertStringContainsString( 'Material::url(', $fuente );
	}
}

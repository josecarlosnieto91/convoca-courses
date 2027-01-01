<?php
/**
 * Plantilla propia de la ficha del curso.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Curso;
use Convoca\Courses\Course_Template;
use PHPUnit\Framework\TestCase;

/**
 * Plantilla de la ficha del curso: manda el tema que la trae; si no la trae, la del plugin.
 */
final class CourseTemplateTest extends TestCase {

	/**
	 * Opciones limpias.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_courses_opciones']       = array();
		$GLOBALS['convoca_courses_singular']       = '';
		$GLOBALS['convoca_courses_plantilla_tema'] = '';
	}

	/**
	 * Deja el arnés como estaba.
	 */
	protected function tearDown(): void {
		$GLOBALS['convoca_courses_opciones']       = array();
		$GLOBALS['convoca_courses_singular']       = '';
		$GLOBALS['convoca_courses_plantilla_tema'] = '';
	}

	/**
	 * Por defecto está apagada: manda el tema.
	 */
	public function test_por_defecto_esta_apagada(): void {
		$this->assertFalse( Course_Template::activa() );
	}

	/**
	 * Con la opción puesta, está activa.
	 */
	public function test_se_activa_con_la_opcion(): void {
		$GLOBALS['convoca_courses_opciones'][ Course_Template::OPTION ] = true;

		$this->assertTrue( Course_Template::activa() );
	}

	/**
	 * Apagada, no toca la plantilla que elige WordPress.
	 */
	public function test_apagada_no_toca_la_plantilla(): void {
		$this->assertSame( 'tema/single.php', Course_Template::template( 'tema/single.php' ) );
	}

	/**
	 * La plantilla propia existe y delega el cuerpo en el shortcode.
	 */
	public function test_la_plantilla_existe_y_delega_en_el_shortcode(): void {
		$ruta = dirname( __DIR__, 2 ) . '/templates/curso-completo.php';

		$this->assertFileExists( $ruta );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plantilla del propio plugin.
		$contenido = (string) file_get_contents( $ruta );

		$this->assertStringContainsString( 'convoca_curso', $contenido );
		$this->assertStringContainsString( 'Documento_FSE::es_fse', $contenido );
		$this->assertStringContainsString( 'Documento_FSE::render', $contenido );
		$this->assertStringContainsString( 'get_header', $contenido );
		$this->assertStringContainsString( 'get_footer', $contenido );
	}

	/**
	 * Un tema puede sustituirla con su propio fichero.
	 */
	public function test_el_tema_puede_sustituirla(): void {
		$this->assertContains( 'convoca-curso.php', Course_Template::OVERRIDES );
		$this->assertContains( 'single-convoca_curso.php', Course_Template::OVERRIDES );
	}

	/**
	 * Con los ajustes de fábrica y un tema que no trae plantilla de curso, la ficha usa la del plugin:
	 * si no, la URL canónica del curso se queda en el single genérico (courses#111).
	 */
	public function test_sin_plantilla_del_tema_la_ficha_usa_la_del_plugin(): void {
		$GLOBALS['convoca_courses_singular'] = CPT_Curso::TYPE;

		$ruta = Course_Template::template( 'tema/single.php' );

		$this->assertStringEndsWith( 'templates/curso-completo.php', $ruta );
	}

	/**
	 * Si el tema trae su propia plantilla de curso, manda ella.
	 */
	public function test_con_plantilla_del_tema_manda_el_tema(): void {
		$GLOBALS['convoca_courses_singular']       = CPT_Curso::TYPE;
		$GLOBALS['convoca_courses_plantilla_tema'] = 'single-convoca_curso.php';

		$this->assertSame( 'tema/single-convoca_curso.php', Course_Template::template( 'tema/single.php' ) );
	}

	/**
	 * Con la opción marcada, la plantilla del plugin se impone aunque el tema tenga la suya.
	 */
	public function test_la_opcion_impone_la_plantilla_del_plugin(): void {
		$GLOBALS['convoca_courses_opciones'][ Course_Template::OPTION ] = true;
		$GLOBALS['convoca_courses_singular']                            = CPT_Curso::TYPE;
		$GLOBALS['convoca_courses_plantilla_tema']                      = 'single-convoca_curso.php';

		$this->assertStringEndsWith( 'templates/curso-completo.php', Course_Template::template( 'tema/single.php' ) );
	}
}

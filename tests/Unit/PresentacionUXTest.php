<?php
/**
 * Matrícula anónima, fechas legibles y reflujo/contraste del CSS.
 *
 * Cubre courses#115 (el error no se lleva el formulario), #119 (reflujo y scroll con foco),
 * #116 (contraste de la lección bloqueada), #129 (fechas y peso de la nota final) y #120
 * (factura opcional y enlace de acceso).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Fechas;
use Convoca\Courses\Identidad;
use Convoca\Courses\Matricula_Identidad;
use PHPUnit\Framework\TestCase;

/**
 * Piezas de presentación.
 */
final class PresentacionUXTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$_GET                                = array();
		$GLOBALS['convoca_courses_opciones'] = array();
		$GLOBALS['convoca_courses_tz']       = 'UTC';
		unset( $_COOKIE[ Identidad::COOKIE ] );
	}

	/**
	 * Limpia tras el caso.
	 */
	protected function tearDown(): void {
		$_GET                                = array();
		$GLOBALS['convoca_courses_opciones'] = array();
		unset( $GLOBALS['convoca_courses_tz'] );
	}

	/**
	 * CSS del plugin.
	 *
	 * @return string
	 */
	private function css(): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local del repo.
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/courses.css' );
	}

	/**
	 * Un error del servidor deja el formulario a la vista, no solo el aviso.
	 */
	public function test_un_error_deja_el_formulario(): void {
		$_GET = array(
			'convoca_matricula' => 'error',
			'convoca_error'     => 'factura',
		);

		$html = Matricula_Identidad::render( array( 'course' => '123' ) );

		$this->assertStringContainsString( 'role="alert"', $html );
		$this->assertStringContainsString( 'name="email"', $html, 'el formulario sigue ahí para corregir' );
	}

	/**
	 * Los campos de factura se anuncian como opcionales.
	 */
	public function test_los_campos_de_factura_se_anuncian_como_opcionales(): void {
		$html = Matricula_Identidad::render( array( 'course' => '123' ) );

		$this->assertStringContainsString( 'NIF / CIF (solo con factura)', $html );
		$this->assertStringContainsString( 'solo hacen falta si has marcado «Necesito factura»', $html );
	}

	/**
	 * Las fechas de las plantillas salen en el formato del sitio, no en ISO.
	 */
	public function test_fecha_legible_en_el_formato_del_sitio(): void {
		$GLOBALS['convoca_courses_opciones']['date_format'] = 'd/m/Y';
		$GLOBALS['convoca_courses_opciones']['time_format'] = 'H:i';

		$this->assertSame( '01/01/2027 12:13', Fechas::legible( '2027-01-01 12:13:35' ) );
		$this->assertSame( '08/01/2027', Fechas::legible( '2027-01-08' ), 'una fecha sin hora no inventa medianoche' );
		$this->assertSame( '', Fechas::legible( '' ) );
		$this->assertSame( '', Fechas::legible( '0000-00-00 00:00:00' ) );
	}

	/**
	 * La lección bloqueada no se marca bajando la opacidad: el contraste tiene que llegar a 4,5:1.
	 */
	public function test_la_leccion_bloqueada_no_baja_la_opacidad(): void {
		$css = $this->css();

		$this->assertDoesNotMatchRegularExpression( '/is-locked\s*\{[^}]*opacity/s', $css, 'el bloque bloqueado no se atenúa con opacidad' );
		$this->assertMatchesRegularExpression( '/is-locked \.convoca-courses__lesson-title[^{]*\{[^}]*color:\s*var\(--cc-ink-soft\)/s', $css );
	}

	/**
	 * El input de archivo no desborda a 320 px.
	 */
	public function test_el_input_de_archivo_no_desborda(): void {
		$this->assertMatchesRegularExpression( '/input\[type="file"\][^}]*max-width:\s*100%/s', $this->css() );
	}
}

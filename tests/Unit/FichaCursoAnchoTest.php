<?php
/**
 * La ficha del curso respeta la retícula del tema (courses#101).
 *
 * El `<main>` de la plantilla propia se pintaba a sangre —`left: 0`, ancho 1905 a 1920— porque no
 * llevaba el contenedor de singular y no había ninguna regla para `.convoca-curso`.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Ancho de la ficha propia.
 */
final class FichaCursoAnchoTest extends TestCase {

	/**
	 * Hoja de estilos del plugin.
	 *
	 * @return string
	 */
	private function css(): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local del repo, no una URL.
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/courses.css' );
	}

	/**
	 * Hay regla para el contenedor y con ancho máximo, no a sangre.
	 */
	public function test_el_contenedor_tiene_ancho_maximo(): void {
		$css = $this->css();

		$this->assertStringContainsString( '.convoca-curso {', $css, 'la regla que faltaba' );
		$this->assertMatchesRegularExpression( '/\.convoca-curso \{[^}]*max|\.convoca-curso \{[^}]*min\(100% -/s', $css, 'con tope de ancho' );
		$this->assertMatchesRegularExpression( '/\.convoca-curso \{[^}]*margin-inline:\s*auto/s', $css, 'centrado' );
	}

	/**
	 * Y la portada no se sale: ancho del contenedor y alto controlado.
	 */
	public function test_la_portada_no_se_sale(): void {
		$css = $this->css();

		$this->assertStringContainsString( '.convoca-curso__portada img', $css );
		$this->assertMatchesRegularExpression( '/\.convoca-curso__portada img \{[^}]*width:\s*100%/s', $css );
		$this->assertMatchesRegularExpression( '/\.convoca-curso__portada img \{[^}]*max-height/s', $css, 'recorte controlado' );
	}
}

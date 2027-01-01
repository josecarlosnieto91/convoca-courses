<?php
/**
 * Textos legales, readme y documentación alineados con el comportamiento real (H-166).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Curso;
use PHPUnit\Framework\TestCase;

/**
 * Coherencia entre lo que promete la documentación y lo que hace el código.
 */
final class DocumentacionCoherenteTest extends TestCase {

	/**
	 * Raíz del plugin.
	 *
	 * @return string
	 */
	private function raiz(): string {
		return dirname( __DIR__, 2 );
	}

	/**
	 * La caducidad por defecto cumple los 12 meses que anuncia la ficha legal.
	 */
	public function test_la_caducidad_por_defecto_es_de_doce_meses(): void {
		require_once $this->raiz() . '/includes/CPT_Base.php';
		require_once $this->raiz() . '/includes/CPT_Curso.php';
		$GLOBALS['convoca_test_meta'] = array();

		$this->assertSame( 365, CPT_Curso::expiry_days( 3 ) );
	}

	/**
	 * PHP y WordPress declarados coinciden entre cabecera, readme y composer.
	 */
	public function test_versiones_declaradas_coherentes(): void {
		$cabecera = (string) file_get_contents( $this->raiz() . '/convoca-courses.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.
		$readme   = (string) file_get_contents( $this->raiz() . '/readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.
		$composer = json_decode( (string) file_get_contents( $this->raiz() . '/composer.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.

		$this->assertSame( 1, preg_match( '/^ \* Requires PHP:\s*([0-9.]+)$/m', $cabecera, $php_cabecera ) );
		$this->assertSame( 1, preg_match( '/^ \* Tested up to:\s*([0-9.]+)$/m', $cabecera, $wp_cabecera ) );
		$this->assertSame( 1, preg_match( '/^Requires PHP:\s*([0-9.]+)$/m', $readme, $php_readme ) );
		$this->assertSame( 1, preg_match( '/^Tested up to:\s*([0-9.]+)$/m', $readme, $wp_readme ) );

		$this->assertSame( $php_readme[1], $php_cabecera[1], 'readme y cabecera piden la misma versión de PHP' );
		$this->assertSame( '8.2', $php_cabecera[1], 'la versión de PHP del plugin es la de composer' );
		$this->assertStringContainsString( '>=8.2', (string) $composer['require']['php'] );
		$this->assertSame( $wp_readme[1], $wp_cabecera[1], 'Tested up to coincide en readme y cabecera' );
	}

	/**
	 * El README apunta al fichero de PHPUnit que existe.
	 */
	public function test_readme_apunta_al_phpunit_real(): void {
		$readme = (string) file_get_contents( $this->raiz() . '/README.md' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.

		$this->assertStringContainsString( 'phpunit.xml.dist', $readme );
		$this->assertStringNotContainsString( 'phpunit-unit.xml', $readme );
	}

	/**
	 * Las condiciones publicables describen la caducidad configurable y la emisión sin evaluación.
	 */
	public function test_las_condiciones_reflejan_el_comportamiento(): void {
		$texto = (string) file_get_contents( $this->raiz() . '/templates/condiciones.md' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.

		$this->assertStringContainsString( '12 meses', $texto );
		$this->assertStringContainsString( 'Por defecto', $texto, 'el plazo por defecto y el de la ficha quedan explícitos' );
		$this->assertStringContainsString( 'sin examen ni tareas', $texto, 'aclarar cuándo hay certificado sin evaluación' );
		$this->assertStringContainsString( '100 %', $texto );
	}

	/**
	 * La guía del alumnado sin cuenta explica la puerta real del examen.
	 */
	public function test_la_guia_del_alumnado_explica_la_puerta_real(): void {
		$guia = (string) file_get_contents( $this->raiz() . '/docs/alumnado-sin-cuenta.md' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.

		$this->assertStringContainsString( 'Access::can_take_exam', $guia );
		$this->assertStringNotContainsString( 'la puerta es tener matrícula en el curso', $guia );
	}

	/**
	 * La desinstalación conserva el registro de accesos y su ancla, y eso está documentado donde
	 * `uninstall.php` dice que está (courses#110).
	 */
	public function test_la_conservacion_del_registro_de_accesos_esta_documentada(): void {
		$readme    = (string) file_get_contents( $this->raiz() . '/README.md' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.
		$readme_tx = (string) file_get_contents( $this->raiz() . '/readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.

		foreach ( array(
			'README.md'  => $readme,
			'readme.txt' => $readme_tx,
		) as $nombre => $texto ) {
			$this->assertStringContainsString(
				'convoca_course_access_log',
				$texto,
				$nombre . ' cuenta que la tabla de accesos se conserva'
			);
			$this->assertStringContainsString(
				'convoca_courses_access_log_anchor',
				$texto,
				$nombre . ' cuenta que el ancla se queda'
			);
		}
	}
}

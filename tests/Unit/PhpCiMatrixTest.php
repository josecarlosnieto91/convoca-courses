<?php
/**
 * La matriz de CI tiene que ejecutar la suite en las versiones de PHP que el plugin declara.
 *
 * `composer.json` pide `>=8.2` y el sitio corre 8.5; el job de PHPUnit solo probaba 8.2 y 8.3
 * (courses#109). Esta prueba lee el workflow y se para si alguien quita 8.4 u 8.5 de la matriz.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Matriz de PHP del CI.
 *
 * @coversNothing
 */
final class PhpCiMatrixTest extends TestCase {

	/**
	 * Raíz del plugin.
	 *
	 * @return string
	 */
	private function raiz(): string {
		return dirname( __DIR__, 2 );
	}

	/**
	 * Versiones que ejecuta el job `phpunit`.
	 *
	 * @return string[]
	 */
	private function matriz_phpunit(): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local del repo.
		$ci = (string) file_get_contents( $this->raiz() . '/.github/workflows/ci.yml' );

		if ( ! preg_match( '/^\s{2}phpunit:.*?(?=^\s{2}\S)/ms', $ci, $bloque ) ) {
			$this->fail( 'No se encuentra el job phpunit en .github/workflows/ci.yml' );
		}

		if ( ! preg_match( '/php:\s*\[([^\]]+)\]/', $bloque[0], $lista ) ) {
			$this->fail( 'El job phpunit no declara una matriz de versiones de PHP' );
		}

		preg_match_all( "/['\"]([0-9]+\.[0-9]+)['\"]/", $lista[1], $versiones );

		return $versiones[1];
	}

	/**
	 * PHPUnit corre en 8.2, 8.3 y las versiones que declara el entorno (8.4 y 8.5).
	 */
	public function test_la_matriz_de_phpunit_cubre_las_versiones_del_plugin(): void {
		$matriz = $this->matriz_phpunit();

		foreach ( array( '8.2', '8.3', '8.4', '8.5' ) as $version ) {
			$this->assertContains( $version, $matriz, 'falta PHP ' . $version . ' en la matriz de PHPUnit' );
		}
	}

	/**
	 * El plugin sigue declarando 8.2 como mínimo: si cambia, esta pareja de pruebas avisa.
	 */
	public function test_el_minimo_declarado_corresponde_con_la_matriz(): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local del repo.
		$composer = json_decode( (string) file_get_contents( $this->raiz() . '/composer.json' ), true );

		$this->assertIsArray( $composer );
		$this->assertArrayHasKey( 'require', $composer );
		$minimo = preg_replace( '/[^0-9.]/', '', (string) ( $composer['require']['php'] ?? '' ) );

		$this->assertContains( $minimo, $this->matriz_phpunit(), 'la matriz tiene que incluir el mínimo declarado en composer.json' );
	}
}

<?php
/**
 * El CSV no ejecuta fórmulas.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Csv;
use Convoca\Courses\Gradebook;
use PHPUnit\Framework\TestCase;

/**
 * Escapado único.
 */
final class CsvTest extends TestCase {

	/**
	 * Los cinco inicios peligrosos se neutralizan y el texto sigue visible.
	 */
	public function test_neutraliza_inicios_de_formula(): void {
		foreach ( array( '=1+1', '+1', '-1', '@SUM(A1)', "\tvalor", "\rvalor" ) as $valor ) {
			$celda = Csv::celda( $valor );
			$this->assertStringStartsWith( '"\'', $celda, $valor );
			$this->assertStringContainsString( $valor, $celda, 'el texto visible se conserva' );
		}
	}

	/**
	 * Texto normal y comillas.
	 */
	public function test_texto_normal_y_comillas(): void {
		$this->assertSame( '"Ana"', Csv::celda( 'Ana' ) );
		$this->assertSame( '"Ana ""La Jefa"""', Csv::celda( 'Ana "La Jefa"' ) );
	}

	/**
	 * Comillas y salto de línea: la celda sigue siendo una sola celda CSV válida.
	 */
	public function test_comillas_y_salto_de_linea(): void {
		$this->assertSame( "\"Ana \"\"La Jefa\"\"\nlínea 2\"", Csv::celda( "Ana \"La Jefa\"\nlínea 2" ) );
	}

	/**
	 * Una fórmula precedida de comillas iniciales tampoco se cuela.
	 */
	public function test_formula_con_comillas_iniciales_se_neutraliza(): void {
		foreach ( array( '"=1+1', '""+1', '"@SUM(A1)' ) as $valor ) {
			$celda = Csv::celda( $valor );
			$this->assertStringStartsWith( '"\'', $celda, $valor );
		}
	}

	/**
	 * La línea del acta usa el mismo escapado.
	 */
	public function test_el_acta_usa_el_escapado(): void {
		$linea = Gradebook::csv_line( array( '=HYPERLINK("http://x")', 'normal' ) );
		$this->assertStringStartsWith( '"\'=HYPERLINK', $linea );
	}
}

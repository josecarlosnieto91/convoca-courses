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
	 * La línea del acta usa el mismo escapado.
	 */
	public function test_el_acta_usa_el_escapado(): void {
		$linea = Gradebook::csv_line( array( '=HYPERLINK("http://x")', 'normal' ) );
		$this->assertStringStartsWith( '"\'=HYPERLINK', $linea );
	}
}

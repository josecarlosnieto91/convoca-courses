<?php
/**
 * El catálogo `.pot` no puede quedarse atrás cuando se añade una cadena traducible.
 *
 * `VersionYPotTest` solo mira la versión; las cadenas añadidas el 22/12/2026 se quedaron fuera del
 * catálogo sin que nadie lo notara (courses#108). Aquí se recorren los literales que se pasan a las
 * funciones de traducción del producto y se exige que estén en el `.pot`.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Cobertura de cadenas del catálogo.
 *
 * @coversNothing
 */
final class PotCompletoTest extends TestCase {

	/**
	 * Funciones de traducción cuyo primer argumento es el mensaje.
	 *
	 * @var string[]
	 */
	private const FUNCIONES = array( '__', 'esc_html__', 'esc_attr__', 'esc_textarea__', '_e', 'esc_html_e', 'esc_attr_e' );

	/**
	 * Raíz del plugin.
	 *
	 * @return string
	 */
	private function raiz(): string {
		return dirname( __DIR__, 2 );
	}

	/**
	 * Texto del catálogo.
	 *
	 * @return string
	 */
	private function pot(): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local del repo.
		return (string) file_get_contents( $this->raiz() . '/languages/convoca-courses.pot' );
	}

	/**
	 * Literales simples que se pasan a una función de traducción en un fichero PHP.
	 *
	 * Solo se miran los que son un único literal entre comillas: si la cadena va concatenada o es una
	 * variable, aquí no se adivina (el catálogo los pone, pero no se exigen).
	 *
	 * @param string $codigo Código PHP.
	 * @return string[] Mensajes ya desescapados.
	 */
	private function mensajes( string $codigo ): array {
		$tokens   = token_get_all( $codigo );
		$mensajes = array();
		$cuenta   = count( $tokens );

		for ( $i = 0; $i < $cuenta; $i++ ) {
			$token = $tokens[ $i ];

			if ( ! is_array( $token ) || T_STRING !== $token[0] || ! in_array( $token[1], self::FUNCIONES, true ) ) {
				continue;
			}

			$j = $i + 1;
			while ( $j < $cuenta && is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], array( T_WHITESPACE, T_COMMENT ), true ) ) {
				++$j;
			}

			if ( $j >= $cuenta || '(' !== $tokens[ $j ] ) {
				continue;
			}
			++$j;

			while ( $j < $cuenta && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) {
				++$j;
			}

			if ( $j >= $cuenta || ! is_array( $tokens[ $j ] ) || T_CONSTANT_ENCAPSED_STRING !== $tokens[ $j ][0] ) {
				continue;
			}

			$literal = $tokens[ $j ][1];
			++$j;

			while ( $j < $cuenta && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) {
				++$j;
			}

			// Solo el literal: si sigue un punto es una cadena concatenada.
			if ( $j >= $cuenta || ( ',' !== $tokens[ $j ] && ')' !== $tokens[ $j ] ) ) {
				continue;
			}

			// Comillas simples o dobles: se quita el envoltorio y se desescapa.
			$comilla = $literal[0];
			$texto   = substr( $literal, 1, -1 );

			if ( "'" === $comilla ) {
				$texto = str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $texto );
			} else {
				// Las dobles con escapes raros (\n,    , variables…) se dejan fuera: el catálogo las
				// parte y aquí no se está probando el escape de cadenas.
				if ( preg_match( '/\\\\[^"\\\\]/', $texto ) ) {
					continue;
				}
				$texto = str_replace( array( '\\"', '\\\\' ), array( '"', '\\' ), $texto );
			}

			// Un mensaje con salto de línea o con el patrón de plural no se comprueba aquí: se parte
			// en el catálogo y no aporta nada a esta prueba.
			if ( '' === $texto || false !== strpos( $texto, "\n" ) ) {
				continue;
			}

			$mensajes[] = $texto;
		}

		return array_values( array_unique( $mensajes ) );
	}

	/**
	 * Todas las cadenas traducibles del producto están en el catálogo.
	 */
	public function test_todas_las_cadenas_del_producto_estan_en_el_pot(): void {
		$pot      = $this->pot();
		$faltan   = array();
		$ficheros = array_merge(
			(array) glob( $this->raiz() . '/includes/*.php' ),
			(array) glob( $this->raiz() . '/admin/*.php' ),
			(array) glob( $this->raiz() . '/templates/*.php' ),
			array( $this->raiz() . '/convoca-courses.php', $this->raiz() . '/uninstall.php' )
		);

		$revisadas = 0;

		foreach ( $ficheros as $fichero ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- ficheros locales del repo.
			$codigo = (string) file_get_contents( $fichero );

			foreach ( $this->mensajes( $codigo ) as $mensaje ) {
				++$revisadas;
				$escapado = str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $mensaje );

				if ( false === strpos( $pot, 'msgid "' . $escapado . '"' ) ) {
					$faltan[] = basename( $fichero ) . ': ' . $mensaje;
				}
			}
		}

		$this->assertGreaterThan( 200, $revisadas, 'se han revisado las cadenas del producto' );
		$this->assertSame(
			array(),
			$faltan,
			"Faltan en languages/convoca-courses.pot (regenera con wp i18n make-pot):\n" . implode( "\n", $faltan )
		);
	}
}

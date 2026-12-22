<?php
/**
 * Escapado único de celdas CSV.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Una celda segura para hojas de cálculo.
 */
final class Csv {

	/**
	 * Escapa una celda y neutraliza el inicio de fórmula.
	 *
	 * Una hoja interpreta `=`, `+`, `-`, `@`, tabulador o retorno de carro al principio
	 * como fórmula. Se antepone un apóstrofo: el texto visible no cambia y la hoja no
	 * ejecuta nada.
	 *
	 * @param string $valor Valor.
	 * @return string Celda entrecomillada.
	 */
	public static function celda( string $valor ): string {
		$inicio = ltrim( $valor, '"' );

		if ( '' !== $valor && (
			in_array( $valor[0], array( '=', '+', '-', '@', '	', "\r" ), true )
			|| ( '' !== $inicio && in_array( $inicio[0], array( '=', '+', '-', '@', '	', "\r" ), true ) )
		) ) {
			$valor = "'" . $valor;
		}

		return '"' . str_replace( '"', '""', $valor ) . '"';
	}
}

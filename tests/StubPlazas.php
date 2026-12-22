<?php
/**
 * Doble mínimo de `Convoca\Core\Plazas` para probar el puente de plazas sin Core.
 *
 * Solo se carga desde la prueba que lo necesita, en un proceso separado, para que el resto del
 * arnés siga comprobando que sin Core el módulo no toca la primitiva.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Core;

/**
 * Primitiva de plazas de Core (doble).
 */
class Plazas {

	/**
	 * Aforo del curso.
	 *
	 * @param string $tipo Tipo.
	 * @param int    $id   Curso.
	 * @return int
	 */
	public static function aforo( $tipo, $id ) {
		unset( $tipo, $id );
		return 10;
	}

	/**
	 * Fija el aforo.
	 *
	 * @param string $tipo  Tipo.
	 * @param int    $id    Curso.
	 * @param int    $aforo Plazas.
	 * @return bool
	 */
	public static function fijar_aforo( $tipo, $id, $aforo ) {
		unset( $tipo, $id, $aforo );
		return true;
	}

	/**
	 * Reserva una plaza.
	 *
	 * @param string $tipo    Tipo.
	 * @param int    $id      Curso.
	 * @param int    $persona Persona.
	 * @param array  $opciones Opciones.
	 * @return int
	 */
	public static function reservar( $tipo, $id, $persona, $opciones = array() ) {
		unset( $tipo, $id, $persona, $opciones );
		return 77;
	}

	/**
	 * Confirma una plaza.
	 *
	 * @param int $plaza Plaza.
	 * @return bool
	 */
	public static function confirmar( $plaza ) {
		$GLOBALS['convoca_test_plazas'][] = array( 'confirmar', (int) $plaza );
		return true;
	}

	/**
	 * Libera una plaza.
	 *
	 * @param int $plaza Plaza.
	 * @return bool
	 */
	public static function liberar( $plaza ) {
		$GLOBALS['convoca_test_plazas'][] = array( 'liberar', (int) $plaza );
		return true;
	}

	/**
	 * Plazas libres.
	 *
	 * @param string $tipo Tipo.
	 * @param int    $id   Curso.
	 * @return int
	 */
	public static function libres( $tipo, $id ) {
		unset( $tipo, $id );
		return 9;
	}
}

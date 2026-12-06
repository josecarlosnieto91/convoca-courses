<?php
/**
 * Doble del cerrojo del núcleo (`Convoca\Core\Utils`).
 *
 * La matrícula con plazas limitadas toma un cerrojo para no vender dos veces la última plaza. El
 * doble deja decidir si se consigue y apunta cuándo se toma y cuándo se suelta.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Core;

if ( ! class_exists( 'Convoca\\Core\\Utils' ) ) {
	/**
	 * Utilidades del núcleo (doble del cerrojo).
	 */
	class Utils {

		/**
		 * Cerrojos tomados.
		 *
		 * @var array<int, array>
		 */
		public static $tomados = array();

		/**
		 * Cerrojos soltados.
		 *
		 * @var array<int, string>
		 */
		public static $soltados = array();

		/**
		 * Sal persistente (doble).
		 *
		 * @return string
		 */
		public static function get_persistent_salt() {
			return 'sal-de-pruebas';
		}

		/**
		 * Limitador de peticiones (doble controlable).
		 *
		 * @param string $accion  Acción.
		 * @param int    $max     Máximo.
		 * @param int    $ventana Ventana en segundos.
		 * @return bool
		 */
		public static function check_rate_limit( $accion, $max = 10, $ventana = 300 ) {
			$GLOBALS['convoca_courses_rate_calls'][] = array( $accion, $max, $ventana );
			return $GLOBALS['convoca_courses_rate_ok'] ?? true;
		}

		/**
		 * Toma un cerrojo.
		 *
		 * @param string $clave    Clave.
		 * @param int    $segundos Segundos.
		 * @return bool
		 */
		public static function acquire_lock( $clave, $segundos = 10 ) {
			self::$tomados[] = array( (string) $clave, (int) $segundos );
			return (bool) ( $GLOBALS['convoca_courses_lock_ok'] ?? true );
		}

		/**
		 * Suelta un cerrojo.
		 *
		 * @param string $clave Clave.
		 * @return bool
		 */
		public static function release_lock( $clave ) {
			self::$soltados[] = (string) $clave;
			return true;
		}
	}
}

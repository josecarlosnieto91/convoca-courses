<?php
/**
 * Convoca Courses
 *
 * @package    Convoca\Courses
 * @subpackage Includes
 *
 * @copyright  Copyright (C) 2026 Jose Carlos Nieto Ramos
 * @license    GPL-2.0-or-later
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 */

/**
 * Conversión de fechas del sitio a marcas de tiempo.
 *
 * Las fechas de los cursos («2026-12-31») son fechas del sitio, no UTC: hay que leerlas en la zona
 * configurada en WordPress. `current_time( 'timestamp' )` devolvía la hora local como si fuera UTC y
 * contradecía a `strtotime()`, que interpreta en UTC: las ventanas de matrícula y los plazos de entrega
 * se adelantaban o atrasaban según la zona y el cambio de hora (issue #47).
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fechas locales del sitio.
 */
final class Fechas {

	/**
	 * Convierte una fecha del sitio a marca de tiempo UTC.
	 *
	 * @param string $fecha Fecha en formato de WordPress (Y-m-d, o Y-m-d H:i:s).
	 * @param string $hora  Hora a usar si la fecha no trae una.
	 * @return int Marca de tiempo, o 0 si la fecha no es válida.
	 */
	public static function a_timestamp( string $fecha, string $hora = '00:00:00' ): int {
		$fecha = trim( $fecha );
		if ( '' === $fecha ) {
			return 0;
		}

		// Si ya trae hora, no se le añade otra.
		if ( ! preg_match( '/\d{1,2}:\d{2}/', $fecha ) ) {
			$fecha .= ' ' . $hora;
		}

		try {
			$momento = new \DateTimeImmutable( $fecha, wp_timezone() );
		} catch ( \Exception $e ) {
			return 0;
		}

		return $momento->getTimestamp();
	}

	/**
	 * «Ahora», en UTC.
	 *
	 * Sustituye a `current_time( 'timestamp' )`: para comparar con marcas de tiempo hay que usar el reloj
	 * UTC, que es el que devuelven `time()` y `getTimestamp()`.
	 *
	 * @return int
	 */
	public static function ahora(): int {
		// `apply_filters` permite fijar el reloj en las pruebas; en producción no hay quien lo escuche.
		return (int) apply_filters( 'convoca_courses_ahora', time() );
	}

	/**
	 * Fecha y hora del sitio en el formato de Ajustes («1 de enero de 2027, 12:11»).
	 *
	 * Las plantillas enseñaban la fecha tal cual está en la base de datos (`2027-01-01 12:11:58`).
	 * Si la fecha no se puede interpretar se devuelve tal cual; una fecha vacía o a cero, cadena vacía.
	 *
	 * @param string $fecha    Fecha guardada en formato de WordPress.
	 * @param bool   $con_hora Si false, o si la fecha no trae hora, solo se pinta la fecha.
	 * @return string
	 */
	public static function legible( string $fecha, bool $con_hora = true ): string {
		$fecha = trim( $fecha );

		if ( '' === $fecha || str_starts_with( $fecha, '0000-00-00' ) ) {
			return '';
		}

		$momento = self::a_timestamp( $fecha );
		if ( $momento <= 0 ) {
			return $fecha;
		}

		$trae_hora = 1 === preg_match( '/\d{1,2}:\d{2}/', $fecha );
		$formato   = (string) get_option( 'date_format', 'Y-m-d' );
		if ( $con_hora && $trae_hora ) {
			$formato = trim( $formato . ' ' . (string) get_option( 'time_format', 'H:i' ) );
		}

		return function_exists( 'wp_date' ) ? (string) wp_date( $formato, $momento, wp_timezone() ) : gmdate( $formato, $momento );
	}
}

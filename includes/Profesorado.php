<?php
/**
 * Enlace firmado de un solo uso para el profesorado, sin cuenta de WordPress.
 *
 * Ahora mismo el curso corrige solo: el examen es tipo test y la nota se calcula automáticamente. Esta pieza
 * queda preparada para cuando haga falta que una persona corrija: un enlace por correo, con caducidad, que
 * identifica al docente y al curso sin pedirle una cuenta.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tokens de acceso para docentes.
 */
class Profesorado {

	/**
	 * Vida del enlace, en segundos.
	 */
	// se retiró con el token docente: sin enlaces que caducar, no hay plazo que declarar.

	/**
	 * Secreto del token.
	 *
	 * @return string
	 */
	private static function secreto(): string {
		if ( defined( 'CONVOCA_COURSES_DOCENTE_SECRET' ) ) {
			return (string) CONVOCA_COURSES_DOCENTE_SECRET;
		}

		if ( class_exists( '\Convoca\Core\Utils' ) ) {
			return (string) \Convoca\Core\Utils::get_persistent_salt();
		}

		$guardado = (string) get_option( 'convoca_courses_docente_secret', '' );

		if ( '' === $guardado ) {
			$guardado = wp_generate_password( 64, true, true );
			update_option( 'convoca_courses_docente_secret', $guardado, false );
		}

		return $guardado;
	}

	/**
	 * Secreto del sitio para firmar cookies y tokens de otras piezas.
	 *
	 * @return string
	 */
	public static function secreto_publico(): string {
		return self::secreto();
	}

	/**
	 * Registro de que esta pieza **no** genera enlaces de docente.
	 *
	 * Aquí vivía `token()`, `verificar()`, `firma()` y `url()`: un enlace firmado por curso, con caducidad,
	 * para que una persona corrigiera sin cuenta de WordPress. Nunca se usó —ningún correo lo generaba, ninguna
	 * ruta lo leía, solo lo llamaban sus propias pruebas— y el propio comentario de la clase decía que el
	 * curso corrige solo, con examen tipo test. Se retira (courses#95): un token que nadie emite no aporta,
	 * y crece la superficie de lo que hay que revisar.
	 *
	 * Si algún día hace falta corrección humana, esto se vuelve a escribir **con** su caso de uso delante:
	 * un solo uso, sujeto al curso y atado a quien corrige.
	 */
}

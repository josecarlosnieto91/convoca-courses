<?php
/**
 * Puente entre `courses` y la mecánica única de plazas de Core (core#140).
 *
 * `courses` cuenta las plazas ocupadas consultando matrículas. Con Core, la tabla manda y ese recuento
 * pasa a ser derivado. Sin Core no hace nada: el plugin sigue funcionando solo, con su cuenta de siempre.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

/**
 * Adaptador de plazas para cursos.
 */
final class Plazas_Courses {

	/** Tipo de objeto con plazas que usa `courses`. */
	public const TIPO = 'curso';

	/** Meta de la matrícula que apunta a su plaza (sin prefijo: lo pone `CPT_Base`). */
	public const META_PLAZA = 'plaza_id';

	/**
	 * ¿Está Core con la primitiva de plazas?
	 *
	 * @return bool
	 */
	public static function disponible(): bool {
		return class_exists( '\Convoca\Core\Plazas' );
	}

	/**
	 * ¿El curso está dado de alta en la tabla?
	 *
	 * Es la puerta que impide el desastre: `libres()` devuelve 0 tanto con el aforo lleno como en un curso
	 * sin aforo fijado, así que preguntar «¿hay plazas?» sin esto cerraría los cursos ilimitados.
	 *
	 * @param int $curso_id Curso.
	 * @return bool
	 */
	public static function inicializada( int $curso_id ): bool {
		return self::disponible() && \Convoca\Core\Plazas::aforo( self::TIPO, $curso_id ) > 0;
	}

	/**
	 * Fija el aforo del curso en la tabla.
	 *
	 * @param int $curso_id Curso.
	 * @param int $aforo    Plazas totales.
	 * @return true|\WP_Error|null Null si no hay Core.
	 */
	public static function fijar_aforo( int $curso_id, int $aforo ) {
		if ( ! self::disponible() ) {
			return null;
		}

		return \Convoca\Core\Plazas::fijar_aforo( self::TIPO, $curso_id, $aforo );
	}

	/**
	 * Reserva la plaza de una matrícula y guarda el enlace.
	 *
	 * @param int $matricula_id Matrícula.
	 * @return int|\WP_Error|null Id de la plaza, error de Core, o null si no hay Core.
	 */
	public static function reservar_para( int $matricula_id ) {
		if ( ! self::disponible() ) {
			return null;
		}

		$curso = self::curso_de( $matricula_id );

		// Un curso sin aforo en la tabla (plazas sin límite) no necesita plaza: crear filas ahí sería
		// poblar el modelo con objetos que no tienen tope y desactivar la cuenta propia del plugin.
		if ( ! self::inicializada( $curso ) ) {
			return null;
		}
		$persona = (int) get_post_meta( $matricula_id, CPT_Base::META_PREFIX . 'user_id', true );

		if ( $curso <= 0 ) {
			return null;
		}

		$plaza = \Convoca\Core\Plazas::reservar( self::TIPO, $curso, $persona, array( 'espera' => false ) );

		if ( is_int( $plaza ) && $plaza > 0 ) {
			update_post_meta( $matricula_id, CPT_Base::META_PREFIX . self::META_PLAZA, $plaza );
		}

		return $plaza;
	}

	/**
	 * Confirma la plaza de una matrícula.
	 *
	 * @param int $matricula_id Matrícula.
	 * @return bool|null True si quedó confirmada; null si no hay Core o no hay plaza enlazada.
	 */
	public static function confirmar_de( int $matricula_id ): ?bool {
		$plaza = self::plaza_de( $matricula_id );

		if ( ! self::disponible() || $plaza <= 0 ) {
			return null;
		}

		return true === \Convoca\Core\Plazas::confirmar( $plaza );
	}

	/**
	 * Libera la plaza de una matrícula.
	 *
	 * @param int $matricula_id Matrícula.
	 * @return bool|null True si se liberó; null si no hay Core o no hay plaza enlazada.
	 */
	public static function liberar_de( int $matricula_id ): ?bool {
		$plaza = self::plaza_de( $matricula_id );

		if ( ! self::disponible() || $plaza <= 0 ) {
			return null;
		}

		return true === \Convoca\Core\Plazas::liberar( $plaza );
	}

	/**
	 * Id de la plaza de una matrícula (0 si no tiene).
	 *
	 * @param int $matricula_id Matrícula.
	 * @return int
	 */
	public static function plaza_de( int $matricula_id ): int {
		return (int) get_post_meta( $matricula_id, CPT_Base::META_PREFIX . self::META_PLAZA, true );
	}

	/**
	 * Curso de una matrícula.
	 *
	 * @param int $matricula_id Matrícula.
	 * @return int
	 */
	private static function curso_de( int $matricula_id ): int {
		return (int) get_post_meta( $matricula_id, CPT_Base::META_PREFIX . 'curso_id', true );
	}

	/**
	 * Plazas libres según la tabla (o null si el curso no está en ella).
	 *
	 * @param int $curso_id Curso.
	 * @return int|null
	 */
	public static function libres( int $curso_id ): ?int {
		if ( ! self::inicializada( $curso_id ) ) {
			return null;
		}

		return (int) \Convoca\Core\Plazas::libres( self::TIPO, $curso_id );
	}
}

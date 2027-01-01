<?php
/**
 * Plantilla propia de la ficha del curso.
 *
 * Manda el tema que trae su propia plantilla de curso (`OVERRIDES`). Cuando el tema no trae ninguna
 * —la ficha se queda en su `single` genérico, con el título y la entradilla pero sin matrícula, sin
 * programa y sin lecciones—, el plugin pinta la suya (courses#111). La opción de Ajustes la impone
 * también cuando el tema sí tiene plantilla.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carga de la plantilla del curso.
 */
class Course_Template {

	/**
	 * Opción que la activa.
	 */
	public const OPTION = 'convoca_courses_plantilla_propia';

	/**
	 * Ficheros que un tema puede usar para sustituirla.
	 */
	public const OVERRIDES = array( 'convoca-curso.php', 'single-convoca_curso.php' );

	/**
	 * Engancha el filtro.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'template_include', array( __CLASS__, 'template' ) );
	}

	/**
	 * ¿Está forzada en este sitio?
	 *
	 * @return bool
	 */
	public static function activa(): bool {
		return (bool) get_option( self::OPTION, false );
	}

	/**
	 * Sustituye la plantilla del curso cuando corresponde.
	 *
	 * @param string $template Plantilla que ha elegido WordPress.
	 * @return string
	 */
	public static function template( string $template ): string {
		if ( ! is_singular( CPT_Curso::TYPE ) ) {
			return $template;
		}

		$propia = dirname( __DIR__ ) . '/templates/curso-completo.php';

		// Con la opción marcada, la ficha la pinta el plugin aunque el tema traiga su plantilla.
		if ( self::activa() ) {
			return is_readable( $propia ) ? $propia : $template;
		}

		// Un tema con plantilla propia de curso manda.
		$tema = locate_template( self::OVERRIDES );
		if ( '' !== $tema ) {
			return $tema;
		}

		// Sin plantilla del tema, la ficha canónica sería el single genérico: título y entradilla,
		// sin matrícula, programa ni lecciones (courses#111).
		return is_readable( $propia ) ? $propia : $template;
	}
}

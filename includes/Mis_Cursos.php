<?php
/**
 * Los cursos de una persona, en una página propia.
 *
 * «Ir a mis cursos» llevaba al archivo general: el alumno con una matrícula tenía que buscar su
 * curso entre todos los del catálogo y el texto prometía otra cosa (courses#100). Aquí se listan
 * solo las matrículas de la identidad con sesión abierta, con su progreso y su acción.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Listado de matrículas de la identidad que tiene la sesión abierta.
 */
class Mis_Cursos {

	/**
	 * Shortcode que pinta la página.
	 */
	public const SHORTCODE = 'convoca_mis_cursos';

	/**
	 * Slug de la página.
	 */
	public const SLUG_PAGINA = 'mis-cursos';

	/**
	 * Opción donde se guarda el id de la página.
	 */
	public const OPCION_PAGINA = 'convoca_courses_pagina_mis_cursos';

	/**
	 * Engancha el shortcode.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Identificador de la página, si existe.
	 *
	 * @return int 0 si no hay página publicada con el shortcode.
	 */
	public static function pagina(): int {
		$guardada = (int) get_option( self::OPCION_PAGINA, 0 );

		if ( $guardada > 0 && 'page' === get_post_type( $guardada ) && 'publish' === get_post_status( $guardada ) ) {
			return $guardada;
		}

		$existente = get_page_by_path( self::SLUG_PAGINA, 'OBJECT', 'page' );

		if ( $existente instanceof \WP_Post && 'publish' === $existente->post_status ) {
			update_option( self::OPCION_PAGINA, (int) $existente->ID );

			return (int) $existente->ID;
		}

		// Sin página con ese slug, vale la primera que lleve el shortcode: el sitio puede titularla
		// como quiera.
		$paginas = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				's'              => self::SHORTCODE,
			)
		);

		foreach ( $paginas as $pagina ) {
			if ( has_shortcode( (string) $pagina->post_content, self::SHORTCODE ) ) {
				update_option( self::OPCION_PAGINA, (int) $pagina->ID );

				return (int) $pagina->ID;
			}
		}

		return 0;
	}

	/**
	 * URL de la página de «mis cursos».
	 *
	 * @return string Vacío si el sitio no tiene la página.
	 */
	public static function url(): string {
		$id  = self::pagina();
		$url = $id > 0 ? get_permalink( $id ) : '';

		return $url ? (string) $url : '';
	}

	/**
	 * Crea la página si no existe. Idempotente: la llama la activación.
	 *
	 * @return int Identificador de la página; 0 si no se pudo crear.
	 */
	public static function asegurar_pagina(): int {
		$id = self::pagina();

		if ( $id > 0 ) {
			return $id;
		}

		$nuevo = wp_insert_post(
			array(
				'post_title'   => __( 'Mis cursos', 'convoca-courses' ),
				'post_name'    => self::SLUG_PAGINA,
				'post_content' => '[' . self::SHORTCODE . ']',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			),
			true
		);

		if ( is_wp_error( $nuevo ) ) {
			return 0;
		}

		update_option( self::OPCION_PAGINA, (int) $nuevo );

		return (int) $nuevo;
	}

	/**
	 * Matrículas de una identidad.
	 *
	 * @param int $identidad_id Identidad.
	 * @return array<int,int> Identificadores de matrícula.
	 */
	public static function matriculas( int $identidad_id ): array {
		if ( $identidad_id <= 0 ) {
			return array();
		}

		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => CPT_Matricula::TYPE,
					'post_status'    => array( 'publish', 'pending', 'private' ),
					'posts_per_page' => 50,
					'fields'         => 'ids',
					'orderby'        => 'date',
					'order'          => 'DESC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- las matrículas de una persona, por su identidad.
					'meta_query'     => array(
						array(
							'key'   => Identidad::META_MATRICULA,
							'value' => $identidad_id,
						),
					),
				)
			)
		);
	}

	/**
	 * Matrículas ligadas a un usuario de WordPress.
	 *
	 * Las matrículas anteriores al acceso sin cuenta guardan `_convoca_user_id` y no la identidad: sin esta
	 * consulta, el alumnado con sesión de WordPress veía «Entra con tu correo» (courses#113).
	 *
	 * @param int $user_id Usuario de WordPress.
	 * @return array<int,int> Identificadores de matrícula.
	 */
	public static function matriculas_usuario( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array();
		}

		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => CPT_Matricula::TYPE,
					'post_status'    => array( 'publish', 'pending', 'private' ),
					'posts_per_page' => 50,
					'fields'         => 'ids',
					'orderby'        => 'date',
					'order'          => 'DESC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- las matrículas de una persona, por su usuario.
					'meta_query'     => array(
						array(
							'key'   => CPT_Base::META_PREFIX . 'user_id',
							'value' => $user_id,
						),
					),
				)
			)
		);
	}

	/**
	 * Pinta la página.
	 *
	 * @return string
	 */
	public static function render(): string {
		$identidad_id = Identidad::actual();
		$user_id      = get_current_user_id();
		$catalogo     = (string) get_post_type_archive_link( CPT_Curso::TYPE );

		if ( $identidad_id <= 0 && $user_id <= 0 ) {
			$acceso = Identidad_Acceso::url_acceso();

			return '<div class="convoca-mis-cursos"><p class="convoca-mis-cursos__aviso">'
				. esc_html__( 'Entra con tu correo para ver tus cursos.', 'convoca-courses' )
				. '</p><p><a class="convoca-boton" href="' . esc_url( $acceso ) . '">'
				. esc_html__( 'Acceder', 'convoca-courses' ) . '</a></p></div>';
		}

		$matriculas = $identidad_id > 0 ? self::matriculas( $identidad_id ) : array();
		$de_usuario = $user_id > 0 ? self::matriculas_usuario( $user_id ) : array();
		$tarjetas   = '';

		foreach ( array_values( array_unique( array_merge( $matriculas, $de_usuario ) ) ) as $matricula_id ) {
			$curso_id = CPT_Matricula::course_id( $matricula_id );

			if ( $curso_id <= 0 || 'publish' !== get_post_status( $curso_id ) ) {
				continue;
			}

			$por_identidad = $identidad_id > 0
				&& (int) get_post_meta( $matricula_id, Identidad::META_MATRICULA, true ) === $identidad_id;

			$tarjetas .= self::tarjeta( $matricula_id, $curso_id, $por_identidad ? $identidad_id : 0, $por_identidad ? 0 : $user_id );
		}

		if ( '' === $tarjetas ) {
			$vacio = esc_html__( 'Todavía no estás matriculado en ningún curso.', 'convoca-courses' );

			if ( '' !== $catalogo ) {
				$vacio .= ' <a href="' . esc_url( $catalogo ) . '">'
					. esc_html__( 'Ver los cursos disponibles', 'convoca-courses' ) . '</a>.';
			}

			return '<div class="convoca-mis-cursos"><p class="convoca-mis-cursos__aviso">' . $vacio . '</p></div>';
		}

		return '<div class="convoca-mis-cursos"><ul class="convoca-mis-cursos__lista">' . $tarjetas . '</ul></div>';
	}

	/**
	 * Una tarjeta de curso con su progreso y su acción.
	 *
	 * @param int $matricula_id Matrícula.
	 * @param int $curso_id     Curso.
	 * @param int $identidad_id Identidad (0 si el progreso va por usuario de WordPress).
	 * @param int $user_id      Usuario de WordPress (0 si va por identidad).
	 * @return string
	 */
	private static function tarjeta( int $matricula_id, int $curso_id, int $identidad_id, int $user_id = 0 ): string {
		$titulo     = (string) get_the_title( $curso_id );
		$enlace     = (string) get_permalink( $curso_id );
		$progreso   = $identidad_id > 0
			? Progress::for_course_identidad( $identidad_id, $curso_id )
			: Progress::for_course( $user_id, $curso_id );
		$hechas     = (int) ( $progreso['done'] ?? 0 );
		$total      = (int) ( $progreso['total'] ?? 0 );
		$porcentaje = (float) ( $progreso['percent'] ?? 0 );

		$certificado = (string) get_post_meta( $matricula_id, '_convoca_cert_codigo', true );

		$html  = '<li class="convoca-curso-card">';
		$html .= '<h3 class="convoca-curso-card__titulo"><a href="' . esc_url( $enlace ) . '">' . esc_html( $titulo ) . '</a></h3>';

		if ( $total > 0 ) {
			$html .= '<p class="convoca-curso-card__progreso">' . esc_html(
				sprintf(
					/* translators: 1: lecciones terminadas, 2: lecciones totales, 3: porcentaje. */
					__( '%1$d de %2$d lecciones · %3$d %%', 'convoca-courses' ),
					$hechas,
					$total,
					(int) round( $porcentaje )
				)
			) . '</p>';
			$html .= '<div class="convoca-curso-card__barra" aria-hidden="true"><span style="width:' . esc_attr( (string) (int) round( $porcentaje ) ) . '%"></span></div>';
		}

		$html .= '<p class="convoca-curso-card__acciones">';
		$html .= '<a class="convoca-boton" href="' . esc_url( $enlace ) . '">'
			. esc_html__( 'Continuar', 'convoca-courses' ) . '</a>';

		if ( '' !== $certificado ) {
			$html .= '<a class="convoca-boton convoca-boton--secundario" href="' . esc_url( Certificate::verify_url( $certificado ) ) . '">'
				. esc_html__( 'Ver certificado', 'convoca-courses' ) . '</a>';
		}

		$html .= '</p></li>';

		return $html;
	}
}

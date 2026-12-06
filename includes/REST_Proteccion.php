<?php
/**
 * Protección de la REST de lecciones y módulos.
 *
 * Los CPT del módulo se registran con `show_in_rest => true` para que el editor de
 * bloques funcione, y el controlador de WordPress sirve `content.rendered` de
 * cualquier entrada publicada. Como las lecciones de un curso de pago son
 * publicadas pero no públicas, eso dejaba el contenido de los cursos de pago al
 * alcance de cualquiera por `/wp-json/wp/v2/convoca_leccion`.
 *
 * Aquí se recorta la respuesta para quien no puede editar la entrada: el título y
 * el identificador siguen sirviendo al editor, el contenido no.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recorte de la REST de lecciones y módulos.
 */
class REST_Proteccion {

	/**
	 * Engancha los filtros.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'rest_prepare_convoca_leccion', array( self::class, 'ocultar_contenido' ), 10, 3 );
		add_filter( 'rest_prepare_convoca_modulo', array( self::class, 'ocultar_contenido' ), 10, 3 );
	}

	/**
	 * Quita el contenido a quien no puede editar la entrada.
	 *
	 * @param mixed $response Respuesta REST.
	 * @param mixed $post     Entrada.
	 * @param mixed $request  Petición (no se usa).
	 * @return mixed
	 */
	public static function ocultar_contenido( $response, $post, $request ) {
		unset( $request );

		$post_id = is_object( $post ) && isset( $post->ID ) ? (int) $post->ID : 0;

		if ( $post_id > 0 && current_user_can( 'edit_post', $post_id ) ) {
			return $response;
		}

		if ( ! is_object( $response ) || ! method_exists( $response, 'get_data' ) || ! method_exists( $response, 'set_data' ) ) {
			return $response;
		}

		$data = $response->get_data();
		if ( is_array( $data ) ) {
			unset( $data['content'], $data['excerpt'], $data['meta'] );
			$response->set_data( $data );
		}

		return $response;
	}
}

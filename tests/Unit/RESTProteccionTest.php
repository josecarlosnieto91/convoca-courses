<?php
/**
 * La REST de lecciones y módulos no entrega el contenido a quien no puede editarlo.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\REST_Proteccion;
use PHPUnit\Framework\TestCase;

/**
 * Recorte del contenido en `rest_prepare_*`.
 */
final class RESTProteccionTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_test_caps'] = array();
	}

	/**
	 * Respuesta REST mínima con lo que sirve el controlador de WordPress.
	 *
	 * @return object
	 */
	private function respuesta() {
		return new class() {
			/**
			 * Datos de la respuesta.
			 *
			 * @var array<string, mixed>
			 */
			public $datos = array(
				'id'      => 12,
				'title'   => array( 'rendered' => 'Lección 1' ),
				'content' => array( 'rendered' => 'CONTENIDO DE PAGO' ),
				'excerpt' => array( 'rendered' => 'resumen' ),
				'meta'    => array( '_convoca_adjunto_id' => 77 ),
			);

			/**
			 * Datos.
			 *
			 * @return array<string, mixed>
			 */
			public function get_data() {
				return $this->datos;
			}

			/**
			 * Sustituye los datos.
			 *
			 * @param array<string, mixed> $datos Datos.
			 * @return void
			 */
			public function set_data( $datos ) {
				$this->datos = $datos;
			}
		};
	}

	/**
	 * Entrada de prueba.
	 *
	 * @return object
	 */
	private function entrada() {
		$post     = new \stdClass();
		$post->ID = 12;

		return $post;
	}

	/**
	 * Anónimo: sin contenido, sin extracto y sin meta.
	 */
	public function test_anonimo_no_recibe_el_contenido(): void {
		$respuesta = REST_Proteccion::ocultar_contenido( $this->respuesta(), $this->entrada(), null );
		$datos     = $respuesta->get_data();

		$this->assertArrayNotHasKey( 'content', $datos );
		$this->assertArrayNotHasKey( 'excerpt', $datos );
		$this->assertArrayNotHasKey( 'meta', $datos );
		$this->assertSame( 'Lección 1', $datos['title']['rendered'], 'El título sigue sirviendo al editor.' );
	}

	/**
	 * Quien puede editar la entrada recibe el contenido.
	 */
	public function test_quien_puede_editar_si_recibe_el_contenido(): void {
		$GLOBALS['convoca_test_caps']['edit_post'] = true;

		$respuesta = REST_Proteccion::ocultar_contenido( $this->respuesta(), $this->entrada(), null );
		$datos     = $respuesta->get_data();

		$this->assertSame( 'CONTENIDO DE PAGO', $datos['content']['rendered'] );
	}

	/**
	 * Los dos tipos quedan enganchados.
	 */
	public function test_register_engancha_lecciones_y_modulos(): void {
		$GLOBALS['convoca_courses_filtros'] = array();

		REST_Proteccion::register();

		$this->assertArrayHasKey( 'rest_prepare_convoca_leccion', $GLOBALS['convoca_courses_filtros'] );
		$this->assertArrayHasKey( 'rest_prepare_convoca_modulo', $GLOBALS['convoca_courses_filtros'] );
	}
}

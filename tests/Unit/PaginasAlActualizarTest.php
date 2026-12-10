<?php
/**
 * Las páginas del área de alumnado se crean también al ACTUALIZAR, no solo al activar (courses#102).
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Identidad_Acceso;
use Convoca\Courses\Installer;
use Convoca\Courses\Mis_Cursos;
use PHPUnit\Framework\TestCase;

/**
 * Una actualización normal no pasa por `activate()`: si la página no se asegura aquí, un sitio ya
 * instalado se queda sin `/mis-cursos/` y el enlace del estado vuelve al archivo.
 */
final class PaginasAlActualizarTest extends TestCase {

	/**
	 * Opciones y opciones previas, para dejarlas como estaban.
	 *
	 * @var array<string, mixed>
	 */
	private array $previo = array();

	/**
	 * Guarda el estado de los dobles.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->previo = array(
			'opciones'   => $GLOBALS['convoca_courses_opciones'] ?? array(),
			'insertados' => $GLOBALS['convoca_test_insertados'] ?? array(),
			'nuevo_id'   => $GLOBALS['convoca_test_nuevo_id'] ?? null,
			'error'      => $GLOBALS['convoca_test_insert_error'] ?? null,
		);
	}

	/**
	 * Devuelve los dobles a su sitio.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		$GLOBALS['convoca_courses_opciones']  = $this->previo['opciones'];
		$GLOBALS['convoca_test_insertados']   = $this->previo['insertados'];
		$GLOBALS['convoca_test_nuevo_id']     = $this->previo['nuevo_id'];
		$GLOBALS['convoca_test_insert_error'] = $this->previo['error'];

		parent::tearDown();
	}

	/**
	 * Con la versión de capacidades atrasada, la actualización crea las dos páginas del área.
	 */
	public function test_la_actualizacion_crea_las_paginas_del_area(): void {
		// Un sitio que viene de antes: versión de caps vieja y ninguna de las dos páginas.
		$GLOBALS['convoca_courses_opciones'][ Installer::PAGINAS_OPTION ] = '0.0.1';
		$GLOBALS['convoca_courses_opciones'][ Mis_Cursos::OPCION_PAGINA ] = 0;
		$GLOBALS['convoca_test_insertados']                               = array();
		$GLOBALS['convoca_test_nuevo_id']                                 = 4242;
		unset( $GLOBALS['convoca_test_insert_error'] );

		Installer::asegurar_paginas();

		$rutas = array();
		foreach ( $GLOBALS['convoca_test_insertados'] as $insertado ) {
			if ( isset( $insertado['post_type'], $insertado['post_name'] ) && 'page' === $insertado['post_type'] ) {
				$rutas[] = (string) $insertado['post_name'];
			}
		}

		$this->assertContains( Mis_Cursos::SLUG_PAGINA, $rutas, 'falta la página de «mis cursos»' );
		$this->assertContains( Identidad_Acceso::SLUG_PAGINA, $rutas, 'falta la página de acceso' );

		// Y la opción queda escrita, que es lo que consulta `url()`.
		$this->assertSame( 4242, (int) get_option( Mis_Cursos::OPCION_PAGINA, 0 ) );
	}

	/**
	 * Con todo al día no se crea nada: la actualización no puede duplicar páginas en cada petición.
	 */
	public function test_con_todo_al_dia_no_crea_nada(): void {
		$GLOBALS['convoca_courses_opciones'][ Installer::PAGINAS_OPTION ] = CONVOCA_COURSES_VERSION;
		$GLOBALS['convoca_test_insertados']                               = array();

		Installer::asegurar_paginas();

		$this->assertSame( array(), $GLOBALS['convoca_test_insertados'] );
	}
}

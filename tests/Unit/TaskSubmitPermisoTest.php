<?php
/**
 * La entrega comprueba el permiso antes de subir el fichero.
 *
 * Auditoría 2026-12 (courses#80): `handle_task_submit()` llamaba a `media_handle_upload()` antes
 * de comprobar la matrícula, así que cualquier suscriptor escribía en la biblioteca pública y, si
 * la entrega fallaba, el adjunto quedaba huérfano. Aquí se prueba que sin matrícula no se llega a
 * subir nada: `media_handle_upload()` no está doblada, de modo que si se llamara la prueba
 * reventaría en vez de pasar.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Handlers;
use PHPUnit\Framework\TestCase;

/**
 * La entrega exige matrícula antes de tocar la biblioteca de medios.
 */
class TaskSubmitPermisoTest extends TestCase {

	/**
	 * Prepara el caso: usuario sin matrícula y un fichero en el POST.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_test_meta']        = array();
		$GLOBALS['convoca_test_posts']       = array();
		$GLOBALS['convoca_test_post_types']  = array();
		$GLOBALS['convoca_courses_opciones'] = array();
		$GLOBALS['convoca_courses_nonce_ok'] = 1;
		$GLOBALS['convoca_courses_user_id']  = 9;
		$GLOBALS['convoca_courses_acciones'] = array();
		$_POST                               = array(
			'task_id'        => 50,
			'course_id'      => 3,
			'_convoca_nonce' => 'nonce',
		);
		$_FILES                              = array(
			'convoca_adjunto' => array(
				'name'     => 'datos.pdf',
				'tmp_name' => '/tmp/datos.pdf',
				'size'     => 10,
			),
		);

		foreach ( array( 'Installer', 'CPT_Base', 'CPT_Curso', 'CPT_Modulo', 'CPT_Leccion', 'CPT_Tarea', 'CPT_Matricula', 'Hierarchy', 'Progress', 'Enrollment', 'Identidad', 'Access', 'Task', 'Handlers' ) as $clase ) {
			$ruta = dirname( __DIR__, 2 ) . '/includes/' . $clase . '.php';
			if ( file_exists( $ruta ) ) {
				require_once $ruta;
			}
		}
	}

	/**
	 * Limpia el caso.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['convoca_courses_nonce_ok'], $GLOBALS['convoca_courses_user_id'] );
		$_FILES = array();
	}

	/**
	 * Sin matrícula no se sube el fichero: se corta antes.
	 */
	public function test_sin_matricula_no_se_sube_el_fichero(): void {
		$GLOBALS['convoca_test_posts'][3] = (object) array(
			'ID'          => 3,
			'post_type'   => 'convoca_curso',
			'post_status' => 'publish',
			'post_title'  => 'Curso de setas',
		);

		try {
			Handlers::handle_task_submit();
			$this->fail( 'Sin matrícula tenía que cortar.' );
		} catch ( \Convoca_Courses_Redirect $e ) {
			$this->assertStringContainsString( 'task_error', $e->getMessage() );
			$this->assertSame( array(), $GLOBALS['convoca_courses_acciones'], 'no se llegó a entregar' );
		}
	}
}

<?php
/**
 * El índice del curso marca las lecciones completadas también al alumnado sin cuenta.
 *
 * `Shortcodes::modules_data()` es lo que alimenta la portada y el índice de lecciones: la marca
 * `completed` tiene que salir de la misma vía que el resto del progreso —usuario primero, identidad
 * después— (courses#107).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Base;
use Convoca\Courses\CPT_Curso;
use Convoca\Courses\CPT_Leccion;
use Convoca\Courses\CPT_Modulo;
use Convoca\Courses\Identidad;
use Convoca\Courses\Installer;
use Convoca\Courses\Shortcodes;
use PHPUnit\Framework\TestCase;

/**
 * Progreso por identidad en los datos del índice.
 */
final class ModulosProgresoIdentidadTest extends TestCase {

	/**
	 * Base de datos previa.
	 *
	 * @var mixed
	 */
	private $wpdb_previo = null;

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_test_posts']       = array();
		$GLOBALS['convoca_test_meta']        = array();
		$GLOBALS['convoca_test_post_types']  = array();
		$GLOBALS['convoca_courses_opciones'] = array();
		$GLOBALS['_cc_posts']                = array();

		$this->wpdb_previo = $GLOBALS['wpdb'] ?? null;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- doble de pruebas.
		$GLOBALS['wpdb'] = new WpdbDoble();

		require_once dirname( __DIR__, 2 ) . '/includes/Installer.php';
		require_once dirname( __DIR__, 2 ) . '/includes/CPT_Base.php';
		require_once dirname( __DIR__, 2 ) . '/includes/CPT_Curso.php';
		require_once dirname( __DIR__, 2 ) . '/includes/CPT_Modulo.php';
		require_once dirname( __DIR__, 2 ) . '/includes/CPT_Leccion.php';
		require_once dirname( __DIR__, 2 ) . '/includes/Shortcodes.php';
	}

	/**
	 * Restaura el estado.
	 */
	protected function tearDown(): void {
		unset( $_COOKIE[ Identidad::COOKIE ] );

		// El arnés es compartido: lo que siembra este caso no puede verlo el siguiente.
		$GLOBALS['convoca_test_posts']      = array();
		$GLOBALS['convoca_test_meta']       = array();
		$GLOBALS['convoca_test_post_types'] = array();
		$GLOBALS['_cc_posts']               = array();

		if ( null === $this->wpdb_previo ) {
			unset( $GLOBALS['wpdb'] );
		} else {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- se restaura.
			$GLOBALS['wpdb'] = $this->wpdb_previo;
		}
	}

	/**
	 * Un curso con un módulo y dos lecciones.
	 */
	private function curso_con_dos_lecciones(): void {
		$GLOBALS['convoca_test_posts'][3]      = (object) array(
			'ID'          => 3,
			'post_type'   => CPT_Curso::TYPE,
			'post_status' => 'publish',
			'post_title'  => 'Curso',
		);
		$GLOBALS['convoca_test_post_types'][3] = CPT_Curso::TYPE;

		$modulo                                     = (object) array(
			'ID'           => 20,
			'post_type'    => CPT_Modulo::TYPE,
			'post_status'  => 'publish',
			'post_title'   => 'Módulo uno',
			'post_content' => 'Introducción',
		);
		$GLOBALS['convoca_test_posts'][20]          = $modulo;
		$GLOBALS['convoca_test_post_types'][20]     = CPT_Modulo::TYPE;
		$GLOBALS['_cc_posts'][ CPT_Modulo::TYPE ][] = array(
			'id'     => 20,
			'status' => 'publish',
			'objeto' => $modulo,
			'meta'   => array( CPT_Base::META_PREFIX . 'curso_id' => '3' ),
		);

		foreach ( array( 30, 31 ) as $leccion_id ) {
			$leccion                                      = (object) array(
				'ID'          => $leccion_id,
				'post_type'   => CPT_Leccion::TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Lección ' . $leccion_id,
			);
			$GLOBALS['convoca_test_posts'][ $leccion_id ] = $leccion;
			$GLOBALS['_cc_posts'][ CPT_Leccion::TYPE ][]  = array(
				'id'     => $leccion_id,
				'status' => 'publish',
				'objeto' => $leccion,
				'meta'   => array( CPT_Base::META_PREFIX . 'modulo_id' => '20' ),
			);
		}
	}

	/**
	 * Con la cookie de identidad, la lección completada sale marcada y la otra no.
	 */
	public function test_el_indice_marca_la_leccion_completada_por_identidad(): void {
		$this->curso_con_dos_lecciones();

		$tabla                            = Installer::progress_table();
		$GLOBALS['wpdb']->filas[ $tabla ] = array(
			array(
				'identidad_id' => 7,
				'course_id'    => 3,
				'lesson_id'    => 30,
			),
		);

		$expira                       = time() + 3600;
		$_COOKIE[ Identidad::COOKIE ] = '7|' . $expira . '|' . Identidad::firma_cookie( 7, $expira );

		$modulos = Shortcodes::modules_data( 3, 0 );

		$this->assertCount( 1, $modulos );
		$this->assertTrue( $modulos[0]['lessons'][0]['completed'], 'la lección 30 la completó la identidad 7' );
		$this->assertFalse( $modulos[0]['lessons'][1]['completed'], 'la 31 no está completada' );
	}
}

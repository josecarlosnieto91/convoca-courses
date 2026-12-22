<?php
/**
 * Roster: la lista activa excluye bajas y papelera (H-057).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Base;
use Convoca\Courses\CPT_Matricula;
use Convoca\Courses\Roster;
use PHPUnit\Framework\TestCase;

/**
 * Listado activo frente al listado administrativo con papelera.
 */
final class RosterActivosTest extends TestCase {

	/**
	 * Prepara un curso con una activa, una completada, una cancelada y dos en papelera.
	 */
	protected function setUp(): void {
		$prefijo = CPT_Base::META_PREFIX;

		$GLOBALS['convoca_test_post_types']  = array(
			101 => CPT_Matricula::TYPE,
			102 => CPT_Matricula::TYPE,
			103 => CPT_Matricula::TYPE,
			104 => CPT_Matricula::TYPE,
			105 => CPT_Matricula::TYPE,
		);
		$GLOBALS['convoca_test_posts']       = array(
			101 => (object) array(
				'ID'          => 101,
				'post_status' => 'publish',
			),
			102 => (object) array(
				'ID'          => 102,
				'post_status' => 'publish',
			),
			103 => (object) array(
				'ID'          => 103,
				'post_status' => 'publish',
			),
			104 => (object) array(
				'ID'          => 104,
				'post_status' => 'trash',
			),
			105 => (object) array(
				'ID'          => 105,
				'post_status' => 'trash',
			),
		);
		$GLOBALS['convoca_test_meta']        = array(
			101 => array(
				$prefijo . 'curso_id' => 3,
				$prefijo . 'estado'   => 'activa',
				$prefijo . 'user_id'  => 501,
			),
			102 => array(
				$prefijo . 'curso_id' => 3,
				$prefijo . 'estado'   => 'completada',
				$prefijo . 'user_id'  => 502,
			),
			103 => array(
				$prefijo . 'curso_id' => 3,
				$prefijo . 'estado'   => 'cancelada',
				$prefijo . 'user_id'  => 503,
			),
			104 => array(
				$prefijo . 'curso_id' => 3,
				$prefijo . 'estado'   => 'activa',
				$prefijo . 'user_id'  => 504,
			),
			105 => array(
				$prefijo . 'curso_id' => 3,
				$prefijo . 'estado'   => 'cancelada',
				$prefijo . 'user_id'  => 505,
			),
		);
		$GLOBALS['convoca_courses_usuarios'] = array(
			501 => (object) array(
				'ID'           => 501,
				'display_name' => 'Activa',
				'user_email'   => 'activa@example.test',
			),
			502 => (object) array(
				'ID'           => 502,
				'display_name' => 'Completada',
				'user_email'   => 'completada@example.test',
			),
			503 => (object) array(
				'ID'           => 503,
				'display_name' => 'Cancelada',
				'user_email'   => 'cancelada@example.test',
			),
			504 => (object) array(
				'ID'           => 504,
				'display_name' => 'En papelera',
				'user_email'   => 'papelera@example.test',
			),
			505 => (object) array(
				'ID'           => 505,
				'display_name' => 'Papelera cancelada',
				'user_email'   => 'papelera2@example.test',
			),
		);
	}

	/**
	 * La lista activa solo devuelve activa/completada fuera de la papelera.
	 */
	public function test_active_students_excluye_canceladas_y_papelera(): void {
		$activos = Roster::active_students( 3 );

		$this->assertCount( 2, $activos );
		$this->assertSame( array( 501, 502 ), array_column( $activos, 'user_id' ) );
		$this->assertSame( 2, Roster::count( 3 ) );
		$this->assertSame( array( 'activa@example.test', 'completada@example.test' ), Roster::emails( 3 ) );
	}

	/**
	 * Los consumidores de correo, actas e informes usan la lista activa.
	 */
	public function test_los_consumidores_usan_la_lista_activa(): void {
		foreach ( array( 'includes/Group_Email.php', 'includes/Reminders.php', 'includes/Reports.php', 'includes/Gradebook.php' ) as $fichero ) {
			$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $fichero ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del propio repo.

			$this->assertStringContainsString( 'Roster::active_students(', $fuente, $fichero );
			$this->assertStringNotContainsString( 'Roster::students(', $fuente, $fichero );
		}
	}
}

<?php
/**
 * Papelera y restauración de una matrícula con la primitiva de plazas de Core (H-053).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Matricula;
use Convoca\Courses\Enrollment;
use PHPUnit\Framework\TestCase;

/**
 * La plaza se libera al mandar a la papelera y se confirma al restaurar.
 */
final class PapeleraPlazasTest extends TestCase {

	/**
	 * Prepara el arnés con una matrícula activa con plaza enlazada.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_test_meta']       = array(
			500 => array(
				'_convoca_estado'   => 'activa',
				'_convoca_plaza_id' => 77,
				'_convoca_curso_id' => 40,
			),
		);
		$GLOBALS['convoca_test_post_types'] = array( 500 => CPT_Matricula::TYPE );
		$GLOBALS['convoca_test_plazas']     = array();
		require_once dirname( __DIR__ ) . '/StubPlazas.php';
	}

	/**
	 * Mandar la matrícula a la papelera libera la plaza de Core.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_al_papelera_libera_la_plaza(): void {
		Enrollment::al_papelera( 500 );

		$this->assertSame( array( array( 'liberar', 77 ) ), $GLOBALS['convoca_test_plazas'] );
	}

	/**
	 * Restaurar la matrícula vuelve a confirmar la plaza.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_al_restaurar_confirma_la_plaza(): void {
		Enrollment::al_papelera( 500 );
		$GLOBALS['convoca_test_plazas'] = array();

		Enrollment::al_restaurar( 500 );

		$this->assertSame( array( array( 'confirmar', 77 ) ), $GLOBALS['convoca_test_plazas'] );
	}
}

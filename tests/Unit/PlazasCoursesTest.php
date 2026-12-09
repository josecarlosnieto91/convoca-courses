<?php
/**
 * Puente de plazas de `courses` (core#140).
 *
 * Aquí se acredita la regla de oro: **sin Core el plugin no cambia de comportamiento**. La delegación con
 * Core delante se verifica en la demo con el motor real, porque el doble de este arnés no ejecuta SQL.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses\Tests\Unit;

use Convoca\Courses\Plazas_Courses;
use PHPUnit\Framework\TestCase;

/**
 * Puente de plazas de `courses`.
 */
class PlazasCoursesTest extends TestCase {

	/** Sin Core no hay primitiva. */
	public function test_sin_core_no_hay_primitiva(): void {
		$this->assertFalse( Plazas_Courses::disponible(), 'en este arnés no se carga Convoca Core' );
	}

	/** Sin Core ningún curso está dado de alta en la tabla. */
	public function test_sin_core_ningun_curso_esta_inicializado(): void {
		$this->assertFalse( Plazas_Courses::inicializada( 12 ) );
		$this->assertNull( Plazas_Courses::libres( 12 ), 'sin tabla no se opina del aforo' );
	}

	/** Sin Core las operaciones del puente no hacen nada. */
	public function test_sin_core_las_operaciones_no_hacen_nada(): void {
		$this->assertNull( Plazas_Courses::fijar_aforo( 12, 20 ), 'no se fija aforo sin primitiva' );
		$this->assertNull( Plazas_Courses::reservar_para( 40 ) );
		$this->assertNull( Plazas_Courses::confirmar_de( 40 ) );
		$this->assertNull( Plazas_Courses::liberar_de( 40 ) );
	}

	/** Una matrícula sin plaza enlazada no tiene nada que mover. */
	public function test_sin_plaza_enlazada_no_se_toca_nada(): void {
		$this->assertSame( 0, Plazas_Courses::plaza_de( 40 ), 'sin enlace no hay plaza' );
	}
}

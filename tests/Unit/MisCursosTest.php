<?php
/**
 * «Mis cursos»: la página que enseña las matrículas de quien tiene la sesión abierta (courses#100).
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Base;
use Convoca\Courses\CPT_Curso;
use Convoca\Courses\CPT_Matricula;
use Convoca\Courses\Identidad;
use Convoca\Courses\Mis_Cursos;

/**
 * Listado de cursos del alumnado.
 */
final class MisCursosTest extends \PHPUnit\Framework\TestCase {

	/**
	 * Estado previo de los dobles, para dejarlo como estaba.
	 *
	 * @var array<string, mixed>
	 */
	private array $previo = array();

	/**
	 * Guarda el estado de los dobles antes de cada prueba.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->previo = array(
			'tipos'   => $GLOBALS['convoca_test_post_types'] ?? array(),
			'estados' => $GLOBALS['convoca_test_post_status'] ?? array(),
			'meta'    => $GLOBALS['convoca_test_meta'] ?? array(),
			'titulos' => $GLOBALS['convoca_courses_titulos'] ?? array(),
			'cookie'  => $_COOKIE,
			'opcion'  => $GLOBALS['convoca_test_options'] ?? array(),
			'posts'   => $GLOBALS['convoca_test_posts'] ?? array(),
			'usuario' => $GLOBALS['convoca_courses_user_id'] ?? null,
		);
	}

	/**
	 * Devuelve los dobles a su sitio.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		$GLOBALS['convoca_test_post_types']  = $this->previo['tipos'];
		$GLOBALS['convoca_test_post_status'] = $this->previo['estados'];
		$GLOBALS['convoca_test_meta']        = $this->previo['meta'];
		$GLOBALS['convoca_courses_titulos']  = $this->previo['titulos'];
		$GLOBALS['convoca_test_options']     = $this->previo['opcion'];
		$GLOBALS['convoca_test_posts']       = $this->previo['posts'];
		$_COOKIE                             = $this->previo['cookie'];

		if ( null === $this->previo['usuario'] ) {
			unset( $GLOBALS['convoca_courses_user_id'] );
		} else {
			$GLOBALS['convoca_courses_user_id'] = $this->previo['usuario'];
		}

		parent::tearDown();
	}

	/**
	 * Abre una sesión de alumnado de verdad: identidad creada y cookie firmada.
	 *
	 * @return int Identidad.
	 */
	private function sesion(): int {
		$identidad = Identidad::alta( 'alumna.qa@example.test' );
		$expira    = time() + 3600;

		$_COOKIE[ Identidad::COOKIE ] = $identidad . '|' . $expira . '|' . Identidad::firma_cookie( $identidad, $expira );

		return $identidad;
	}

	/**
	 * Sin sesión no hay nada que enseñar: se explica y se lleva al acceso.
	 */
	public function test_sin_sesion_invita_a_entrar(): void {
		unset( $_COOKIE[ Identidad::COOKIE ] );

		$html = Mis_Cursos::render();

		$this->assertStringContainsString( 'Entra con tu correo', $html );
		$this->assertStringContainsString( 'Acceder', $html );
	}

	/**
	 * Con una matrícula, el curso sale con su título y su acción; y solo ese.
	 */
	public function test_con_matricula_ensena_su_curso(): void {
		$identidad = $this->sesion();

		$GLOBALS['convoca_test_post_types']  = array(
			500 => CPT_Curso::TYPE,
			901 => CPT_Curso::TYPE,
			900 => CPT_Matricula::TYPE,
		);
		$GLOBALS['convoca_test_post_status'] = array(
			500 => 'publish',
			901 => 'publish',
			900 => 'publish',
		);
		$GLOBALS['convoca_test_meta']        = array(
			900 => array(
				Identidad::META_MATRICULA               => $identidad,
				CPT_Matricula::META_PREFIX . 'curso_id' => 500,
			),
		);
		$GLOBALS['convoca_courses_titulos']  = array(
			500 => 'Curso básico de formación ambiental',
			901 => 'Curso que no es suyo',
		);
		// El estado real lo lee `get_post_status()` del doble desde `convoca_test_posts`.
		$GLOBALS['convoca_test_posts'] = array(
			500 => (object) array(
				'ID'          => 500,
				'post_type'   => CPT_Curso::TYPE,
				'post_status' => 'publish',
			),
			900 => (object) array(
				'ID'          => 900,
				'post_type'   => CPT_Matricula::TYPE,
				'post_status' => 'publish',
			),
		);

		$html = Mis_Cursos::render();

		$this->assertStringContainsString( 'Curso básico de formación ambiental', $html, 'su curso' );
		$this->assertStringNotContainsString( 'Curso que no es suyo', $html, 'los de los demás no salen' );
		$this->assertStringContainsString( 'Continuar', $html );
		$this->assertStringContainsString( '?p=500', $html, 'el enlace es al curso, no al catálogo' );
	}

	/**
	 * Con sesión de WordPress, sus matrículas salen aunque no haya identidad (courses#113).
	 */
	public function test_con_usuario_de_wordpress_ensena_sus_matriculas(): void {
		unset( $_COOKIE[ Identidad::COOKIE ] );
		$GLOBALS['convoca_courses_user_id'] = 29;

		$GLOBALS['convoca_test_post_types']  = array(
			500 => CPT_Curso::TYPE,
			900 => CPT_Matricula::TYPE,
		);
		$GLOBALS['convoca_test_post_status'] = array(
			500 => 'publish',
			900 => 'publish',
		);
		$GLOBALS['convoca_test_meta']        = array(
			900 => array(
				CPT_Base::META_PREFIX . 'curso_id' => 500,
				CPT_Base::META_PREFIX . 'user_id'  => 29,
				CPT_Base::META_PREFIX . 'estado'   => 'completada',
			),
		);
		$GLOBALS['convoca_courses_titulos']  = array( 500 => 'Curso con matrícula de usuario' );
		$GLOBALS['convoca_test_posts']       = array(
			500 => (object) array(
				'ID'          => 500,
				'post_type'   => CPT_Curso::TYPE,
				'post_status' => 'publish',
			),
			900 => (object) array(
				'ID'          => 900,
				'post_type'   => CPT_Matricula::TYPE,
				'post_status' => 'publish',
			),
		);

		$html = Mis_Cursos::render();

		$this->assertStringContainsString( 'Curso con matrícula de usuario', $html );
		$this->assertStringContainsString( 'Continuar', $html );
		$this->assertStringNotContainsString( 'Entra con tu correo', $html, 'con sesión de WordPress no se le manda al acceso por correo' );
	}

	/**
	 * Sin matrículas no hay tarjeta, y se manda al catálogo.
	 */
	public function test_sin_matriculas_manda_al_catalogo(): void {
		$this->sesion();

		$GLOBALS['convoca_test_post_types']  = array();
		$GLOBALS['convoca_test_post_status'] = array();
		$GLOBALS['convoca_test_meta']        = array();

		$html = Mis_Cursos::render();

		$this->assertStringContainsString( 'Todavía no estás matriculado', $html );
		$this->assertStringContainsString( 'Ver los cursos disponibles', $html );
	}
}

<?php
/**
 * Ficha del curso: avisos, encabezados, tipos de lección y temario sin duplicar.
 *
 * Cubre los hallazgos de UX de la ficha del curso (courses#112, #116, #117, #118, #127).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Certificate;
use Convoca\Courses\CPT_Leccion;
use Convoca\Courses\Handlers;
use PHPUnit\Framework\TestCase;

/**
 * Plantilla `curso.php` y sus piezas.
 */
final class FichaUXTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$_GET                                = array();
		$GLOBALS['convoca_courses_singular'] = '';
		Handlers::reset_notice_once();
	}

	/**
	 * Limpia tras el caso.
	 */
	protected function tearDown(): void {
		$_GET                                = array();
		$GLOBALS['convoca_courses_singular'] = '';
		Handlers::reset_notice_once();
	}

	/**
	 * Pinta la ficha con los datos mínimos.
	 *
	 * @param array<string, mixed> $extra Variables que cambian el caso.
	 * @return string
	 */
	private function ficha( array $extra = array() ): string {
		return Certificate::render_template(
			'curso.php',
			array_merge(
				array(
					'course_id'         => 7,
					'title'             => 'Curso de prueba',
					'content'           => '',
					'price'             => '',
					'seats'             => 10,
					'enrolled'          => true,
					'progress'          => array(
						'done'    => 1,
						'total'   => 2,
						'percent' => 50,
					),
					'certificate'       => true,
					'cert_codigo'       => '',
					'cert_pdf_url'      => '',
					'cert_verify_url'   => '',
					'modules'           => array(),
					'logged_in'         => true,
					'enroll_url'        => 'https://ejemplo.test/wp-admin/admin-post.php',
					'enroll_nonce'      => 'nonce',
					'needs_payment'     => false,
					'enrollment_status' => '',
					'payment_url'       => '',
					'receipt_url'       => '',
					'mostrar_temario'   => true,
					'mostrar_progreso'  => true,
				),
				$extra
			),
			false
		);
	}

	/**
	 * Un módulo con una lección.
	 *
	 * @param string $url    URL de la lección.
	 * @param bool   $locked Si está bloqueada.
	 * @return array<int, array<string, mixed>>
	 */
	private function modulo( string $url, bool $locked ): array {
		return array(
			array(
				'id'      => 20,
				'title'   => 'Módulo uno',
				'content' => '',
				'lessons' => array(
					array(
						'id'        => 30,
						'title'     => 'Lección uno',
						'type'      => 'pdf',
						'duration'  => 0,
						'completed' => false,
						'locked'    => $locked,
						'number'    => 1,
						'url'       => $url,
					),
				),
			),
		);
	}

	/**
	 * La redirección de una lección sin matrícula deja de ser un callejón sin salida: la ficha lo dice.
	 */
	public function test_la_ficha_muestra_el_aviso_de_leccion_sin_matricula(): void {
		$_GET['convoca_aviso'] = 'sin_matricula';

		$html = $this->ficha();

		$this->assertStringContainsString( 'necesitas matricularte en el curso', $html );
		$this->assertStringContainsString( 'role="alert"', $html );
	}

	/**
	 * Y el de una lección que todavía está bloqueada por las anteriores.
	 */
	public function test_la_ficha_muestra_el_aviso_de_leccion_bloqueada(): void {
		$_GET['convoca_aviso'] = 'bloqueada';

		$this->assertStringContainsString( 'se abre cuando completes las anteriores', $this->ficha() );
	}

	/**
	 * Un aviso de `convoca_msg` se pinta una sola vez aunque la página tenga varios shortcodes.
	 */
	public function test_el_aviso_de_url_se_pinta_una_sola_vez(): void {
		$_GET['convoca_msg'] = 'completed';

		$primera = Handlers::notice_once();
		$segunda = Handlers::notice_once();

		$this->assertSame( 'Lección marcada como completada.', $primera );
		$this->assertSame( '', $segunda, 'la segunda plantilla de la página no lo repite' );
	}

	/**
	 * El tipo de lección se ve con su nombre, no con el slug interno.
	 */
	public function test_el_tipo_de_leccion_sale_traducido(): void {
		$this->assertSame( 'PDF', CPT_Leccion::type_label( 'pdf' ) );
		$this->assertSame( 'Adjunto', CPT_Leccion::type_label( 'adjunto' ) );
		$this->assertSame( 'Vídeo', CPT_Leccion::type_label( 'video' ) );
		$this->assertSame( 'Texto', CPT_Leccion::type_label( 'texto' ) );
		$this->assertSame( 'Texto', CPT_Leccion::type_label( 'inventado' ) );
	}

	/**
	 * La ficha pinta el tipo legible y no el slug.
	 */
	public function test_la_ficha_usa_el_tipo_legible(): void {
		$html = $this->ficha( array( 'modules' => $this->modulo( 'https://ejemplo.test/leccion-30/', false ) ) );

		$this->assertStringContainsString( '<span class="convoca-courses__lesson-type">PDF</span>', $html );
	}

	/**
	 * Los encabezados de la ficha son H2 de bloque y H3 de módulo; el título del curso, encabezado.
	 */
	public function test_jerarquia_de_encabezados(): void {
		$html = $this->ficha( array( 'modules' => $this->modulo( '', false ) ) );

		$this->assertStringContainsString( '<h2 class="convoca-courses__subtitle">Contenido del curso</h2>', $html );
		$this->assertStringContainsString( '<h3>Módulo uno</h3>', $html );
		$this->assertStringNotContainsString( '<h4', $html );
		$this->assertStringContainsString( '<h2 class="convoca-courses__title">Curso de prueba</h2>', $html );
	}

	/**
	 * El temario enlaza las lecciones disponibles y no enlaza las bloqueadas.
	 */
	public function test_el_temario_enlaza_solo_las_lecciones_disponibles(): void {
		$abierta   = $this->ficha( array( 'modules' => $this->modulo( 'https://ejemplo.test/leccion-30/', false ) ) );
		$bloqueada = $this->ficha( array( 'modules' => $this->modulo( 'https://ejemplo.test/leccion-30/', true ) ) );

		$this->assertStringContainsString( 'href="https://ejemplo.test/leccion-30/"', $abierta );
		$this->assertStringNotContainsString( 'href="https://ejemplo.test/leccion-30/"', $bloqueada );
	}

	/**
	 * Con `resumen="no"` (ficha completa) no se repiten el temario ni la barra de progreso.
	 */
	public function test_sin_resumen_no_se_repiten_temario_ni_progreso(): void {
		$html = $this->ficha(
			array(
				'modules'          => $this->modulo( '', false ),
				'mostrar_temario'  => false,
				'mostrar_progreso' => false,
			)
		);

		$this->assertStringNotContainsString( 'Contenido del curso', $html );
		$this->assertStringNotContainsString( 'lecciones completadas', $html );
	}
}

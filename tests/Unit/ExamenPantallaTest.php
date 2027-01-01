<?php
/**
 * Pantalla del examen: sin intento en blanco, sin «Abrir examen» tras aprobar y resultado anunciado.
 *
 * Cubre courses#114 de la plantilla `examen.php`.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Certificate;
use PHPUnit\Framework\TestCase;

/**
 * Estados y accesibilidad de la plantilla del examen.
 */
final class ExamenPantallaTest extends TestCase {

	/**
	 * Datos base del examen (los que documenta la plantilla).
	 *
	 * @param array<string, mixed> $extra Variables del caso.
	 * @return string
	 */
	private function examen( array $extra = array() ): string {
		return Certificate::render_template(
			'examen.php',
			array_merge(
				array(
					'exam_id'       => 5,
					'course_id'     => 3,
					'title'         => 'Examen final',
					'intro'         => '',
					'enrolled'      => true,
					'manage'        => false,
					'logged_in'     => true,
					'can_take'      => true,
					'expired'       => false,
					'min_score'     => 50.0,
					'time_limit'    => 0,
					'feedback'      => 'al_cerrar',
					'attempts_used' => 1,
					'attempts_left' => 2,
					'attempts_max'  => 3,
					'open'          => null,
					'questions'     => array(),
					'attempts'      => array(),
					'best'          => 100.0,
					'passed'        => false,
					'open_url'      => 'https://ejemplo.test/wp-admin/admin-post.php',
					'open_nonce'    => 'nonce',
					'course_url'    => 'https://ejemplo.test/cursos/prueba/',
					'notice'        => '',
					'result'        => null,
				),
				$extra
			),
			false
		);
	}

	/**
	 * Una pregunta de opción única.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function pregunta(): array {
		return array(
			array(
				'id'        => 11,
				'enunciado' => '¿Cuál es la correcta?',
				'tipo'      => 'unica',
				'puntos'    => 1.0,
				'opciones'  => array(
					0 => 'Sí',
					1 => 'No',
				),
			),
		);
	}

	/**
	 * Tras aprobar no se sigue ofreciendo «Abrir examen».
	 */
	public function test_aprobado_no_ofrece_abrir_examen(): void {
		$html = $this->examen( array( 'passed' => true ) );

		$this->assertStringNotContainsString( 'Abrir examen', $html );
		$this->assertStringContainsString( 'Has aprobado este examen', $html );
	}

	/**
	 * Sin aprobar, el botón sigue ahí.
	 */
	public function test_sin_aprobar_ofrece_abrir_examen(): void {
		$this->assertStringContainsString( 'Abrir examen', $this->examen() );
	}

	/**
	 * Con un intento en curso no se pinta el resultado de otro intento debajo del formulario.
	 */
	public function test_con_intento_abierto_no_se_pinta_otro_resultado(): void {
		$html = $this->examen(
			array(
				'open'      => array( 'id' => 9 ),
				'questions' => $this->pregunta(),
				'result'    => array(
					'estado'     => 'enviado',
					'puntuacion' => 0.0,
					'aprobado'   => false,
					'detalle'    => array(),
				),
			)
		);

		$this->assertStringContainsString( 'Enviar examen', $html );
		$this->assertStringNotContainsString( 'Resultado del intento', $html );
	}

	/**
	 * El resultado se anuncia en una región viva.
	 */
	public function test_el_resultado_se_anuncia(): void {
		$html = $this->examen(
			array(
				'result' => array(
					'estado'     => 'enviado',
					'puntuacion' => 100.0,
					'aprobado'   => true,
					'detalle'    => array(),
				),
			)
		);

		$this->assertMatchesRegularExpression( '/convoca-courses-exam__result[^>]*role="status"/', $html );
	}

	/**
	 * Los campos de opción única llevan `required`; los de opción múltiple, no (marcar todas no es
	 * obligatorio).
	 */
	public function test_opcion_unica_lleva_required(): void {
		$unica = $this->examen(
			array(
				'open'      => array( 'id' => 9 ),
				'questions' => $this->pregunta(),
			)
		);

		$this->assertStringContainsString( 'required', $unica );

		$multiple            = $this->pregunta();
		$multiple[0]['tipo'] = 'multiple';
		$multi               = $this->examen(
			array(
				'open'      => array( 'id' => 9 ),
				'questions' => $multiple,
			)
		);

		$this->assertStringNotContainsString( 'required', $multi );
	}

	/**
	 * La tabla de intentos tiene título para lector de pantalla y se puede enfocar al desplazarse.
	 */
	public function test_la_tabla_de_intentos_es_accesible(): void {
		$html = $this->examen(
			array(
				'attempts' => array(
					array(
						'intento'      => 1,
						'terminado_en' => '2027-01-01 12:13:35',
						'puntuacion'   => 100.0,
						'aprobado'     => true,
						'estado'       => 'enviado',
					),
				),
			)
		);

		$this->assertStringContainsString( '<caption class="screen-reader-text">Intentos de este examen</caption>', $html );
		$this->assertStringContainsString( 'tabindex="0"', $html );
		$this->assertStringNotContainsString( '2027-01-01 12:13:35', $html, 'la fecha sale formateada, no en ISO' );
	}
}

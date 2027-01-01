<?php
/**
 * El aviso de la URL (`convoca_msg`) se anuncia como región viva en todas las plantillas.
 *
 * Cubre courses#117: además de la ficha (`curso.php`) y la lección (`leccion.php`), las plantillas de
 * examen, tareas y notas pintan el aviso con `role="status"` y una sola vez por página.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Certificate;
use Convoca\Courses\Handlers;
use PHPUnit\Framework\TestCase;

/**
 * Rol del aviso de URL en examen, tareas y notas.
 */
final class AvisoRolStatusTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$_GET = array();
		Handlers::reset_notice_once();
	}

	/**
	 * Limpia tras el caso.
	 */
	protected function tearDown(): void {
		$_GET = array();
		Handlers::reset_notice_once();
	}

	/**
	 * Variables mínimas para pintar cada plantilla del alumnado.
	 *
	 * @param string $plantilla Plantilla a pintar.
	 * @param string $notice    Aviso que recibe la plantilla.
	 * @return array<string, mixed>
	 */
	private function vars( string $plantilla, string $notice ): array {
		if ( 'examen.php' === $plantilla ) {
			return array(
				'exam_id'       => 20,
				'course_id'     => 13,
				'title'         => 'Examen de prueba',
				'intro'         => '',
				'enrolled'      => true,
				'manage'        => false,
				'logged_in'     => true,
				'can_take'      => true,
				'expired'       => false,
				'min_score'     => 50,
				'time_limit'    => 15,
				'feedback'      => 'al_corregir',
				'attempts_used' => 0,
				'attempts_left' => 3,
				'attempts_max'  => 3,
				'open'          => null,
				'questions'     => array(),
				'attempts'      => array(),
				'best'          => null,
				'passed'        => false,
				'open_url'      => 'https://ejemplo.test/wp-admin/admin-post.php',
				'open_nonce'    => 'nonce',
				'course_url'    => 'https://ejemplo.test/curso/',
				'notice'        => $notice,
				'result'        => null,
			);
		}

		if ( 'tareas.php' === $plantilla ) {
			return array(
				'course_id'  => 13,
				'title'      => 'Curso de prueba',
				'logged_in'  => true,
				'enrolled'   => true,
				'can_submit' => true,
				'manage'     => false,
				'tasks'      => array(),
				'form_url'   => 'https://ejemplo.test/wp-admin/admin-post.php',
				'notice'     => $notice,
			);
		}

		return array(
			'course_id' => 13,
			'logged_in' => true,
			'enrolled'  => true,
			'pieces'    => array(
				array(
					'titulo' => 'Tarea uno',
					'tipo'   => 'tarea',
					'peso'   => 100.0,
					'nota'   => 8.5,
				),
			),
			'final'     => 8.5,
			'weight'    => 100.0,
			'minimum'   => 5.0,
			'passed'    => true,
			'complete'  => true,
			'notice'    => $notice,
		);
	}

	/**
	 * #117: cada plantilla pinta su aviso en un `div` con `role="status"` y no lo duplica.
	 */
	public function test_examen_tareas_y_notas_anuncian_el_aviso_como_estado(): void {
		$casos = array(
			'examen.php' => array( 'exam_sent', 'Examen enviado y corregido.' ),
			'tareas.php' => array( 'task_sent', 'Tarea entregada.' ),
			'notas.php'  => array( 'exam_sent', 'Examen enviado y corregido.' ),
		);

		foreach ( $casos as $plantilla => $caso ) {
			list( $clave, $esperado ) = $caso;

			$_GET['convoca_msg'] = $clave;
			Handlers::reset_notice_once();

			$notice = Handlers::notice_once();
			$this->assertSame( $esperado, $notice, $plantilla . ': el aviso sale del mensaje de la URL' );

			$html = Certificate::render_template( $plantilla, $this->vars( $plantilla, $notice ), false );

			$this->assertStringContainsString(
				'<div class="convoca-courses-notice" role="status">',
				$html,
				$plantilla . ': el aviso es una región viva'
			);
			$this->assertStringContainsString( $esperado, $html, $plantilla . ': pinta el texto del aviso' );
			$this->assertSame(
				1,
				substr_count( $html, 'class="convoca-courses-notice"' ),
				$plantilla . ': un solo aviso en la plantilla'
			);
			$this->assertSame( '', Handlers::notice_once(), $plantilla . ': el aviso no se repite' );
		}
	}

	/**
	 * #117: dos plantillas en la misma página solo pinta una vez el aviso.
	 */
	public function test_dos_plantillas_en_la_misma_pagina_pintan_un_solo_aviso(): void {
		$_GET['convoca_msg'] = 'exam_sent';

		$examen = Certificate::render_template( 'examen.php', $this->vars( 'examen.php', Handlers::notice_once() ), false );
		$notas  = Certificate::render_template( 'notas.php', $this->vars( 'notas.php', Handlers::notice_once() ), false );

		$this->assertStringContainsString( 'role="status"', $examen );
		$this->assertSame( 1, substr_count( $examen . $notas, 'class="convoca-courses-notice"' ) );
		$this->assertStringNotContainsString( 'convoca-courses-notice', $notas );
	}
}

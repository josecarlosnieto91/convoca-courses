<?php
/**
 * Dependencia de Dompdf: documentada y avisada si falta (H-171).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Certificate;
use Convoca\Courses\Settings;
use PHPUnit\Framework\TestCase;

/**
 * Sin Dompdf los PDF no se generan; el panel tiene que decirlo.
 */
final class DompdfDependenciaTest extends TestCase {

	/**
	 * Estado previo de los dobles, para no contaminar otras pruebas.
	 *
	 * @var array<string, mixed>
	 */
	private array $previo = array();

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$this->previo                        = array(
			'caps'     => $GLOBALS['convoca_test_caps'] ?? null,
			'acciones' => $GLOBALS['convoca_courses_acciones'] ?? null,
		);
		$GLOBALS['convoca_test_caps']        = array( 'convoca_manage_courses' => true );
		$GLOBALS['convoca_courses_acciones'] = array();
	}

	/**
	 * Restaura el estado previo.
	 */
	protected function tearDown(): void {
		if ( null === $this->previo['caps'] ) {
			unset( $GLOBALS['convoca_test_caps'] );
		} else {
			$GLOBALS['convoca_test_caps'] = $this->previo['caps'];
		}
		if ( null === $this->previo['acciones'] ) {
			unset( $GLOBALS['convoca_courses_acciones'] );
		} else {
			$GLOBALS['convoca_courses_acciones'] = $this->previo['acciones'];
		}
	}

	/**
	 * El plugin expone si Dompdf está disponible.
	 */
	public function test_dompdf_disponible_detecta_la_libreria(): void {
		$this->assertFalse( Certificate::dompdf_disponible(), 'en este arnés no se carga Core con Dompdf' );
	}

	/**
	 * La pantalla de salud/administración registra el aviso visible.
	 */
	public function test_registra_el_aviso_en_administracion(): void {
		Settings::register();

		$this->assertArrayHasKey( 'admin_notices', $GLOBALS['convoca_courses_acciones'] );
	}

	/**
	 * Si falta Dompdf, el aviso dice qué falla y qué hacer.
	 */
	public function test_avisa_si_falta_dompdf(): void {
		ob_start();
		Settings::aviso_dompdf();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'notice-warning', $html );
		$this->assertStringContainsString( 'Dompdf', $html );
	}

	/**
	 * La dependencia de Core queda documentada en readme.
	 */
	public function test_la_dependencia_esta_documentada(): void {
		$readme = (string) file_get_contents( dirname( __DIR__, 2 ) . '/readme.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero del repo.

		$this->assertStringContainsString( 'Dompdf', $readme );
		$this->assertStringContainsString( 'Convoca Core', $readme );
	}
}

<?php
/**
 * El paquete de distribución no lleva artefactos de taller (H-167).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Comprueba las exclusiones de `.distignore` con la misma lógica del empaquetador.
 */
final class EmpaquetadoLimpioTest extends TestCase {

	/**
	 * Patrones de `.distignore` sin comentarios.
	 *
	 * @return array<int, string>
	 */
	private function patrones(): array {
		$lineas   = file( dirname( __DIR__, 2 ) . '/.distignore', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
		$patrones = array();
		foreach ( (array) $lineas as $linea ) {
			$linea = trim( (string) $linea );
			if ( '' !== $linea && '#' !== $linea[0] ) {
				$patrones[] = $linea;
			}
		}
		return $patrones;
	}

	/**
	 * Reproduce la decisión de `included()` de `bin/pack-plugin.py`.
	 *
	 * @param string             $relativo Ruta relativa.
	 * @param array<int, string> $patrones Patrones.
	 * @return bool True si viaja en el paquete.
	 */
	private function viaja( string $relativo, array $patrones ): bool {
		$primero = explode( '/', $relativo )[0];

		foreach ( $patrones as $patron ) {
			$p = rtrim( $patron, '/' );
			if ( $p === $relativo ) {
				return false;
			}
			if ( str_ends_with( $p, '/*' ) && str_starts_with( $relativo, substr( $p, 0, -2 ) . '/' ) ) {
				return false;
			}
			if ( ! str_contains( $p, '/' ) && fnmatch( $p, $primero ) ) {
				return false;
			}
			if ( str_contains( $p, '/' ) && fnmatch( $relativo, $p ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Los cuatro artefactos citados por la auditoría no pueden viajar en el ZIP.
	 */
	public function test_los_artefactos_de_taller_no_viajan_en_el_paquete(): void {
		$patrones = $this->patrones();

		foreach ( array(
			'.hermes/plans/2026-11-12_000144-courses-pro-registro-scorm-informes-encuesta.md',
			'.commitlintrc.json',
			'cliff.toml',
			'.coverage-floor',
			'.editorconfig',
		) as $ruta ) {
			$this->assertFalse( $this->viaja( $ruta, $patrones ), $ruta . ' no debería viajar en el paquete' );
		}
	}
}

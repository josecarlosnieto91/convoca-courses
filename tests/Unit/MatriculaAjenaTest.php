<?php
/**
 * Un POST con el correo de otra persona no puede reescribir su matrícula.
 *
 * Auditoría 2026-12 (courses#78): el formulario de matrícula por identidad no verifica el correo
 * antes de actuar; con el email de la víctima y el curso se añadía a su matrícula una prueba de
 * renuncia al desistimiento y se cambiaban su NIF y razón social de factura. Ahora, si la
 * matrícula ya existe, no se escribe nada: se reenvía el acceso y se vuelve con el aviso.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Base;
use Convoca\Courses\CPT_Matricula;
use Convoca\Courses\Identidad;
use Convoca\Courses\Matricula_Identidad;
use PHPUnit\Framework\TestCase;

/**
 * Un tercero no puede reescribir la matrícula de otra persona.
 */
class MatriculaAjenaTest extends TestCase {

	/**
	 * Base de datos previa.
	 *
	 * @var mixed
	 */
	private $wpdb_previo = null;

	/**
	 * Prepara el caso con una identidad y su matrícula ya existentes.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_courses_opciones'] = array();
		$GLOBALS['convoca_test_posts']       = array();
		$GLOBALS['convoca_test_meta']        = array();
		$GLOBALS['convoca_test_post_types']  = array();
		$GLOBALS['convoca_courses_nonce_ok'] = 1;

		$this->wpdb_previo = $GLOBALS['wpdb'] ?? null;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- doble de pruebas.
		$GLOBALS['wpdb'] = new WpdbDoble();

		$GLOBALS['wpdb']->filas['wp_convoca_identidades'][7] = array(
			'id'       => 7,
			'email'    => 'ana@example.com',
			'nombre'   => 'Ana',
			'telefono' => '',
			'dni'      => '',
		);

		$GLOBALS['convoca_test_posts'][10] = (object) array(
			'ID'          => 10,
			'post_type'   => 'convoca_curso',
			'post_status' => 'publish',
			'post_title'  => 'Curso de setas',
		);

		$GLOBALS['convoca_test_post_types'][44]                                 = CPT_Matricula::TYPE;
		$GLOBALS['convoca_test_meta'][44][ CPT_Base::META_PREFIX . 'curso_id' ] = '10';
		$GLOBALS['convoca_test_meta'][44][ CPT_Base::META_PREFIX . 'estado' ]   = 'activa';
		$GLOBALS['convoca_test_meta'][44][ Identidad::META_MATRICULA ]          = '7';

		$_POST = array(
			'email'          => 'ana@example.com',
			'nombre'         => 'Ana',
			'course'         => 10,
			'consentimiento' => '1',
			'mayor_14'       => '1',
			'factura'        => '1',
			'factura_nif'    => '12345678Z',
			'factura_razon'  => 'ACME SL',
			'_convoca_nonce' => 'nonce',
		);

		foreach ( array( 'Installer', 'CPT_Base', 'CPT_Curso', 'CPT_Matricula', 'Identidad', 'Condiciones', 'Documento', 'Enrollment', 'Cohorts', 'Certificate', 'Identidad_Acceso', 'Embudo', 'Matricula_Identidad' ) as $clase ) {
			$ruta = dirname( __DIR__, 2 ) . '/includes/' . $clase . '.php';
			if ( file_exists( $ruta ) ) {
				require_once $ruta;
			}
		}
	}

	/**
	 * Restaura la base de datos.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		if ( null === $this->wpdb_previo ) {
			unset( $GLOBALS['wpdb'] );
		} else {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- se restaura.
			$GLOBALS['wpdb'] = $this->wpdb_previo;
		}
		$_POST = array();
	}

	/**
	 * La matrícula pública tiene limitador: sin él, un script llena las plazas.
	 */
	public function test_el_limitador_corta_la_matricula_masiva(): void {
		$GLOBALS['convoca_courses_rate_ok']    = false;
		$GLOBALS['convoca_courses_rate_calls'] = array();
		$_POST['email']                        = 'nueva@example.com';

		try {
			Matricula_Identidad::procesar();
			$this->fail( 'Tenía que cortar por el limitador.' );
		} catch ( \RuntimeException $e ) {
			$this->assertStringContainsString( 'Demasiadas solicitudes', $e->getMessage() );
		}

		$this->assertSame( 'convoca_courses_matricula', $GLOBALS['convoca_courses_rate_calls'][0][0] ?? '' );
		unset( $GLOBALS['convoca_courses_rate_ok'], $GLOBALS['convoca_courses_rate_calls'] );
	}

	/**
	 * La matrícula existente no recibe consentimiento, renuncia ni factura de un tercero.
	 */
	public function test_un_post_con_el_correo_ajeno_no_toca_la_matricula(): void {
		try {
			Matricula_Identidad::procesar();
			$this->fail( 'Tenía que cortar con la matrícula existente.' );
		} catch ( \Convoca_Courses_Redirect $e ) {
			$this->assertStringContainsString( 'convoca_matricula=ok', $e->getMessage() );
		}

		$meta = $GLOBALS['convoca_test_meta'][44];

		$this->assertArrayNotHasKey( '_convoca_mayor_14', $meta, 'no se toca el consentimiento' );
		$this->assertArrayNotHasKey( '_convoca_factura_nif', $meta, 'no se toca la factura' );
		$this->assertArrayNotHasKey( '_convoca_factura_razon', $meta );
		foreach ( array_keys( $meta ) as $clave ) {
			$this->assertStringNotContainsString( 'condiciones', (string) $clave, 'no se registra una aceptación ajena' );
		}
	}
}

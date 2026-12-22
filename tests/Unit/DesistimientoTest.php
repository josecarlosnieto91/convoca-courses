<?php
/**
 * Desistimiento sin cuenta.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Condiciones;
use Convoca\Courses\CPT_Base;
use Convoca\Courses\CPT_Matricula;
use Convoca\Courses\Desistimiento;
use Convoca\Courses\Entidad;
use PHPUnit\Framework\TestCase;

/**
 * Enlace firmado, corte de acceso y prueba archivada.
 */
final class DesistimientoTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_test_meta']        = array();
		$GLOBALS['convoca_test_opciones']    = array();
		$GLOBALS['convoca_courses_opciones'] = array();
		$GLOBALS['convoca_courses_titulos']  = array();
		$GLOBALS['convoca_courses_usuarios'] = array();
		if ( isset( $GLOBALS['wpdb'] ) ) {
			$GLOBALS['wpdb']->filas = array();
		}
		$_GET  = array();
		$_POST = array();
	}

	/**
	 * Un token recién firmado se acepta.
	 */
	public function test_token_valido(): void {
		$this->assertTrue( Desistimiento::verificar( 42, Desistimiento::token( 42 ) ) );
	}

	/**
	 * El token de una matrícula no vale para otra.
	 */
	public function test_token_de_otra_matricula_no_vale(): void {
		$this->assertFalse( Desistimiento::verificar( 43, Desistimiento::token( 42 ) ) );
	}

	/**
	 * Un token manipulado se rechaza.
	 */
	public function test_token_manipulado_se_rechaza(): void {
		$token = Desistimiento::token( 42 );
		$roto  = substr( $token, 0, -1 ) . ( 'a' === substr( $token, -1 ) ? 'b' : 'a' );

		$this->assertFalse( Desistimiento::verificar( 42, $roto ) );
	}

	/**
	 * Un token caducado se rechaza.
	 */
	public function test_token_caducado_se_rechaza(): void {
		$expira   = time() - 100;
		$caducado = $expira . '.' . hash_hmac( 'sha256', '42|' . $expira, wp_salt( 'auth' ) );

		$this->assertFalse( Desistimiento::verificar( 42, $caducado ) );
	}

	/**
	 * Una matrícula sin token no da URL.
	 */
	public function test_sin_matricula_no_hay_url(): void {
		$this->assertSame( '', Desistimiento::url( 0 ) );
	}

	/**
	 * Una matrícula cancelada ya no admite desistimiento.
	 */
	public function test_una_cancelada_no_admite_desistimiento(): void {
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] = 'cancelada';

		$this->assertFalse( Desistimiento::disponible( 42 ) );
	}

	/**
	 * Quien renunció al desistimiento no puede ejercerlo.
	 */
	public function test_la_renuncia_cierra_el_desistimiento(): void {
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] = 'activa';
		$GLOBALS['convoca_test_meta'][42][ Condiciones::META_RENUNCIA ]       = '1';

		$this->assertFalse( Desistimiento::disponible( 42 ) );
	}

	/**
	 * Una matrícula activa sí admite desistimiento.
	 */
	public function test_una_activa_admite_desistimiento(): void {
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] = 'activa';

		$this->assertTrue( Desistimiento::disponible( 42 ) );
	}

	/**
	 * Solicitar archiva la prueba y **corta el acceso**.
	 */
	public function test_solicitar_corta_el_acceso(): void {
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] = 'activa';

		$mensaje = Desistimiento::solicitar( 42, Desistimiento::token( 42 ) );

		$this->assertStringContainsString( 'registrado', $mensaje );
		$this->assertSame( 'cancelada', $GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] );
		$this->assertSame( 'solicitado', $GLOBALS['convoca_test_meta'][42][ Desistimiento::META_ESTADO ] );

		$prueba = $GLOBALS['convoca_test_meta'][42][ Desistimiento::META_PRUEBA ];
		$this->assertIsArray( $prueba );
		$this->assertArrayHasKey( 'fecha', $prueba );
		$this->assertArrayHasKey( 'ip', $prueba );
		$this->assertArrayHasKey( 'navegador', $prueba );
		$this->assertArrayHasKey( 'texto', $prueba );
	}

	/**
	 * Sin token válido no se toca la matrícula.
	 */
	public function test_sin_token_no_se_cancela(): void {
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] = 'activa';

		Desistimiento::solicitar( 42, 'basura' );

		$this->assertSame( 'activa', $GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] );
	}

	/**
	 * El aviso a la entidad lleva el curso y el alumno recibe su confirmación.
	 */
	public function test_el_aviso_lleva_el_curso_y_llega_al_alumno(): void {
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ]   = 'activa';
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'curso_id' ] = '7';
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'importe' ]  = '25';
		$GLOBALS['convoca_test_meta'][42]['_convoca_identidad_id']              = '15';
		$GLOBALS['convoca_courses_titulos'][7]                                  = 'Curso de ejemplo';
		$GLOBALS['convoca_courses_opciones'][ Entidad::OPTION ]                 = array( 'email_desistimiento' => 'entidad@example.test' );
		$GLOBALS['wpdb']->filas         = array(
			array(
				'id'     => 15,
				'nombre' => 'Alumna de ejemplo',
				'email'  => 'alumna@example.test',
			),
		);
		\Convoca\Core\Mailer::$enviados = array();

		Desistimiento::solicitar( 42, Desistimiento::token( 42 ) );

		$this->assertCount( 2, \Convoca\Core\Mailer::$enviados, 'salen el aviso a la entidad y la confirmación al alumno' );
		$destinatarios = array_column( \Convoca\Core\Mailer::$enviados, 0 );
		sort( $destinatarios );
		$this->assertSame( array( 'alumna@example.test', 'entidad@example.test' ), $destinatarios );
		foreach ( \Convoca\Core\Mailer::$enviados as $enviado ) {
			$this->assertStringContainsString( 'Curso de ejemplo', (string) $enviado[2] );
		}
	}

	/**
	 * El aviso también llega al alumno con usuario de WordPress, que tampoco guarda correo en la matrícula.
	 */
	public function test_el_aviso_llega_a_una_matricula_con_usuario(): void {
		$GLOBALS['convoca_test_meta'][43][ CPT_Base::META_PREFIX . 'estado' ]   = 'activa';
		$GLOBALS['convoca_test_meta'][43][ CPT_Base::META_PREFIX . 'curso_id' ] = '7';
		$GLOBALS['convoca_test_meta'][43][ CPT_Base::META_PREFIX . 'user_id' ]  = '9';
		$GLOBALS['convoca_courses_titulos'][7]                                  = 'Curso de ejemplo';
		$GLOBALS['convoca_courses_usuarios'][9]                                 = (object) array(
			'display_name' => 'Alumno con cuenta',
			'user_email'   => 'concuenta@example.test',
		);
		$GLOBALS['convoca_courses_opciones'][ Entidad::OPTION ]                 = array();
		\Convoca\Core\Mailer::$enviados = array();

		Desistimiento::solicitar( 43, Desistimiento::token( 43 ) );

		$destinatarios = array_column( \Convoca\Core\Mailer::$enviados, 0 );
		$this->assertContains( 'concuenta@example.test', $destinatarios );
	}

	/**
	 * Una devolución completa cierra la matrícula del pago.
	 */
	public function test_la_devolucion_completa_marca_la_matricula(): void {
		$GLOBALS['convoca_test_post_types'][900]                                = CPT_Matricula::TYPE;
		$GLOBALS['convoca_test_meta'][900][ CPT_Base::META_PREFIX . 'pago_id' ] = '555';
		$GLOBALS['convoca_test_meta'][900][ CPT_Base::META_PREFIX . 'estado' ]  = 'activa';

		Desistimiento::al_devolver( 555, 100, false );

		$this->assertSame( 'devuelto', $GLOBALS['convoca_test_meta'][900][ Desistimiento::META_ESTADO ] );
		$this->assertSame( 'cancelada', $GLOBALS['convoca_test_meta'][900][ CPT_Base::META_PREFIX . 'estado' ] );
	}

	/**
	 * Una devolución parcial deja constancia pero no cancela el acceso.
	 */
	public function test_la_devolucion_parcial_no_cancela(): void {
		$GLOBALS['convoca_test_post_types'][901]                                = CPT_Matricula::TYPE;
		$GLOBALS['convoca_test_meta'][901][ CPT_Base::META_PREFIX . 'pago_id' ] = '556';
		$GLOBALS['convoca_test_meta'][901][ CPT_Base::META_PREFIX . 'estado' ]  = 'activa';

		Desistimiento::al_devolver( 556, 50, true );

		$this->assertSame( 'devuelto_parcial', $GLOBALS['convoca_test_meta'][901][ Desistimiento::META_ESTADO ] );
		$this->assertSame( 'activa', $GLOBALS['convoca_test_meta'][901][ CPT_Base::META_PREFIX . 'estado' ] );
	}

	/**
	 * Un pago que no es de ninguna matrícula no toca nada.
	 */
	public function test_un_pago_ajeno_no_rompe(): void {
		Desistimiento::al_devolver( 999999, 100, false );

		$this->assertArrayNotHasKey( 999999, $GLOBALS['convoca_test_meta'] );
	}

	/**
	 * El shortcode no pinta el botón con un token inválido.
	 */
	public function test_el_shortcode_rechaza_token_invalido(): void {
		$_GET = array(
			Desistimiento::PARAM       => '42',
			Desistimiento::PARAM_TOKEN => 'basura',
		);

		$html = Desistimiento::render();

		$this->assertStringContainsString( 'no es válido', $html );
		$this->assertStringNotContainsString( 'Desistir del curso', $html );
	}

	/**
	 * El shortcode pinta el botón con un token válido.
	 */
	public function test_el_shortcode_pinta_el_boton(): void {
		$GLOBALS['convoca_test_meta'][42][ CPT_Base::META_PREFIX . 'estado' ] = 'activa';
		$_GET = array(
			Desistimiento::PARAM       => '42',
			Desistimiento::PARAM_TOKEN => rawurlencode( Desistimiento::token( 42 ) ),
		);

		$html = Desistimiento::render();

		$this->assertStringContainsString( 'Desistir del curso', $html );
		$this->assertStringContainsString( 'pierdes el acceso', $html );
	}
}

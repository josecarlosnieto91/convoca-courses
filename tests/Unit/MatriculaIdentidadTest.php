<?php
/**
 * Matrícula con identidad propia: sin cuenta de WordPress.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\CPT_Base;
use Convoca\Courses\CPT_Curso;
use Convoca\Courses\CPT_Matricula;
use Convoca\Courses\Enrollment;
use Convoca\Courses\Identidad;
use PHPUnit\Framework\TestCase;

/**
 * Alta por identidad.
 */
final class MatriculaIdentidadTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_courses_opciones'] = array();
		$GLOBALS['convoca_test_posts']       = array();
		$GLOBALS['convoca_test_meta']        = array();
		$GLOBALS['convoca_test_post_types']  = array();

		$this->wpdb_previo = $GLOBALS['wpdb'] ?? null;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- doble de pruebas.
		$GLOBALS['wpdb'] = new WpdbDoble();
	}

	/**
	 * Restaura el estado.
	 */
	protected function tearDown(): void {
		if ( null === $this->wpdb_previo ) {
			unset( $GLOBALS['wpdb'] );
		} else {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- se restaura.
			$GLOBALS['wpdb'] = $this->wpdb_previo;
		}
	}

	/**
	 * Base de datos previa.
	 *
	 * @var mixed
	 */
	private $wpdb_previo = null;

	/**
	 * Un correo inválido no matricula a nadie.
	 */
	public function test_correo_invalido_no_matricula(): void {
		$resultado = Enrollment::enroll_por_identidad( 'no-es-correo', 'Ana', 10 );

		$this->assertInstanceOf( \WP_Error::class, $resultado );
	}

	/**
	 * La identidad guarda el nombre.
	 */
	public function test_la_identidad_guarda_el_nombre(): void {
		Identidad::alta( 'ana@ejemplo.test', 'Ana Pérez' );

		$fila = Identidad::por_email( 'ana@ejemplo.test' );

		$this->assertSame( 'Ana Pérez', $fila['nombre'] );
	}

	/**
	 * La matrícula guarda el vínculo con la identidad.
	 */
	public function test_la_matricula_guarda_el_vinculo(): void {
		$this->assertSame( '_convoca_identidad_id', Identidad::META_MATRICULA );
	}

	/**
	 * Una identidad sin matrícula no encuentra nada.
	 */
	public function test_sin_matricula_no_hay_nada(): void {
		$id = Identidad::alta( 'bea@ejemplo.test', 'Bea' );

		$this->assertSame( 0, Enrollment::find_por_identidad( $id, 10 ) );
		$this->assertSame( 0, Enrollment::find_por_identidad( 0, 10 ) );
	}

	/**
	 * Marcar verificada no revienta con un id vacío.
	 */
	public function test_marcar_verificada_con_id_vacio(): void {
		Identidad::marcar_verificada( 0 );

		$this->assertNull( Identidad::por_id( 0 ) );
	}

	/**
	 * Marcar verificada deja la fecha.
	 */
	public function test_marcar_verificada(): void {
		$id = Identidad::alta( 'carla@ejemplo.test', 'Carla' );

		Identidad::marcar_verificada( $id );

		$fila = Identidad::por_id( $id );

		$this->assertNotEmpty( $fila['verificado'] );
		$this->assertNotSame( '0000-00-00 00:00:00', $fila['verificado'] );
	}

	/**
	 * Dos cursos de la misma identidad: cada búsqueda devuelve su matrícula.
	 */
	public function test_dos_cursos_devuelven_su_matricula(): void {
		$id = 7;
		foreach ( array(
			901 => 10,
			902 => 20,
		) as $mid => $course ) {
			$GLOBALS['convoca_test_post_types'][ $mid ]                                 = CPT_Matricula::TYPE;
			$GLOBALS['convoca_test_meta'][ $mid ][ Identidad::META_MATRICULA ]          = (string) $id;
			$GLOBALS['convoca_test_meta'][ $mid ][ CPT_Base::META_PREFIX . 'curso_id' ] = (string) $course;
			$GLOBALS['convoca_test_meta'][ $mid ][ CPT_Base::META_PREFIX . 'estado' ]   = 'activa';
		}

		$this->assertSame( 901, Enrollment::find_por_identidad( $id, 10, true ) );
		$this->assertSame( 902, Enrollment::find_por_identidad( $id, 20, true ) );
	}

	/**
	 * Curso de pago: la matrícula nace pendiente y sin acceso.
	 */
	public function test_curso_de_pago_queda_pendiente(): void {
		$GLOBALS['convoca_test_posts'][10]                   = (object) array(
			'ID'          => 10,
			'post_type'   => CPT_Curso::TYPE,
			'post_status' => 'publish',
			'post_title'  => 'Curso',
		);
		$GLOBALS['convoca_test_post_types'][10]              = CPT_Curso::TYPE;
		$GLOBALS['convoca_test_post_status'][10]             = 'publish';
		$GLOBALS['convoca_test_meta'][10]['_convoca_precio'] = '25';

		$id = Enrollment::enroll_por_identidad( 'ana@ejemplo.test', 'Ana', 10 );

		$this->assertIsInt( $id );
		$this->assertSame( 'pendiente', CPT_Matricula::status( (int) $id ) );
		$this->assertSame( '25', (string) CPT_Matricula::get_int( (int) $id, 'importe', 0 ) );
	}

	/**
	 * Curso gratuito: acceso directo aunque no haya pasarela.
	 */
	public function test_curso_gratuito_se_activa(): void {
		$GLOBALS['convoca_test_posts'][10]                   = (object) array(
			'ID'          => 10,
			'post_type'   => CPT_Curso::TYPE,
			'post_status' => 'publish',
			'post_title'  => 'Curso',
		);
		$GLOBALS['convoca_test_post_types'][10]              = CPT_Curso::TYPE;
		$GLOBALS['convoca_test_post_status'][10]             = 'publish';
		$GLOBALS['convoca_test_meta'][10]['_convoca_precio'] = '0';

		$id = Enrollment::enroll_por_identidad( 'bea@ejemplo.test', 'Bea', 10 );

		$this->assertIsInt( $id );
		$this->assertSame( 'activa', CPT_Matricula::status( (int) $id ) );
	}

	/**
	 * Una identidad con la matrícula cancelada vuelve a matricularse: se reactiva la misma, no se queda
	 * cancelada como si el alta hubiera funcionado (courses#105).
	 */
	public function test_una_matricula_de_identidad_cancelada_se_reactiva(): void {
		$GLOBALS['convoca_test_posts'][10]                   = (object) array(
			'ID'          => 10,
			'post_type'   => CPT_Curso::TYPE,
			'post_status' => 'publish',
			'post_title'  => 'Curso',
		);
		$GLOBALS['convoca_test_post_types'][10]              = CPT_Curso::TYPE;
		$GLOBALS['convoca_test_post_status'][10]             = 'publish';
		$GLOBALS['convoca_test_meta'][10]['_convoca_precio'] = '0';

		$id                                        = (int) Enrollment::enroll_por_identidad( 'ana@ejemplo.test', 'Ana', 10 );
		$GLOBALS['convoca_test_post_types'][ $id ] = CPT_Matricula::TYPE;
		$this->assertSame( 'activa', CPT_Matricula::status( $id ) );

		Enrollment::cancel( $id );
		$this->assertSame( 'cancelada', CPT_Matricula::status( $id ) );

		$otra = Enrollment::enroll_por_identidad( 'ana@ejemplo.test', 'Ana', 10 );

		$this->assertSame( $id, $otra, 'se reactiva la matrícula que había' );
		$this->assertSame( 'activa', CPT_Matricula::status( $id ), 'y vuelve a dar acceso' );
	}

	/**
	 * Una baja por desistimiento no se reabre desde el formulario: la decide la entidad.
	 */
	public function test_una_cancelada_por_desistimiento_no_se_reactiva(): void {
		$GLOBALS['convoca_test_posts'][10]                   = (object) array(
			'ID'          => 10,
			'post_type'   => CPT_Curso::TYPE,
			'post_status' => 'publish',
			'post_title'  => 'Curso',
		);
		$GLOBALS['convoca_test_post_types'][10]              = CPT_Curso::TYPE;
		$GLOBALS['convoca_test_post_status'][10]             = 'publish';
		$GLOBALS['convoca_test_meta'][10]['_convoca_precio'] = '0';

		$id                                        = (int) Enrollment::enroll_por_identidad( 'carla@ejemplo.test', 'Carla', 10 );
		$GLOBALS['convoca_test_post_types'][ $id ] = CPT_Matricula::TYPE;
		Enrollment::cancel( $id );
		update_post_meta( $id, '_convoca_desistimiento', '2027-01-01 10:00:00' );

		$resultado = Enrollment::enroll_por_identidad( 'carla@ejemplo.test', 'Carla', 10 );

		$this->assertInstanceOf( \WP_Error::class, $resultado );
		$this->assertSame( 'convoca_courses_withdrawn', $resultado->get_error_code() );
		$this->assertSame( 'cancelada', CPT_Matricula::status( $id ) );
	}
}

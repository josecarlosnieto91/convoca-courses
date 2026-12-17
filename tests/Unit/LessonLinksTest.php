<?php
/**
 * Vínculo lección → página por metadato y URL propia de lección.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Lesson_Links;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Metadato y rewrite.
 */
final class LessonLinksTest extends TestCase {

	/**
	 * Arnés limpio entre pruebas.
	 */
	protected function setUp(): void {
		$GLOBALS['convoca_test_posts']       = array();
		$GLOBALS['convoca_test_post_types']  = array();
		$GLOBALS['convoca_test_meta']        = array();
		$GLOBALS['convoca_test_rewrites']    = array();
		$GLOBALS['convoca_test_query_vars']  = array();
		$GLOBALS['convoca_test_flush']       = 0;
		$GLOBALS['convoca_test_campos']      = array();
		$GLOBALS['convoca_test_post_status'] = array();
		$GLOBALS['convoca_courses_opciones'] = array();
		$GLOBALS['convoca_courses_filtros']  = array();

		$prop = new ReflectionProperty( Lesson_Links::class, 'mapa_meta' );
		$prop->setValue( null, null );
	}

	/**
	 * Crea una entrada en el arnés.
	 *
	 * @param int    $id     Id.
	 * @param string $tipo   Tipo.
	 * @param string $estado Estado.
	 * @param string $texto  Contenido.
	 * @return void
	 */
	private function entrada( int $id, string $tipo, string $estado, string $texto = '' ): void {
		$GLOBALS['convoca_test_post_types'][ $id ] = $tipo;
		$GLOBALS['convoca_test_posts'][ $id ]      = (object) array(
			'ID'           => $id,
			'post_type'    => $tipo,
			'post_status'  => $estado,
			'post_content' => $texto,
			'post_name'    => 'leccion-' . $id,
		);
	}

	/**
	 * Extrae las lecciones citadas y no confunde el índice.
	 */
	public function test_extrae_las_lecciones_y_no_confunde_el_indice(): void {
		$texto = '[convoca_curso_lecciones] [convoca_curso_leccion id="4"] [convoca_curso_leccion id="9"] [convoca_curso_leccion id="4"]';

		$this->assertSame( array( 4, 9 ), Lesson_Links::lesson_ids_in( $texto ) );
	}

	/**
	 * Guardar la página anota el vínculo en cada lección.
	 */
	public function test_guardar_la_pagina_anota_el_vinculo(): void {
		$this->entrada( 500, 'page', 'publish', '[convoca_curso_leccion id="4"] [convoca_curso_leccion id="9"]' );
		$this->entrada( 4, 'convoca_leccion', 'publish' );
		$this->entrada( 9, 'convoca_leccion', 'publish' );

		Lesson_Links::sync_content( 500, '[convoca_curso_leccion id="4"] [convoca_curso_leccion id="9"]', 'publish', 'page' );

		$this->assertSame( 500, (int) ( $GLOBALS['convoca_test_meta'][4]['_convoca_pagina_id'] ?? 0 ) );
		$this->assertSame( 500, (int) ( $GLOBALS['convoca_test_meta'][9]['_convoca_pagina_id'] ?? 0 ) );
	}

	/**
	 * Quitar el shortcode de la página borra el vínculo de esa lección.
	 */
	public function test_quitar_una_leccion_borra_su_vinculo(): void {
		$this->entrada( 500, 'page', 'publish', '[convoca_curso_leccion id="4"] [convoca_curso_leccion id="9"]' );
		$this->entrada( 4, 'convoca_leccion', 'publish' );
		$this->entrada( 9, 'convoca_leccion', 'publish' );
		Lesson_Links::sync_content( 500, '[convoca_curso_leccion id="4"] [convoca_curso_leccion id="9"]', 'publish', 'page' );

		Lesson_Links::sync_content( 500, '[convoca_curso_leccion id="4"]', 'publish', 'page' );

		$this->assertSame( 500, (int) ( $GLOBALS['convoca_test_meta'][4]['_convoca_pagina_id'] ?? 0 ) );
		$this->assertArrayNotHasKey( '_convoca_pagina_id', $GLOBALS['convoca_test_meta'][9] ?? array(), 'la 9 ya no está en la página' );
	}

	/**
	 * Despublicar la página deja de dar enlaces.
	 */
	public function test_despublicar_limpia_los_vinculos(): void {
		$this->entrada( 500, 'page', 'publish', '[convoca_curso_leccion id="4"]' );
		$this->entrada( 4, 'convoca_leccion', 'publish' );
		Lesson_Links::sync_content( 500, '[convoca_curso_leccion id="4"]', 'publish', 'page' );

		Lesson_Links::sync_content( 500, '', 'draft', 'page' );

		$this->assertArrayNotHasKey( '_convoca_pagina_id', $GLOBALS['convoca_test_meta'][4] ?? array() );
	}

	/**
	 * Las reglas se regeneran una vez por versión, no en cada carga.
	 */
	public function test_las_reglas_se_regeneran_una_vez_por_version(): void {
		Lesson_Links::maybe_flush();

		$this->assertSame( 1, (int) $GLOBALS['convoca_test_flush'], 'la primera vez hay que regenerar' );
		$this->assertSame(
			defined( 'CONVOCA_COURSES_VERSION' ) ? CONVOCA_COURSES_VERSION : '1',
			$GLOBALS['convoca_courses_opciones']['convoca_courses_rewrite_version'] ?? ''
		);

		Lesson_Links::maybe_flush();
		$this->assertSame( 1, (int) $GLOBALS['convoca_test_flush'], 'con la misma versión no se vuelve a regenerar' );
	}

	/**
	 * La regla de rewrite de la URL propia existe y es la acordada.
	 */
	public function test_la_regla_de_rewrite_esta_definida(): void {
		Lesson_Links::register_rewrite();

		$this->assertNotEmpty( $GLOBALS['convoca_test_rewrites'], 'tiene que registrar la regla' );
		$this->assertStringContainsString( 'cursos/', $GLOBALS['convoca_test_rewrites'][0][0] );
		$this->assertStringContainsString( 'convoca_leccion_slug', $GLOBALS['convoca_test_rewrites'][0][1] );
	}

	/**
	 * El enlace de una lección es el de su curso, no el del CPT no público.
	 */
	public function test_el_permalink_de_una_leccion_es_el_de_su_curso(): void {
		$GLOBALS['convoca_test_meta'][20] = array( '_convoca_modulo_id' => 3 );
		$GLOBALS['convoca_test_meta'][3]  = array( '_convoca_curso_id' => 7 );

		$leccion = new \WP_Post(
			array(
				'ID'        => 20,
				'post_type' => 'convoca_leccion',
			)
		);

		$this->assertSame(
			'https://example.test/?p=7',
			Lesson_Links::lesson_permalink( 'https://example.test/?post_type=convoca_leccion&p=20', $leccion )
		);
	}

	/**
	 * El filtro no toca el enlace de otros tipos.
	 */
	public function test_el_filtro_no_toca_otros_tipos(): void {
		$curso = new \WP_Post(
			array(
				'ID'        => 7,
				'post_type' => 'convoca_curso',
			)
		);

		$this->assertSame( 'https://example.test/?p=7', Lesson_Links::lesson_permalink( 'https://example.test/?p=7', $curso ) );
	}

	/**
	 * Con permalinks bonitos el enlace de la lección es su URL propia, no solo la del curso.
	 */
	public function test_el_permalink_de_una_leccion_con_permalinks_bonitos_es_su_url_propia(): void {
		$GLOBALS['convoca_test_meta'][20]                           = array( '_convoca_modulo_id' => 3 );
		$GLOBALS['convoca_test_meta'][3]                            = array( '_convoca_curso_id' => 7 );
		$GLOBALS['convoca_test_campos'][20]['post_name']            = 'leccion-20';
		$GLOBALS['convoca_test_campos'][7]['post_name']             = 'curso-7';
		$GLOBALS['convoca_courses_opciones']['permalink_structure'] = '/%postname%/';

		$leccion = new \WP_Post(
			array(
				'ID'        => 20,
				'post_type' => 'convoca_leccion',
			)
		);

		$this->assertSame(
			'https://example.test/cursos/curso-7/leccion/leccion-20/',
			Lesson_Links::lesson_permalink( 'https://example.test/?post_type=convoca_leccion&p=20', $leccion )
		);
	}

	/**
	 * Sin permalinks bonitos el enlace va a la página que publica la lección, con su ancla.
	 */
	public function test_sin_permalinks_bonitos_el_permalink_va_a_la_pagina_con_ancla(): void {
		$GLOBALS['convoca_test_meta'][20]         = array(
			'_convoca_modulo_id' => 3,
			'_convoca_pagina_id' => 500,
		);
		$GLOBALS['convoca_test_meta'][3]          = array( '_convoca_curso_id' => 7 );
		$GLOBALS['convoca_test_post_status'][500] = 'publish';
		$this->entrada( 500, 'page', 'publish' );
		// `mapa_meta()` lee `_convoca_pagina_id` en una consulta: la cola del `$wpdb` doble lleva esa fila.
		$fila                        = new \stdClass();
		$fila->post_id               = 20;
		$fila->meta_value            = 500;
		$GLOBALS['wpdb']->resultados = array( array( $fila ) );

		$leccion = new \WP_Post(
			array(
				'ID'        => 20,
				'post_type' => 'convoca_leccion',
			)
		);

		$this->assertSame(
			'https://example.test/?p=500#leccion-20',
			Lesson_Links::lesson_permalink( 'https://example.test/?post_type=convoca_leccion&p=20', $leccion )
		);
	}

	/**
	 * La URL vieja del CPT redirige (301) a la URL buena de la lección.
	 */
	public function test_la_url_vieja_del_cpt_redirige_a_la_url_buena(): void {
		$GLOBALS['convoca_test_meta'][20]                           = array( '_convoca_modulo_id' => 3 );
		$GLOBALS['convoca_test_meta'][3]                            = array( '_convoca_curso_id' => 7 );
		$GLOBALS['convoca_test_campos'][20]['post_name']            = 'leccion-20';
		$GLOBALS['convoca_test_campos'][7]['post_name']             = 'curso-7';
		$GLOBALS['convoca_courses_opciones']['permalink_structure'] = '/%postname%/';
		$this->entrada( 20, 'convoca_leccion', 'publish' );
		$GLOBALS['convoca_test_posts'][20]->post_name = 'leccion-20';
		$_SERVER['REQUEST_URI']                       = '/convoca_leccion/leccion-20/';

		try {
			Lesson_Links::maybe_404_public_slug();
			$this->fail( 'tenía que redirigir a la lección' );
		} catch ( \Convoca_Courses_Redirect $redireccion ) {
			$this->assertSame( 'https://example.test/cursos/curso-7/leccion/leccion-20/', $redireccion->destino );
		} finally {
			unset( $_SERVER['REQUEST_URI'] );
		}
	}

	/**
	 * Un slug que no es de ninguna lección publicada da 404.
	 */
	public function test_un_slug_inexistente_en_el_cpt_da_404(): void {
		$this->entrada( 20, 'convoca_leccion', 'publish' );
		$GLOBALS['convoca_test_posts'][20]->post_name = 'leccion-20';
		$_SERVER['REQUEST_URI']                       = '/convoca_leccion/no-existe/';
		$GLOBALS['convoca_test_status']               = 0;

		Lesson_Links::maybe_404_public_slug();

		unset( $_SERVER['REQUEST_URI'] );
		$this->assertSame( 404, (int) $GLOBALS['convoca_test_status'] );
		// WordPress no debe reconducir la URL a la portada cuando ya se ha decidido 404.
		$this->assertSame( '__return_false', $GLOBALS['convoca_courses_filtros']['redirect_canonical']['callback'] ?? null );
	}

	/**
	 * Una petición que no es del CPT no se toca.
	 */
	public function test_otra_ruta_no_la_toca_el_guard(): void {
		$_SERVER['REQUEST_URI']         = '/cursos/curso-7/';
		$GLOBALS['convoca_test_status'] = 0;

		Lesson_Links::maybe_404_public_slug();

		unset( $_SERVER['REQUEST_URI'] );
		$this->assertSame( 0, (int) $GLOBALS['convoca_test_status'] );
	}
}

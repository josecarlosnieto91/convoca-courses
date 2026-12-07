<?php
/**
 * Cierres de la auditoría del 05/12/2026 en `convoca-courses`.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use Convoca\Courses\Video;
use PHPUnit\Framework\TestCase;

/**
 * #87, #88, #89, #91, #92, #93, #94 y #95.
 */
final class CierresDeAuditoriaTest extends TestCase {

	/**
	 * Fuente de un fichero del plugin.
	 *
	 * @param string $relativo Ruta relativa.
	 * @return string
	 */
	private function fuente( string $relativo ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- leer un fichero del propio plugin en una prueba.
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $relativo );
	}

	/**
	 * #92: el secreto se cifra con el cifrador del núcleo, no con XOR sobre la sal del sitio.
	 */
	public function test_el_secreto_usa_el_cifrador_del_nucleo(): void {
		$fuente = $this->fuente( 'includes/Video.php' );

		$this->assertStringContainsString( 'Cifrado::cifrar(', $fuente );
		$this->assertStringContainsString( 'Cifrado::descifrar(', $fuente );
	}

	/**
	 * #92, funcional: ida y vuelta, y el formato heredado se sigue leyendo.
	 */
	public function test_el_secreto_va_y_vuelve(): void {
		$claro = 'clave-s3-de-prueba';

		$guardado = Video::encrypt( $claro );

		$this->assertNotSame( $claro, $guardado, 'no se guarda en claro' );
		$this->assertStringNotContainsString( $claro, $guardado );
		$this->assertSame( $claro, Video::decrypt( $guardado ) );
	}

	/**
	 * #92: un secreto del formato viejo (`enc:` + XOR) se sigue pudiendo leer.
	 *
	 * Si no, un sitio que ya tenía su secreto guardado se queda sin S3 al actualizar.
	 */
	public function test_el_formato_heredado_se_sigue_leyendo(): void {
		$metodo = new \ReflectionMethod( Video::class, 'xor_pad' );
		$sal    = new \ReflectionMethod( Video::class, 'salt' );

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- reproducir el formato heredado, no ofuscar código.
		$viejo = 'enc:' . base64_encode( $metodo->invoke( null, 'secreto-viejo', (string) $sal->invoke( null ) ) );

		$this->assertTrue( Video::is_encrypted( $viejo ), 'se reconoce como cifrado' );
		$this->assertSame( 'secreto-viejo', Video::decrypt( $viejo ), 'y se descifra' );
	}

	/**
	 * #92: el cifrador del núcleo también empieza por `enc:`, así que el orden de las comprobaciones importa.
	 */
	public function test_el_formato_nuevo_no_cae_en_el_xor(): void {
		$fuente = $this->fuente( 'includes/Video.php' );

		$pos_core = strpos( $fuente, 'Cifrado::es_cifrado( $stored )' );
		$pos_xor  = strpos( $fuente, "0 === strpos( \$stored, 'enc:' )" );

		$this->assertNotFalse( $pos_core );
		$this->assertNotFalse( $pos_xor );
		$this->assertLessThan( $pos_xor, $pos_core, 'el núcleo primero: su formato también es `enc:`' );
	}

	/**
	 * #89: la desinstalación borra los CPTs que faltaban.
	 */
	public function test_la_desinstalacion_cubre_todos_los_tipos(): void {
		$fuente = $this->fuente( 'uninstall.php' );

		foreach ( array( 'convoca_examen', 'convoca_tarea', 'convoca_convocatoria' ) as $tipo ) {
			$this->assertStringContainsString( "'{$tipo}'", $fuente, $tipo );
		}
	}

	/**
	 * #89: y las tablas de datos personales, incluidas las identidades.
	 */
	public function test_la_desinstalacion_borra_las_identidades(): void {
		$fuente = $this->fuente( 'uninstall.php' );

		foreach ( array( 'convoca_identidades', 'convoca_course_attempts', 'convoca_course_answers', 'convoca_certificados' ) as $tabla ) {
			$this->assertStringContainsString( "'{$tabla}'", $fuente, $tabla );
		}

		$this->assertStringContainsString( "LIKE 'convoca_identidad_sesion_%'", $fuente, 'las semillas de sesión también' );
		$this->assertStringContainsString( "'convoca_grade_courses'", $fuente, 'la cap que se quedaba' );
	}

	/**
	 * #89: el registro de accesos **no** se borra: es la prueba que el producto promete.
	 */
	public function test_el_registro_de_accesos_se_conserva(): void {
		$fuente = $this->fuente( 'uninstall.php' );

		$this->assertStringNotContainsString( "'convoca_course_access_log',", $fuente, 'no va en la lista de DROP' );
	}

	/**
	 * #88: los ganchos de activación se registran **después** de comprobar Core.
	 */
	public function test_los_ganchos_van_despues_de_comprobar_core(): void {
		$fuente = $this->fuente( 'convoca-courses.php' );

		$pos_core = strpos( $fuente, "class_exists( '\\Convoca\\Core\\Utils' )" );
		$pos_hook = strpos( $fuente, 'register_activation_hook(' );

		$this->assertNotFalse( $pos_core );
		$this->assertNotFalse( $pos_hook );
		$this->assertLessThan( $pos_hook, $pos_core, 'sin Core no se engancha la activación' );
	}

	/**
	 * #93: el script de desarrollo no se ejecuta por web.
	 */
	public function test_el_script_de_desarrollo_solo_corre_en_cli(): void {
		$fuente = $this->fuente( 'dev-tools/verificar.php' );

		$this->assertStringContainsString( "'cli' !== PHP_SAPI", $fuente );
		$this->assertStringNotContainsString( "'Prueba-Segura-2026'", $fuente, 'sin contraseña fija en el repositorio' );
	}

	/**
	 * #93: y la guarda va antes de cargar WordPress.
	 */
	public function test_la_guarda_de_cli_va_antes_de_wordpress(): void {
		$fuente = $this->fuente( 'dev-tools/verificar.php' );

		$pos_guarda = strpos( $fuente, "'cli' !== PHP_SAPI" );
		$pos_wp     = strpos( $fuente, "require_once dirname( __DIR__, 4 ) . '/wp-load.php'" );

		$this->assertNotFalse( $pos_guarda );
		$this->assertNotFalse( $pos_wp );
		$this->assertLessThan( $pos_wp, $pos_guarda );
	}

	/**
	 * #87: pedir el progreso de una persona concreta no puede devolver el de la cookie.
	 */
	public function test_el_progreso_va_por_usuario_cuando_se_pide(): void {
		$fuente = $this->fuente( 'includes/Access.php' );

		$ini = strpos( $fuente, 'private static function lecciones_hechas(' );
		$this->assertNotFalse( $ini );
		$cuerpo = substr( $fuente, $ini, 1400 );

		$pos_usuario = strpos( $cuerpo, 'if ( $user_id > 0 )' );
		$pos_cookie  = strpos( $cuerpo, 'self::identidad_actual()' );

		$this->assertNotFalse( $pos_usuario, 'el usuario primero' );
		$this->assertNotFalse( $pos_cookie );
		$this->assertLessThan( $pos_cookie, $pos_usuario );
	}

	/**
	 * #94: el embudo cuenta con `found_posts`, no trayendo todos los identificadores.
	 */
	public function test_el_embudo_cuenta_sin_traerlos(): void {
		$fuente = $this->fuente( 'includes/Embudo.php' );

		$this->assertStringContainsString( 'found_posts', $fuente );
		$this->assertStringNotContainsString( "'posts_per_page' => -1", $fuente );
	}

	/**
	 * #95: el token docente ya no está (nadie lo emitía).
	 */
	public function test_el_token_docente_se_retiro(): void {
		$fuente = $this->fuente( 'includes/Profesorado.php' );

		$this->assertStringNotContainsString( 'function token(', $fuente );
		$this->assertStringNotContainsString( 'function verificar(', $fuente );
		$this->assertStringContainsString( 'function secreto_publico(', $fuente, 'lo que sí se usa se queda' );
	}

	/**
	 * #91: la librería del QR es dependencia de ejecución, no de desarrollo.
	 *
	 * En `require-dev` no entraba en el paquete y el QR del certificado PRO fallaba en producción.
	 */
	public function test_la_libreria_del_qr_es_de_ejecucion(): void {
		$json = json_decode( $this->fuente( 'composer.json' ), true );

		$this->assertArrayHasKey( 'chillerlan/php-qrcode', $json['require'], 'tiene que viajar en el paquete' );
		$this->assertArrayNotHasKey( 'chillerlan/php-qrcode', $json['require-dev'] );
	}
}

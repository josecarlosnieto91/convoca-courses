<?php
/**
 * Desinstalación: no deja datos personales ni credenciales, y conserva el ancla del registro (H-055).
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Courses\Tests;

use PHPUnit\Framework\TestCase;

/**
 * `uninstall.php` borra lo que promete y no rompe la prueba de accesos que conserva.
 */
final class DesinstalacionTest extends TestCase {

	/**
	 * Prepara optiones ficticias y el doble de base de datos.
	 */
	protected function setUp(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'convoca-courses/convoca-courses.php' );
		}
	}

	/**
	 * Un aviso pendiente con token y código no sobrevive a la desinstalación; el ancla del registro sí.
	 */
	public function test_borra_opciones_personales_y_conserva_el_ancla(): void {
		$opciones = array(
			'convoca_courses_pending_notices'         => array(
				array(
					'email' => 'alumna@example.test',
					'body'  => 'Enlace con token y codigo 123456',
				),
			),
			'convoca_courses_reminders_sent'          => array( 'i15:7:inactividad' => 123 ),
			'convoca_courses_entidad'                 => array( 'nombre' => 'Entidad de prueba' ),
			'convoca_courses_condiciones_texto'       => 'texto propio',
			'convoca_courses_consentimiento_texto'    => 'consentimiento',
			'convoca_courses_renuncia_activa'         => true,
			'convoca_courses_renuncia_texto'          => 'renuncia',
			'convoca_courses_renuncia_texto_fecha'    => '2026-12-01',
			'convoca_courses_plantilla_propia'        => true,
			'convoca_courses_certificado_logo'        => 12,
			'convoca_courses_certificado_firma'       => 'Firma',
			'convoca_courses_certificado_firma_cargo' => 'Cargo',
			'convoca_courses_embudo'                  => array( 7 => array( 'matricula' => 1 ) ),
			'convoca_courses_desistir_page'           => 33,
			'convoca_courses_docente_secret'          => 'secreto',
			'convoca_courses_seq_migrated'            => '1',
			'convoca_courses_material_migracion'      => array(
				'version' => '1',
				'hecho'   => true,
			),
			'convoca_courses_access_log_anchor'       => array(
				'id'   => 9,
				'hash' => 'abc123',
			),
			'convoca_courses_db_version'              => '2.5.0',
			'convoca_courses_video'                   => array( 'secret' => 'cifrado' ),
			'convoca_courses_acceso_page'             => 21,
			'convoca_courses_pagina_mis_cursos'       => 22,
		);

		$GLOBALS['convoca_courses_opciones'] = $opciones;
		$GLOBALS['wpdb']->cols               = array( array() );
		$GLOBALS['wpdb']->consultas          = array();

		include dirname( __DIR__, 2 ) . '/uninstall.php';

		foreach ( array_keys( $opciones ) as $nombre ) {
			if ( 'convoca_courses_access_log_anchor' === $nombre ) {
				continue;
			}
			$this->assertArrayNotHasKey( $nombre, $GLOBALS['convoca_courses_opciones'], $nombre . ' no debería quedar tras desinstalar' );
		}

		$this->assertArrayHasKey(
			'convoca_courses_access_log_anchor',
			$GLOBALS['convoca_courses_opciones'],
			'el ancla es necesaria para verificar el registro que se conserva'
		);

		$sql = implode( "\n", $GLOBALS['wpdb']->consultas );
		$this->assertStringContainsString( '_transient_convoca_courses_%', $sql, 'también se limpian los transients del módulo' );

		$this->assertContains(
			'convoca_courses_access_log_purge',
			(array) ( $GLOBALS['convoca_test_cron_quitados'] ?? array() ),
			'el cron del registro de accesos (Access_Log::CRON) se programa en init y debe limpiarse al desinstalar'
		);
	}

	/**
	 * Desinstalar no deja ningún cron del módulo, tampoco el de recordatorios, que se programa solo con
	 * la licencia PRO (courses#106).
	 */
	public function test_desinstalar_quita_los_tres_cron_del_modulo(): void {
		$GLOBALS['convoca_courses_opciones']   = array();
		$GLOBALS['wpdb']->cols                 = array( array() );
		$GLOBALS['wpdb']->consultas            = array();
		$GLOBALS['convoca_test_cron_quitados'] = array();

		require_once dirname( __DIR__, 2 ) . '/includes/Installer.php';

		include dirname( __DIR__, 2 ) . '/uninstall.php';

		foreach ( \Convoca\Courses\Installer::CRON_HOOKS as $gancho ) {
			$this->assertContains(
				$gancho,
				(array) ( $GLOBALS['convoca_test_cron_quitados'] ?? array() ),
				'uninstall.php tiene que quitar ' . $gancho
			);
		}
	}

	/**
	 * Desactivar también quita los tres cron: un plugin inactivo no deja tareas programadas.
	 */
	public function test_desactivar_quita_los_tres_cron_del_modulo(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/Installer.php';

		$GLOBALS['convoca_test_cron_quitados'] = array();

		\Convoca\Courses\Installer::deactivate();

		foreach ( \Convoca\Courses\Installer::CRON_HOOKS as $gancho ) {
			$this->assertContains(
				$gancho,
				(array) ( $GLOBALS['convoca_test_cron_quitados'] ?? array() ),
				'al desactivar tiene que quitarse ' . $gancho
			);
		}
	}
}

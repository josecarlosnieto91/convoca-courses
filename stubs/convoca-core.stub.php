<?php
/**
 * Stubs de las clases de Convoca Core que usa este módulo.
 *
 * El núcleo no se clona en el CI de este repositorio (es la dependencia, no el proyecto), así que
 * PHPStan no conocería sus símbolos. Se declara solo lo que se usa, con la firma real.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Core;

if ( class_exists( 'Convoca\Core\Utils', false ) ) {
	return;
}

/**
 * Utilidades del núcleo.
 */
class Utils {

	/**
	 * Toma un lock con caducidad.
	 *
	 * @param string $key Clave.
	 * @param int    $ttl Segundos de vida.
	 * @return bool
	 *
	 * @phpstan-impure
	 */
	public static function acquire_lock( string $key, int $ttl = 60 ): bool {
		return true;
	}

	/**
	 * Limita la frecuencia de una acción.
	 *
	 * @param string $action   Acción.
	 * @param int    $max      Intentos permitidos.
	 * @param int    $window   Ventana en segundos.
	 * @param string $identity Identidad opcional.
	 * @return bool
	 *
	 * @phpstan-impure
	 */
	public static function check_rate_limit( string $action, int $max = 10, int $window = 300, string $identity = '' ): bool {
		return true;
	}

	/**
	 * Libera un lock.
	 *
	 * @param string $key Clave.
	 * @return bool
	 *
	 * @phpstan-impure
	 */
	public static function release_lock( string $key ): bool {
		return true;
	}

	/**
	 * Sal persistente del sitio.
	 *
	 * @return string
	 */
	public static function get_persistent_salt(): string {
		return '';
	}

	/**
	 * ¿Está activa una función del ecosistema?
	 *
	 * @param string $feature Función.
	 * @return bool
	 */
	public static function has_feature( string $feature ): bool {
		return false;
	}
}

/**
 * Funciones activas del ecosistema.
 */
class Features {

	/**
	 * ¿Está operativo el gateway de pagos?
	 *
	 * @return bool
	 */
	public static function is_gateway_active(): bool {
		return false;
	}
}

/**
 * Gestor de licencias del núcleo.
 */
class License_Manager {

	/**
	 * ¿La licencia cubre esta función?
	 *
	 * @param string $feature Función.
	 * @return bool
	 */
	public static function has_pro( string $feature ): bool {
		return false;
	}

	/**
	 * Licencia guardada.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_license(): array {
		return array();
	}
}

/**
 * Registro del núcleo.
 */
class Logger {

	/**
	 * Aviso de error.
	 *
	 * @param string   $message   Mensaje.
	 * @param string   $context   Contexto.
	 * @param int|null $object_id Objeto.
	 * @return void
	 */
	public static function error( string $message, string $context = 'General', ?int $object_id = null ): void {}

	/**
	 * Aviso.
	 *
	 * @param string   $message   Mensaje.
	 * @param string   $context   Contexto.
	 * @param int|null $object_id Objeto.
	 * @return void
	 */
	public static function warning( string $message, string $context = 'General', ?int $object_id = null ): void {}

	/**
	 * Información.
	 *
	 * @param string   $message   Mensaje.
	 * @param string   $context   Contexto.
	 * @param int|null $object_id Objeto.
	 * @return void
	 */
	public static function info( string $message, string $context = 'General', ?int $object_id = null ): void {}
}

/**
 * Primitiva de plazas (core#140). Solo lo que usa `Plazas_Courses`.
 */
class Plazas {

	public const TABLA          = 'convoca_plazas';
	public const TABLA_OBJETOS  = 'convoca_plazas_objetos';
	public const ESTADOS        = array( 'en_espera', 'reservada', 'confirmada', 'asistida', 'liberada', 'caducada' );
	public const OCUPAN         = array( 'reservada', 'confirmada', 'asistida' );

	/**
	 * @return void
	 */
	public static function instalar(): void {}

	/**
	 * @param string $tipo   Tipo.
	 * @param int    $objeto Id.
	 * @param int    $aforo  Plazas.
	 * @return true|\WP_Error
	 */
	public static function fijar_aforo( string $tipo, int $objeto, int $aforo ) {
		return true;
	}

	/**
	 * @param string $tipo   Tipo.
	 * @param int    $objeto Id.
	 * @return int
	 */
	public static function aforo( string $tipo, int $objeto ): int {
		return 0;
	}

	/**
	 * @param string $tipo   Tipo.
	 * @param int    $objeto Id.
	 * @return int
	 */
	public static function libres( string $tipo, int $objeto ): int {
		return 0;
	}

	/**
	 * @param string               $tipo    Tipo.
	 * @param int                  $objeto  Id.
	 * @param int                  $persona Ficha.
	 * @param array<string, mixed> $args    Opciones.
	 * @return int|\WP_Error
	 */
	public static function reservar( string $tipo, int $objeto, int $persona, array $args = array() ) {
		return 0;
	}

	/**
	 * @param int $plaza Id.
	 * @return true|\WP_Error
	 */
	public static function confirmar( int $plaza ) {
		return true;
	}

	/**
	 * @param int $plaza Id.
	 * @return true|\WP_Error
	 */
	public static function liberar( int $plaza ) {
		return true;
	}

	/**
	 * @param string $tipo   Tipo.
	 * @param int    $objeto Id.
	 * @return int
	 */
	public static function promover( string $tipo, int $objeto ): int {
		return 0;
	}

	/**
	 * @param int $plaza Id.
	 * @return array<string, mixed>|null
	 */
	public static function estado( int $plaza ): ?array {
		return null;
	}
}

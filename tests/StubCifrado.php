<?php
/**
 * Doble del cifrador del núcleo para el arnés de pruebas.
 *
 * El CI de este repositorio **no** clona `convoca-core` (es un repositorio aparte), así que
 * `\Convoca\Core\Cifrado` no existe allí y las pruebas del secreto S3 fallaban en 8.2 y 8.3 mientras
 * pasaban en local, donde el repo hermano está al lado. Este doble cumple el mismo contrato —prefijo
 * `enc:v1:`, `cifrar()`, `descifrar()`, `es_cifrado()`, `disponible()`— con la misma clave de pruebas.
 *
 * No pretende ser criptográficamente igual al real: solo que el arnés sea autónomo. Lo que se prueba aquí
 * es que `Video` delega en el cifrador del núcleo y que el formato se reconoce, no el cifrador.
 *
 * @package Convoca\Courses\Tests
 */

namespace Convoca\Core;

if ( ! class_exists( __NAMESPACE__ . '\\Cifrado' ) ) {

	/**
	 * Cifrador de pruebas.
	 */
	final class Cifrado {

		/** Prefijo del formato, igual que el real. */
		private const PREFIX = 'enc:v1:';

		/**
		 * ¿Hay clave configurada?
		 *
		 * @return bool
		 */
		public static function disponible(): bool {
			return defined( 'CONVOCA_ENCRYPTION_KEY' ) && '' !== (string) CONVOCA_ENCRYPTION_KEY;
		}

		/**
		 * Cifra un valor.
		 *
		 * @param string $claro Valor.
		 * @return string
		 */
		public static function cifrar( string $claro ): string {
			if ( '' === $claro || self::es_cifrado( $claro ) ) {
				return $claro;
			}

			$clave  = (string) CONVOCA_ENCRYPTION_KEY;
			$nonce  = substr( hash( 'sha256', $claro . $clave . uniqid( '', true ), true ), 0, 16 );
			$salida = '';
			$largo  = strlen( $claro );

			for ( $i = 0; $i < $largo; $i++ ) {
				$salida .= $claro[ $i ] ^ $nonce[ $i % 16 ] ^ $clave[ $i % strlen( $clave ) ];
			}

			return self::PREFIX . base64_encode( $nonce . $salida ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- formato del dato, no ofuscación de código.
		}

		/**
		 * Descifra un valor.
		 *
		 * @param string $valor Valor cifrado.
		 * @return string
		 */
		public static function descifrar( string $valor ): string {
			if ( ! self::es_cifrado( $valor ) ) {
				return $valor;
			}

			$raw = base64_decode( substr( $valor, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- idem.

			if ( false === $raw || strlen( $raw ) < 17 ) {
				return '';
			}

			$clave  = (string) CONVOCA_ENCRYPTION_KEY;
			$nonce  = substr( $raw, 0, 16 );
			$datos  = substr( $raw, 16 );
			$salida = '';
			$largo  = strlen( $datos );

			for ( $i = 0; $i < $largo; $i++ ) {
				$salida .= $datos[ $i ] ^ $nonce[ $i % 16 ] ^ $clave[ $i % strlen( $clave ) ];
			}

			return $salida;
		}

		/**
		 * ¿Está cifrado con este formato?
		 *
		 * @param string $valor Valor.
		 * @return bool
		 */
		public static function es_cifrado( string $valor ): bool {
			return str_starts_with( $valor, self::PREFIX );
		}
	}
}

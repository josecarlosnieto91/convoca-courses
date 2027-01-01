<?php
/**
 * Ajustes del módulo: vídeo (PRO) y conservación de datos.
 *
 * @package Convoca\Courses
 */

namespace Convoca\Courses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pantalla y registro de ajustes.
 */
class Settings {

	/**
	 * Grupo de ajustes.
	 */
	public const GROUP = 'convoca_courses_settings';

	/**
	 * Página de ajustes.
	 */
	public const PAGE = 'convoca-courses-settings';

	/**
	 * Registra la pantalla y los ajustes.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_notices', array( __CLASS__, 'aviso_dompdf' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Selector de medios para el logo del certificado (courses#124).
	 *
	 * @return void
	 */
	public static function assets(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo lectura de la pantalla actual.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';

		if ( self::PAGE !== $page ) {
			return;
		}

		if ( function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

		if ( function_exists( 'wp_enqueue_script' ) ) {
			wp_enqueue_script(
				'convoca-courses-ajustes',
				CONVOCA_COURSES_URL . 'assets/js/ajustes.js',
				array(),
				CONVOCA_COURSES_VERSION,
				true
			);
		}
	}

	/**
	 * Aviso visible si falta Dompdf, que la aporta Convoca Core.
	 *
	 * Sin librería, los certificados e informes en PDF no se generan; antes solo se descubría al
	 * pulsar el botón, con un 404 o un mensaje genérico (H-171).
	 *
	 * @return void
	 */
	public static function aviso_dompdf(): void {
		if ( Certificate::dompdf_disponible() || ! Access::can_manage() ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>'
			. esc_html__( 'Convoca Courses: falta la librería Dompdf que aporta Convoca Core. Los certificados e informes en PDF no se generarán hasta que esté disponible; el CSV y el resto del curso funcionan.', 'convoca-courses' )
			. '</p></div>';
	}

	/**
	 * Añade la pantalla de ajustes bajo el menú de cursos.
	 *
	 * @return void
	 */
	public static function add_page(): void {
		add_submenu_page(
			'edit.php?post_type=' . CPT_Curso::TYPE,
			__( 'Ajustes de Convoca Courses', 'convoca-courses' ),
			__( 'Ajustes', 'convoca-courses' ),
			'convoca_manage_courses',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Registra las opciones con su saneado.
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			self::GROUP,
			Video::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_video' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::GROUP,
			Entidad::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Entidad::class, 'sanitize' ),
				'default'           => array(),
			)
		);

		register_setting(
			self::GROUP,
			Condiciones::OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					return wp_kses_post( (string) $value );
				},
				'default'           => '',
			)
		);

		register_setting(
			self::GROUP,
			Condiciones::OPTION_CONSENTIMIENTO,
			array(
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					return sanitize_text_field( (string) $value );
				},
				'default'           => '',
			)
		);

		register_setting(
			self::GROUP,
			Condiciones::OPTION_RENUNCIA_TEXTO,
			array(
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					$nuevo    = sanitize_text_field( (string) $value );
					$anterior = (string) get_option( Condiciones::OPTION_RENUNCIA_TEXTO, '' );

					// Si la entidad cambia el texto, la revisión jurídica de fábrica deja de aplicar:
					// se sella la fecha del cambio para poder decirlo.
					if ( $nuevo !== $anterior ) {
						update_option( Condiciones::OPTION_RENUNCIA_TEXTO . '_fecha', (string) current_time( 'Y-m-d' ), false );
					}

					return $nuevo;
				},
				'default'           => '',
			)
		);

		register_setting(
			self::GROUP,
			Condiciones::OPTION_RENUNCIA,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return (bool) $value;
				},
				'default'           => false,
			)
		);

		register_setting(
			self::GROUP,
			Course_Template::OPTION,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return (bool) $value;
				},
				'default'           => false,
			)
		);

		// Logo y firma del certificado: cada instalación firma con su identidad (courses#30).
		register_setting(
			self::GROUP,
			Certificate::OPTION_LOGO,
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);

		register_setting(
			self::GROUP,
			Certificate::OPTION_FIRMA,
			array(
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					return sanitize_text_field( (string) $value );
				},
				'default'           => '',
			)
		);

		register_setting(
			self::GROUP,
			Certificate::OPTION_FIRMA_CARGO,
			array(
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					return sanitize_text_field( (string) $value );
				},
				'default'           => '',
			)
		);

		register_setting(
			self::GROUP,
			Installer::KEEP_DATA_OPTION,
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return (bool) $value;
				},
				'default'           => false,
			)
		);

		register_setting(
			self::GROUP,
			Access_Log::OPTION_RETENTION,
			array(
				'type'              => 'integer',
				'sanitize_callback' => static function ( $value ) {
					return max( 30, min( 3650, (int) $value ) );
				},
				'default'           => Access_Log::RETENTION_DEFAULT,
			)
		);
	}

	/**
	 * Saneado de la configuración de vídeo.
	 *
	 * @param mixed $input Valores enviados.
	 * @return array<string, string|bool>
	 */
	public static function sanitize_video( $input ): array {
		$current = Video::config();
		$input   = is_array( $input ) ? $input : array();

		$secret     = isset( $input['secret'] ) ? trim( (string) $input['secret'] ) : '';
		$sin_cambio = '' === $secret;

		if ( $sin_cambio ) {
			// El campo se deja vacío para no reenviar la clave: se conserva la guardada **tal cual**, y se
			// lee de la opción cruda, no de `Video::config()` — que ya la ha descifrado. Con la guardada en
			// claro, conservarla así la dejaba en claro en la base.
			$guardada = get_option( Video::OPTION, array() );
			$secret   = is_array( $guardada ) ? (string) ( $guardada['secret'] ?? '' ) : '';
		}

		return array(
			'endpoint'    => isset( $input['endpoint'] ) ? esc_url_raw( (string) $input['endpoint'] ) : '',
			'bucket'      => isset( $input['bucket'] ) ? sanitize_text_field( (string) $input['bucket'] ) : '',
			'region'      => isset( $input['region'] ) && '' !== (string) $input['region'] ? sanitize_text_field( (string) $input['region'] ) : 'auto',
			'key'         => isset( $input['key'] ) ? sanitize_text_field( (string) $input['key'] ) : '',
			'secret'      => $sin_cambio ? $secret : Video::encrypt( $secret ),
			'path_prefix' => isset( $input['path_prefix'] ) ? sanitize_text_field( (string) $input['path_prefix'] ) : '',
			'path_style'  => ! empty( $input['path_style'] ),
		);
	}

	/**
	 * Pinta la pantalla de ajustes.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! Access::can_manage() ) {
			wp_die( esc_html__( 'No tienes permisos para ver esta página.', 'convoca-courses' ) );
		}

		$config = Video::config();
		$pro    = License::has_pro();

		Certificate::render_template(
			'ajustes.php',
			array(
				'group'                   => self::GROUP,
				'page'                    => self::PAGE,
				'config'                  => $config,
				'pro'                     => $pro,
				'keep_data'               => (bool) get_option( Installer::KEEP_DATA_OPTION, false ),
				'retention_days'          => (int) get_option( Access_Log::OPTION_RETENTION, Access_Log::RETENTION_DEFAULT ),
				'retention_option'        => Access_Log::OPTION_RETENTION,
				'video_option'            => Video::OPTION,
				'keep_option'             => Installer::KEEP_DATA_OPTION,
				'entidad'                 => Entidad::datos(),
				'entidad_option'          => Entidad::OPTION,
				'entidad_campos'          => Entidad::campos(),
				'condiciones_texto'       => (string) get_option( Condiciones::OPTION, '' ),
				'condiciones_option'      => Condiciones::OPTION,
				'condiciones_plantilla'   => Condiciones::plantilla(),
				'consentimiento_texto'    => (string) get_option( Condiciones::OPTION_CONSENTIMIENTO, '' ),
				'consentimiento_option'   => Condiciones::OPTION_CONSENTIMIENTO,
				'consentimiento_defecto'  => Condiciones::texto_consentimiento(),
				'renuncia_activa'         => Condiciones::renuncia_activa(),
				'renuncia_option'         => Condiciones::OPTION_RENUNCIA,
				'renuncia_texto'          => (string) get_option( Condiciones::OPTION_RENUNCIA_TEXTO, '' ),
				'renuncia_texto_option'   => Condiciones::OPTION_RENUNCIA_TEXTO,
				'renuncia_version'        => Condiciones::TEXTO_RENUNCIA_VERSION,
				'renuncia_version_actual' => Condiciones::version_texto(),
				'renuncia_fecha_cambio'   => (string) get_option( Condiciones::OPTION_RENUNCIA_TEXTO . '_fecha', '' ),
				'renuncia_defecto'        => Condiciones::texto_renuncia(),
				'plantilla_propia'        => Course_Template::activa(),
				'plantilla_option'        => Course_Template::OPTION,
				'cert_logo'               => (int) get_option( Certificate::OPTION_LOGO, 0 ),
				'cert_logo_option'        => Certificate::OPTION_LOGO,
				'cert_firma'              => (string) get_option( Certificate::OPTION_FIRMA, '' ),
				'cert_firma_option'       => Certificate::OPTION_FIRMA,
				'cert_firma_cargo'        => (string) get_option( Certificate::OPTION_FIRMA_CARGO, '' ),
				'cert_firma_cargo_option' => Certificate::OPTION_FIRMA_CARGO,
				'entidad_faltan'          => array_map(
					static function ( $campo ) {
						return Entidad::campos()[ $campo ] ?? $campo;
					},
					Entidad::faltan()
				),
				'material_pendiente'      => Material::migracion_pendiente(),
			)
		);
	}
}

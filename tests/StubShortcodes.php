<?php
/**
 * Dobles de WordPress que faltaban para los shortcodes del curso.
 *
 * `Shortcodes` monta cada bloque con `Certificate::render_template()` y resuelve el curso con
 * `Hierarchy`. Sin estos dobles no se puede ni invocar un shortcode en una prueba.
 *
 * @package Convoca\Courses\Tests
 */

if ( ! function_exists( 'add_shortcode' ) ) {
	/**
	 * Registra un shortcode (doble que apunta el alta).
	 *
	 * @param string   $tag      Nombre.
	 * @param callable $callback Callback.
	 * @return bool
	 */
	function add_shortcode( $tag, $callback ) {
		$GLOBALS['convoca_courses_shortcodes'][ $tag ] = $callback;
		return true;
	}
}

if ( ! defined( 'ARRAY_A' ) ) {
	/**
	 * Constante de WordPress para pedir filas asociativas.
	 */
	define( 'ARRAY_A', 'ARRAY_A' );
}

if ( ! defined( 'ARRAY_N' ) ) {
	/**
	 * Constante de WordPress para pedir filas numéricas.
	 */
	define( 'ARRAY_N', 'ARRAY_N' );
}

if ( ! function_exists( 'wp_mail' ) ) {
	/**
	 * Doble de `wp_mail`: apunta los correos en vez de mandarlos.
	 *
	 * @param string $para    Destinatario.
	 * @param string $asunto  Asunto.
	 * @param string $mensaje Cuerpo.
	 * @return bool
	 */
	function wp_mail( $para, $asunto, $mensaje ) {
		$GLOBALS['convoca_courses_correos'][] = array(
			'para'    => (string) $para,
			'asunto'  => (string) $asunto,
			'mensaje' => (string) $mensaje,
		);

		return true;
	}
}

if ( ! function_exists( 'do_shortcode' ) ) {
	/**
	 * Doble de `do_shortcode`: apunta lo que se pide y devuelve un marcador con el propio shortcode.
	 *
	 * Así una prueba puede comprobar **qué** shortcode y **con qué id** se pintó, y en qué orden,
	 * sin montar el renderizador entero.
	 *
	 * @param string $content Contenido con shortcodes.
	 * @return string
	 */
	function do_shortcode( $content ) {
		$content                                   = (string) $content;
		$GLOBALS['convoca_courses_do_shortcode'][] = $content;

		// Sin escapar: el marcador tiene que poder compararse tal cual en una aserción.
		return '<span class="convoca-stub-shortcode">' . $content . '</span>';
	}
}

if ( ! function_exists( 'shortcode_atts' ) ) {
	/**
	 * Une atributos con sus valores por defecto (doble fiel).
	 *
	 * @param array        $pares    Defectos.
	 * @param array|string $atts     Atributos recibidos.
	 * @param string       $shortcode Nombre (se apunta: el doble no filtra, pero deja rastro).
	 * @return array
	 */
	function shortcode_atts( $pares, $atts, $shortcode = '' ) {
		$atts                                        = (array) $atts;
		$GLOBALS['convoca_courses_shortcode_atts'][] = $shortcode;
		$salida                                      = array();
		foreach ( $pares as $nombre => $defecto ) {
			$salida[ $nombre ] = array_key_exists( $nombre, $atts ) ? $atts[ $nombre ] : $defecto;
		}
		return $salida;
	}
}

if ( ! function_exists( 'get_current_user_id' ) ) {
	/**
	 * Usuario actual (doble).
	 *
	 * @return int
	 */
	function get_current_user_id() {
		return (int) ( $GLOBALS['convoca_courses_user_id'] ?? 0 );
	}
}

if ( ! function_exists( 'get_the_ID' ) ) {
	// El doble TIENE que llamarse como la función real de WordPress (get_the_ID): renombrarlo
	// rompe el contrato. La regla se desactiva solo para esta función, con el motivo escrito.
	// phpcs:disable WordPress.NamingConventions.ValidFunctionName
	/**
	 * Entrada actual (doble).
	 *
	 * @return int
	 */
	function get_the_ID() {
		return (int) ( $GLOBALS['convoca_courses_post_id'] ?? 0 );
	}
	// phpcs:enable WordPress.NamingConventions.ValidFunctionName
}

if ( ! function_exists( 'get_the_title' ) ) {
	/**
	 * Título de una entrada (doble).
	 *
	 * @param mixed $post Entrada o id.
	 * @return string
	 */
	function get_the_title( $post = 0 ) {
		$id = is_object( $post ) ? (int) ( $post->ID ?? 0 ) : (int) $post;
		return (string) ( $GLOBALS['convoca_courses_titulos'][ $id ] ?? 'Título ' . $id );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	/**
	 * Escapa HTML (doble).
	 *
	 * @param string $t Texto.
	 * @return string
	 */
	function esc_html( $t ) {
		return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Registra un gancho (doble que apunta el alta).
	 *
	 * @param string   $hook     Gancho.
	 * @param callable $callback Callback.
	 * @param int      $priority Prioridad.
	 * @param int      $args     Argumentos.
	 * @return bool
	 */
	function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
		$GLOBALS['convoca_courses_enganches'][] = array(
			'gancho'   => $hook,
			'callback' => $callback,
		);

		$GLOBALS['convoca_courses_acciones'][ $hook ] = array(
			'callback' => $callback,
			'priority' => (int) $priority,
			'args'     => (int) $args,
		);
		return true;
	}

	/**
	 * ¿Hay algo enganchado a este gancho?
	 *
	 * @param string $hook Gancho.
	 * @return bool|int
	 */
	function has_action( $hook ) {
		return isset( $GLOBALS['convoca_courses_acciones'][ $hook ] ) ? 10 : false;
	}

	/**
	 * Ajuste del tema (doble).
	 *
	 * @param string $name     Nombre.
	 * @param mixed  $fallback Valor por defecto.
	 * @return mixed
	 */
	function get_theme_mod( $name, $fallback = false ) {
		return $GLOBALS['convoca_test_theme_mod'][ $name ] ?? $fallback;
	}

	/**
	 * Ruta del adjunto (doble).
	 *
	 * @param int $id Adjunto.
	 * @return string|false
	 */
	function get_attached_file( $id ) {
		return $GLOBALS['convoca_test_attached'][ (int) $id ] ?? false;
	}

	/**
	 * Tipo MIME del adjunto (doble).
	 *
	 * @param int $id Adjunto.
	 * @return string|false
	 */
	function get_post_mime_type( $id ) {
		return $GLOBALS['convoca_test_mime'][ (int) $id ] ?? false;
	}
}

if ( ! function_exists( 'wp_die' ) ) {
	/**
	 * Corta la petición (en las pruebas, lanza para poder comprobarlo).
	 *
	 * @param string $mensaje Mensaje.
	 * @return never
	 * @throws RuntimeException Siempre: es la forma de que la prueba vea el corte.
	 */
	function wp_die( $mensaje = '' ) {
		throw new RuntimeException( 'wp_die: ' . ( is_scalar( $mensaje ) ? $mensaje : '?' ) );
	}
}

if ( ! function_exists( 'wp_verify_nonce' ) ) {
	/**
	 * Verifica un nonce (doble controlable).
	 *
	 * @param string $nonce  Nonce.
	 * @param string $accion Acción.
	 * @return int|false
	 */
	function wp_verify_nonce( $nonce, $accion = -1 ) {
		$GLOBALS['convoca_courses_nonces_vistos'][] = array( (string) $nonce, (string) $accion );
		return $GLOBALS['convoca_courses_nonce_ok'] ?? 1;
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * Sanea texto (doble).
	 *
	 * @param string $v Valor.
	 * @return string
	 */
	function sanitize_text_field( $v ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- este doble ES sanitize_text_field.
		return trim( strip_tags( (string) $v ) );
	}
}

if ( ! function_exists( 'absint' ) ) {
	/**
	 * Entero positivo (doble).
	 *
	 * @param mixed $v Valor.
	 * @return int
	 */
	function absint( $v ) {
		return abs( (int) $v );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	/**
	 * Quita barras (doble).
	 *
	 * @param mixed $v Valor.
	 * @return mixed
	 */
	function wp_unslash( $v ) {
		return is_string( $v ) ? stripslashes( $v ) : $v;
	}
}

if ( ! function_exists( 'home_url' ) ) {
	/**
	 * URL del sitio (doble).
	 *
	 * @param string $ruta Ruta.
	 * @return string
	 */
	function home_url( $ruta = '' ) {
		$ruta = (string) $ruta;
		// WordPress une la ruta con barra: un doble que concatena a pelo deja «example.testcursos/…».
		$union = ( '' === $ruta || str_starts_with( $ruta, '/' ) || str_starts_with( $ruta, '?' ) || str_starts_with( $ruta, '#' ) ) ? '' : '/';

		return 'https://example.test' . $union . $ruta;
	}
}

if ( ! function_exists( 'get_permalink' ) ) {
	/**
	 * Enlace de una entrada (doble).
	 *
	 * @param mixed $post Entrada o id.
	 * @return string
	 */
	function get_permalink( $post = 0 ) {
		$id = is_object( $post ) ? (int) ( $post->ID ?? 0 ) : (int) $post;
		return 'https://example.test/?p=' . $id;
	}
}

if ( ! function_exists( 'wp_get_referer' ) ) {
	/**
	 * Referente de la petición (doble).
	 *
	 * @return string|false
	 */
	function wp_get_referer() {
		return $GLOBALS['convoca_courses_referer'] ?? false;
	}
}

if ( ! isset( $GLOBALS['wpdb'] ) ) {
	// phpcs:disable WordPress.WP.GlobalVariablesOverride -- doble de $wpdb para pruebas, en el arnés.
	// phpcs:disable Generic.Commenting.DocComment -- los métodos del doble se documentan arriba, no uno a uno.
	/**
	 * Doble de $wpdb con respuestas preparadas por la prueba.
	 */
	$GLOBALS['wpdb'] = new class() {
		/** @var string */
		public $prefix = 'wp_';
		/** @var string */
		public $posts = 'wp_posts';
		/** @var string */
		public $postmeta = 'wp_postmeta';
		/** @var string */
		public $options = 'wp_options';
		/** @var array<int, mixed> Respuestas para get_var(). */
		public $vars = array();
		/** @var array<int, mixed> Respuestas para get_row(). */
		public $filas = array();
		/** @var array<int, mixed> Respuestas para get_results(). */
		public $resultados = array();
		/** @var array<int, string> Consultas ejecutadas. */
		public $consultas = array();
		/** @var array<int, array> Inserciones. */
		public $inserts = array();
		/** @var array<int, string> Formatos pedidos en cada lectura. */
		public $formatos = array();
		/** @var array<int, array> Borrados ejecutados. */
		public $borrados = array();
		/** @var array<int, array> Actualizaciones ejecutadas. */
		public $actualizados = array();

		/**
		 * Identificador de la última inserción.
		 *
		 * @var int
		 */
		public $insert_id = 101;
		/** @var array<int, array> Columnas servidas por get_col(). */
		public $cols = array();

		/**
		 * Siguiente valor preparado.
		 *
		 * @param string $sql Consulta.
		 * @return mixed
		 */
		public function get_var( $sql = '' ) {
			$this->consultas[] = (string) $sql;
			return array_shift( $this->vars );
		}

		/**
		 * Siguiente fila preparada.
		 *
		 * @param string $sql    Consulta.
		 * @param string $salida Formato.
		 * @return mixed
		 */
		public function get_row( $sql = '', $salida = null ) {
			$this->formatos[]  = (string) $salida;
			$this->consultas[] = (string) $sql;
			return array_shift( $this->filas );
		}

		/**
		 * Siguiente juego de filas preparado.
		 *
		 * @param string $sql    Consulta.
		 * @param string $salida Formato.
		 * @return mixed
		 */
		public function get_results( $sql = '', $salida = null ) {
			$this->formatos[]  = (string) $salida;
			$this->consultas[] = (string) $sql;
			return array_shift( $this->resultados );
		}

		/**
		 * Anota una consulta de escritura.
		 *
		 * @param string $sql Consulta.
		 * @return bool
		 */
		public function query( $sql ) {
			$this->consultas[] = (string) $sql;
			return true;
		}

		/**
		 * Anota una actualización y dice cuántas filas tocó.
		 *
		 * @param string     $tabla    Tabla.
		 * @param array      $datos    Valores.
		 * @param array      $donde    Condiciones.
		 * @param array|null $formatos Formatos de los valores.
		 * @param array|null $donde_fmt Formatos de las condiciones.
		 * @return int
		 */
		public function update( $tabla, $datos, $donde, $formatos = null, $donde_fmt = null ) {
			$this->actualizados[] = array( $tabla, $datos, $donde, $formatos, $donde_fmt );

			if ( ! empty( $GLOBALS['convoca_courses_wpdb_falla']['update'] ) ) {
				return false;
			}

			return 1;
		}

		/**
		 * Lee una columna de la consulta preparada.
		 *
		 * @param string $sql Consulta.
		 * @return array<int, mixed>
		 */
		public function get_col( $sql = '' ) {
			$this->consultas[] = (string) $sql;
			return array_shift( $this->cols );
		}

		/**
		 * Anota un borrado y dice cuántas filas se llevó.
		 *
		 * @param string $tabla   Tabla.
		 * @param array  $where   Condiciones.
		 * @param array  $formato Formatos.
		 * @return int
		 */
		public function delete( $tabla, $where, $formato = null ) {
			$this->borrados[] = array( $tabla, $where, $formato );
			return 1;
		}

		/**
		 * Anota una inserción.
		 *
		 * @param string $tabla   Tabla.
		 * @param array  $datos   Datos.
		 * @param array  $formato Formatos.
		 * @return int
		 */
		public function insert( $tabla, $datos, $formato = null ) {
			$this->inserts[] = array( $tabla, $datos, $formato );
			++$this->insert_id;

			if ( ! empty( $GLOBALS['convoca_courses_wpdb_falla']['insert'] ) ) {
				return false;
			}
			return count( $this->inserts );
		}

		/**
		 * Sustituye los marcadores por sus valores (doble suficiente).
		 *
		 * @param string $sql     Consulta.
		 * @param mixed  ...$args Valores.
		 * @return string
		 */
		public function prepare( $sql, ...$args ) {
			$args = ( 1 === count( $args ) && is_array( $args[0] ) ) ? $args[0] : $args;
			foreach ( $args as $valor ) {
				$sql = preg_replace( '/%[sdf]/', is_string( $valor ) ? "'" . $valor . "'" : (string) $valor, $sql, 1 );
			}
			return (string) $sql;
		}
	};
	// phpcs:enable WordPress.WP.GlobalVariablesOverride
	// phpcs:enable Generic.Commenting.DocComment
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Opciones del sitio (doble en memoria).
	 *
	 * @param string $nombre  Nombre.
	 * @param mixed  $defecto Valor por defecto.
	 * @return mixed
	 */
	function get_option( $nombre, $defecto = false ) {
		$GLOBALS['convoca_courses_opciones'] = $GLOBALS['convoca_courses_opciones'] ?? array();
		return array_key_exists( $nombre, $GLOBALS['convoca_courses_opciones'] ) ? $GLOBALS['convoca_courses_opciones'][ $nombre ] : $defecto;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * Guarda una opción (doble en memoria).
	 *
	 * @param string $nombre Nombre.
	 * @param mixed  $valor  Valor.
	 * @param mixed  $auto   Autoload (no se usa).
	 * @return bool
	 */
	function update_option( $nombre, $valor, $auto = null ) {
		$GLOBALS['convoca_courses_opciones'][ $nombre ] = $valor;
		$GLOBALS['convoca_courses_autoload'][ $nombre ] = $auto;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	/**
	 * Borra una opción (doble en memoria).
	 *
	 * @param string $nombre Nombre.
	 * @return bool
	 */
	function delete_option( $nombre ) {
		unset( $GLOBALS['convoca_courses_opciones'][ $nombre ] );
		return true;
	}
}

if ( ! function_exists( 'get_userdata' ) ) {
	/**
	 * Datos de una persona (doble que lee de convoca_courses_usuarios).
	 *
	 * @param int $user_id Identificador.
	 * @return object|false
	 */
	function get_userdata( $user_id ) {
		return $GLOBALS['convoca_courses_usuarios'][ (int) $user_id ] ?? false;
	}
}

if ( ! function_exists( 'current_time' ) ) {
	/**
	 * Hora actual del sitio (doble fijo: las pruebas no dependen del reloj).
	 *
	 * @param string $formato Formato.
	 * @return string
	 */
	function current_time( $formato = 'mysql' ) {
		$ahora = $GLOBALS['convoca_courses_ahora'] ?? 1_761_220_800;

		return 'timestamp' === $formato ? (int) $ahora : gmdate( 'Y-m-d H:i:s', (int) $ahora );
	}
}

if ( ! function_exists( 'wp_timezone' ) ) {
	/**
	 * Zona del sitio (doble: UTC, para que las fechas de las pruebas sean predecibles).
	 *
	 * @return DateTimeZone
	 */
	function wp_timezone() {
		// La zona se puede fijar desde la prueba; por defecto, UTC.
		return new DateTimeZone( $GLOBALS['convoca_courses_tz'] ?? 'UTC' );
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	/**
	 * Meta de una entrada (doble que lee del mismo almacén que get_posts: convoca_test_meta).
	 *
	 * @param int    $post_id Entrada.
	 * @param string $clave   Clave.
	 * @param bool   $unico   Si se pide un solo valor.
	 * @return mixed
	 */
	function get_post_meta( $post_id, $clave = '', $unico = false ) {
		unset( $unico );
		return $GLOBALS['convoca_test_meta'][ (int) $post_id ][ (string) $clave ] ?? '';
	}
}

if ( ! function_exists( 'wp_generate_password' ) ) {
	/**
	 * Contraseña aleatoria (doble determinista: la prueba fija el sufijo del código).
	 *
	 * @param int  $largo     Longitud.
	 * @param bool $especial  Caracteres especiales.
	 * @param bool $extra     Caracteres extra.
	 * @return string
	 */
	function wp_generate_password( $largo = 12, $especial = true, $extra = false ) {
		unset( $especial, $extra );
		$base = $GLOBALS['convoca_courses_aleatorio'] ?? 'abcd1234';
		return substr( str_pad( (string) $base, (int) $largo, '0' ), 0, (int) $largo );
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	/**
	 * Datos del sitio (doble).
	 *
	 * @param string $campo Campo.
	 * @return string
	 */
	function get_bloginfo( $campo = '' ) {
		return 'name' === $campo ? (string) ( $GLOBALS['convoca_courses_sitio'] ?? 'El sitio' ) : '';
	}
}

if ( ! function_exists( 'sanitize_file_name' ) ) {
	/**
	 * Nombre de fichero seguro (doble: quita lo que no sea letra, número, guion o punto).
	 *
	 * @param string $nombre Nombre.
	 * @return string
	 */
	function sanitize_file_name( $nombre ) {
		return (string) preg_replace( '/[^A-Za-z0-9._-]/', '', (string) $nombre );
	}
}

if ( ! function_exists( 'trailingslashit' ) ) {
	/**
	 * Añade la barra final si falta.
	 *
	 * @param string $ruta Ruta.
	 * @return string
	 */
	function trailingslashit( $ruta ) {
		return rtrim( (string) $ruta, '/\\' ) . '/';
	}
}

if ( ! function_exists( 'esc_html_e' ) ) {
	/**
	 * Imprime un texto escapado (doble).
	 *
	 * @param string $texto  Texto.
	 * @param string $dominio Dominio (no se usa).
	 * @return void
	 */
	function esc_html_e( $texto, $dominio = '' ) {
		unset( $dominio );
		echo function_exists( 'esc_html' ) ? esc_html( $texto ) : $texto; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- doble de esc_html_e.
	}
}

if ( ! function_exists( 'esc_attr_e' ) ) {
	/**
	 * Imprime un atributo escapado (doble).
	 *
	 * @param string $texto   Texto.
	 * @param string $dominio Dominio (no se usa).
	 * @return void
	 */
	function esc_attr_e( $texto, $dominio = '' ) {
		unset( $dominio );
		echo function_exists( 'esc_attr' ) ? esc_attr( $texto ) : $texto; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- doble de esc_attr_e.
	}
}

if ( ! function_exists( 'wp_next_scheduled' ) ) {
	/**
	 * ¿Hay un evento programado? (doble que lee convoca_courses_cron).
	 *
	 * @param string $hook Gancho.
	 * @return int|false
	 */
	function wp_next_scheduled( $hook ) {
		return $GLOBALS['convoca_courses_cron'][ (string) $hook ] ?? false;
	}
}

if ( ! function_exists( 'wp_schedule_event' ) ) {
	/**
	 * Programa un evento (doble que apunta en convoca_courses_cron).
	 *
	 * @param int    $cuando Marca de tiempo.
	 * @param string $periodo Periodicidad.
	 * @param string $hook   Gancho.
	 * @return bool
	 */
	function wp_schedule_event( $cuando, $periodo, $hook ) {
		$GLOBALS['convoca_courses_cron'][ (string) $hook ] = array( (int) $cuando, (string) $periodo );
		return true;
	}
}

if ( ! function_exists( 'wp_unschedule_event' ) ) {
	/**
	 * Quita un evento programado (doble).
	 *
	 * @param int    $cuando Marca de tiempo.
	 * @param string $hook   Gancho.
	 * @return bool
	 */
	function wp_unschedule_event( $cuando, $hook ) {
		$GLOBALS['convoca_courses_cron_quitados'][] = array( (int) $cuando, (string) $hook );
		unset( $GLOBALS['convoca_courses_cron'][ (string) $hook ] );
		return true;
	}
}

if ( ! function_exists( 'get_post_time' ) ) {
	/**
	 * Fecha de una entrada (doble que lee convoca_courses_fechas).
	 *
	 * @param string $formato Formato.
	 * @param bool   $gmt     GMT.
	 * @param int    $post_id Entrada.
	 * @return int|string
	 */
	function get_post_time( $formato = 'U', $gmt = false, $post_id = 0 ) {
		unset( $gmt );
		$marca = (int) ( $GLOBALS['convoca_courses_fechas'][ (int) $post_id ] ?? 0 );

		return 'U' === $formato ? $marca : gmdate( (string) $formato, $marca );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	/**
	 * JSON de WordPress (doble que delega en json_encode).
	 *
	 * @param mixed $datos       Datos.
	 * @param int   $opciones    Opciones.
	 * @param int   $profundidad Profundidad.
	 * @return string|false
	 */
	function wp_json_encode( $datos, $opciones = 0, $profundidad = 512 ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- doble de wp_json_encode, aquí no hay WordPress.
		return json_encode( $datos, (int) $opciones, (int) $profundidad );
	}
}

if ( ! function_exists( 'get_post' ) ) {
	/**
	 * Una entrada (doble que sirve convoca_test_posts).
	 *
	 * @param int $post_id Identificador.
	 * @return object|null
	 */
	function get_post( $post_id = 0 ) {
		$post_id = (int) $post_id;

		if ( 0 === $post_id ) {
			return $GLOBALS['post'] ?? null;
		}

		return $GLOBALS['convoca_test_posts'][ $post_id ] ?? null;
	}
}

if ( ! function_exists( 'wp_insert_post' ) ) {
	/**
	 * Crea una entrada (doble que apunta lo insertado y devuelve un id fijo o un error).
	 *
	 * @param array $datos    Datos.
	 * @param bool  $wp_error Si devuelve un error.
	 * @return int|WP_Error
	 */
	function wp_insert_post( $datos = array(), $wp_error = false ) {
		unset( $wp_error );

		if ( isset( $GLOBALS['convoca_test_insert_error'] ) && $GLOBALS['convoca_test_insert_error'] ) {
			return new WP_Error( 'insert_fallido', 'No se pudo crear.' );
		}

		$GLOBALS['convoca_test_insertados'][] = $datos;
		return (int) ( $GLOBALS['convoca_test_nuevo_id'] ?? 100 );
	}
}

if ( ! function_exists( 'update_post_meta' ) ) {
	/**
	 * Guarda meta de una entrada (doble que escribe en convoca_test_meta).
	 *
	 * @param int    $post_id Entrada.
	 * @param string $clave   Clave.
	 * @param mixed  $valor   Valor.
	 * @return bool
	 */
	function update_post_meta( $post_id, $clave, $valor ) {
		$GLOBALS['convoca_test_meta'][ (int) $post_id ][ (string) $clave ] = $valor;
		return true;
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	/**
	 * ¿Es un error de WordPress? (doble).
	 *
	 * @param mixed $cosa Valor.
	 * @return bool
	 */
	function is_wp_error( $cosa ) {
		return $cosa instanceof WP_Error;
	}
}

if ( ! function_exists( 'get_post_field' ) ) {
	/**
	 * Campo de una entrada (doble que lee convoca_test_campos).
	 *
	 * @param string $campo   Campo.
	 * @param int    $post_id Entrada.
	 * @return string
	 */
	function get_post_field( $campo, $post_id = 0 ) {
		return (string) ( $GLOBALS['convoca_test_campos'][ (int) $post_id ][ (string) $campo ] ?? '' );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * Clave saneada (doble: solo minúsculas, números, guion y guion bajo).
	 *
	 * @param string $clave Clave.
	 * @return string
	 */
	function sanitize_key( $clave ) {
		return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $clave ) );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	/**
	 * URL saneada para guardar (doble: quita espacios y esquemas raros).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	function esc_url_raw( $url ) {
		$url = trim( (string) $url );
		return (string) preg_replace( '/[^A-Za-z0-9:\/?#\[\]@!$&\'()*+,;=._~%\-]/', '', $url );
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	/**
	 * Capacidades de la persona (doble que lee convoca_test_caps).
	 *
	 * @param string $capacidad Capacidad.
	 * @return bool
	 */
	function current_user_can( $capacidad ) {
		$caps = $GLOBALS['convoca_test_caps'] ?? array();
		return ! empty( $caps[ (string) $capacidad ] );
	}
}

if ( ! function_exists( 'add_submenu_page' ) ) {
	/**
	 * Añade una página bajo un menú (doble que apunta los argumentos).
	 *
	 * @param string $padre   Menú padre.
	 * @param string $titulo  Título.
	 * @param string $menu    Etiqueta del menú.
	 * @param string $cap     Capacidad.
	 * @param string $slug    Identificador.
	 * @param mixed  $render  Devolución de llamada.
	 * @return string
	 */
	function add_submenu_page( $padre, $titulo = '', $menu = '', $cap = '', $slug = '', $render = null ) {
		$GLOBALS['convoca_courses_submenus'][ (string) $slug ] = array(
			'padre'  => (string) $padre,
			'titulo' => (string) $titulo,
			'menu'   => (string) $menu,
			'cap'    => (string) $cap,
			'render' => $render,
		);

		return 'hook-' . (string) $slug;
	}
}

if ( ! function_exists( 'register_setting' ) ) {
	/**
	 * Registra un ajuste (doble que apunta su saneado y su valor por defecto).
	 *
	 * @param string $grupo   Grupo.
	 * @param string $opcion  Opción.
	 * @param array  $args    Argumentos.
	 * @return void
	 */
	function register_setting( $grupo, $opcion, $args = array() ) {
		$GLOBALS['convoca_courses_ajustes'][ (string) $grupo ][ (string) $opcion ] = $args;
	}
}

if ( ! function_exists( 'settings_fields' ) ) {
	/**
	 * Campos ocultos del formulario de ajustes (doble: imprime el grupo).
	 *
	 * @param string $grupo Grupo.
	 * @return void
	 */
	function settings_fields( $grupo ) {
		echo '<input type="hidden" name="option_page" value="' . esc_attr( (string) $grupo ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- doble de settings_fields.
	}
}

if ( ! function_exists( 'submit_button' ) ) {
	/**
	 * Botón de guardar (doble).
	 *
	 * @param string $texto Texto.
	 * @return void
	 */
	function submit_button( $texto = 'Guardar cambios' ) {
		echo '<button type="submit">' . esc_html( (string) $texto ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- doble de submit_button.
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	/**
	 * Atributo escapado (doble).
	 *
	 * @param string $texto Texto.
	 * @return string
	 */
	function esc_attr( $texto ) {
		return htmlspecialchars( (string) $texto, ENT_QUOTES );
	}
}

if ( ! function_exists( 'checked' ) ) {
	/**
	 * Atributo `checked` (doble).
	 *
	 * @param mixed $actual   Valor actual.
	 * @param mixed $esperado Valor esperado.
	 * @param bool  $imprimir Si se imprime.
	 * @return string
	 */
	function checked( $actual, $esperado = true, $imprimir = true ) {
		$salida = (string) $actual === (string) $esperado ? ' checked="checked"' : '';

		if ( $imprimir ) {
			echo $salida; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- doble de checked.
		}

		return $salida;
	}
}

if ( ! function_exists( 'selected' ) ) {
	/**
	 * Atributo `selected` (doble).
	 *
	 * @param mixed $actual   Valor actual.
	 * @param mixed $esperado Valor esperado.
	 * @param bool  $imprimir Si se imprime.
	 * @return string
	 */
	function selected( $actual, $esperado = true, $imprimir = true ) {
		$salida = (string) $actual === (string) $esperado ? ' selected="selected"' : '';

		if ( $imprimir ) {
			echo $salida; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- doble de selected.
		}

		return $salida;
	}
}

if ( ! function_exists( 'wp_is_post_revision' ) ) {
	/**
	 * Revisión (doble: nunca).
	 *
	 * @param int $post_id Entrada.
	 * @return false
	 */
	function wp_is_post_revision( $post_id ) {
		unset( $post_id );
		return false;
	}
}

if ( ! function_exists( 'wp_is_post_autosave' ) ) {
	/**
	 * Autoguardado (doble: nunca).
	 *
	 * @param int $post_id Entrada.
	 * @return false
	 */
	function wp_is_post_autosave( $post_id ) {
		unset( $post_id );
		return false;
	}
}

if ( ! function_exists( 'get_post_status' ) ) {
	/**
	 * Estado de una entrada (doble sobre convoca_test_posts).
	 *
	 * @param int|object $post Entrada o id.
	 * @return string|false
	 */
	function get_post_status( $post ) {
		$objeto = is_object( $post ) ? $post : get_post( $post );
		return is_object( $objeto ) ? ( $objeto->post_status ?? false ) : false;
	}
}

if ( ! function_exists( 'delete_post_meta' ) ) {
	/**
	 * Borra meta (doble sobre convoca_test_meta).
	 *
	 * @param int    $post_id Entrada.
	 * @param string $clave   Clave.
	 * @return bool
	 */
	function delete_post_meta( $post_id, $clave ) {
		unset( $GLOBALS['convoca_test_meta'][ (int) $post_id ][ (string) $clave ] );
		return true;
	}
}

if ( ! function_exists( 'user_trailingslashit' ) ) {
	/**
	 * Barra final (doble).
	 *
	 * @param string $ruta Ruta.
	 * @return string
	 */
	function user_trailingslashit( $ruta ) {
		return rtrim( (string) $ruta, '/' ) . '/';
	}
}

if ( ! function_exists( 'add_rewrite_rule' ) ) {
	/**
	 * Regla de rewrite (doble que la apunta).
	 *
	 * @param string $regex Regla.
	 * @param string $query Consulta.
	 * @param string $after Posición.
	 * @return bool
	 */
	function add_rewrite_rule( $regex, $query, $after = 'bottom' ) {
		$GLOBALS['convoca_test_rewrites'][] = array( (string) $regex, (string) $query, (string) $after );
		return true;
	}
}

if ( ! function_exists( 'get_query_var' ) ) {
	/**
	 * Variable de consulta (doble).
	 *
	 * @param string $clave Clave.
	 * @return mixed
	 */
	function get_query_var( $clave ) {
		return $GLOBALS['convoca_test_query_vars'][ (string) $clave ] ?? '';
	}
}

if ( ! function_exists( 'status_header' ) ) {
	/**
	 * Cabecera de estado (doble que la apunta).
	 *
	 * @param int $codigo Código.
	 * @return void
	 */
	function status_header( $codigo ) {
		$GLOBALS['convoca_test_status'] = (int) $codigo;
	}
}

if ( ! function_exists( 'get_header' ) ) {
	/**
	 * Cabecera del tema (doble).
	 *
	 * @return void
	 */
	function get_header() {
		$GLOBALS['convoca_test_header'] = true;
	}
}

if ( ! function_exists( 'get_footer' ) ) {
	/**
	 * Pie del tema (doble).
	 *
	 * @return void
	 */
	function get_footer() {
		$GLOBALS['convoca_test_footer'] = true;
	}
}

if ( ! function_exists( 'flush_rewrite_rules' ) ) {
	/**
	 * Regenera reglas (doble que cuenta las veces).
	 *
	 * @param bool $duro Si es duro.
	 * @return void
	 */
	function flush_rewrite_rules( $duro = true ) {
		unset( $duro );
		$GLOBALS['convoca_test_flush'] = ( $GLOBALS['convoca_test_flush'] ?? 0 ) + 1;
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	/**
	 * Sanea HTML de entrada (doble: devuelve el texto tal cual).
	 *
	 * @param string $texto Texto.
	 * @return string
	 */
	function wp_kses_post( $texto ) {
		return (string) $texto;
	}
}

if ( ! function_exists( 'get_attached_file' ) ) {
	/**
	 * Ruta de un adjunto (doble que lee convoca_test_attached).
	 *
	 * @param int $adjunto Adjunto.
	 * @return string
	 */
	function get_attached_file( $adjunto ) {
		return (string) ( $GLOBALS['convoca_test_attached'][ (int) $adjunto ] ?? '' );
	}
}

if ( ! function_exists( 'update_attached_file' ) ) {
	/**
	 * Guarda la ruta de un adjunto (doble).
	 *
	 * @param int    $adjunto Adjunto.
	 * @param string $ruta    Ruta.
	 * @return bool
	 */
	function update_attached_file( $adjunto, $ruta ) {
		$GLOBALS['convoca_test_attached'][ (int) $adjunto ] = (string) $ruta;
		return true;
	}
}

if ( ! function_exists( 'wp_get_upload_dir' ) ) {
	/**
	 * Directorios de subidas (doble configurable).
	 *
	 * @return array<string, string>
	 */
	function wp_get_upload_dir() {
		return $GLOBALS['convoca_test_uploads'] ?? array(
			'basedir' => sys_get_temp_dir() . '/convoca-uploads',
			'baseurl' => 'http://ejemplo.test/uploads',
			'path'    => sys_get_temp_dir() . '/convoca-uploads',
			'url'     => 'http://ejemplo.test/uploads',
		);
	}
}

if ( ! function_exists( 'wp_mkdir_p' ) ) {
	/**
	 * Crea un directorio (doble).
	 *
	 * @param string $dir Directorio.
	 * @return bool
	 */
	function wp_mkdir_p( $dir ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- doble del arnés.
		return is_dir( $dir ) || mkdir( $dir, 0777, true );
	}
}

if ( ! function_exists( 'wp_unique_filename' ) ) {
	/**
	 * Nombre libre (doble: el mismo).
	 *
	 * @param string $dir  Directorio.
	 * @param string $name Nombre.
	 * @return string
	 */
	function wp_unique_filename( $dir, $name ) {
		unset( $dir );
		return (string) $name;
	}
}

if ( ! function_exists( 'sanitize_email' ) ) {
	/**
	 * Correo saneado (doble: minúsculas y sin espacios).
	 *
	 * @param string $email Correo.
	 * @return string
	 */
	function sanitize_email( $email ) {
		return strtolower( trim( (string) $email ) );
	}
}

if ( ! function_exists( 'is_email' ) ) {
	/**
	 * Correo válido (doble simple).
	 *
	 * @param string $email Correo.
	 * @return bool
	 */
	function is_email( $email ) {
		return (bool) filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'esc_textarea' ) ) {
	/**
	 * Texto escapado para textarea (doble).
	 *
	 * @param string $text Texto.
	 * @return string
	 */
	function esc_textarea( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wpautop' ) ) {
	/**
	 * Párrafos (doble simple).
	 *
	 * @param string $texto Texto.
	 * @return string
	 */
	function wpautop( $texto ) {
		$texto = trim( (string) $texto );
		return '' === $texto ? '' : '<p>' . str_replace( "\n\n", "</p>\n<p>", $texto ) . '</p>';
	}
}

if ( ! function_exists( 'remove_query_arg' ) ) {
	/**
	 * Quita un parámetro de la URL (doble).
	 *
	 * @param string $clave Clave.
	 * @param string $url   URL.
	 * @return string
	 */
	function remove_query_arg( $clave, $url = '' ) {
		unset( $clave );
		return (string) $url;
	}
}

if ( ! function_exists( 'is_ssl' ) ) {
	/**
	 * ¿HTTPS? (doble).
	 *
	 * @return bool
	 */
	function is_ssl() {
		return false;
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * Sin etiquetas (doble).
	 *
	 * @param string $texto Texto.
	 * @return string
	 */
	function wp_strip_all_tags( $texto ) {
		return trim( strip_tags( (string) $texto ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- doble de pruebas.
	}
}

if ( ! function_exists( 'get_the_excerpt' ) ) {
	/**
	 * Extracto (doble).
	 *
	 * @param int|object $post Entrada.
	 * @return string
	 */
	function get_the_excerpt( $post = 0 ) {
		$objeto = is_object( $post ) ? $post : get_post( $post );
		return is_object( $objeto ) ? (string) ( $objeto->post_excerpt ?? '' ) : '';
	}
}

if ( ! function_exists( 'get_the_post_thumbnail_url' ) ) {
	/**
	 * Imagen destacada (doble: sin imagen).
	 *
	 * @param int|object $post Entrada.
	 * @param string     $size Tamaño.
	 * @return string|false
	 */
	function get_the_post_thumbnail_url( $post = 0, $size = 'full' ) {
		unset( $post, $size );
		return false;
	}
}

if ( ! function_exists( 'get_page_by_path' ) ) {
	/**
	 * Busca una página por ruta (doble: no hay).
	 *
	 * @param string $ruta      Ruta.
	 * @param string $salida    Salida.
	 * @param string $post_type Tipo.
	 * @return object|null
	 */
	function get_page_by_path( $ruta, $salida = 'OBJECT', $post_type = 'page' ) {
		unset( $ruta, $salida, $post_type );
		return null;
	}
}

if ( ! function_exists( 'wp_insert_post' ) ) {
	/**
	 * Inserta una entrada (doble: no inserta).
	 *
	 * @param array<string,mixed> $datos Datos.
	 * @param bool                $wp_error Devolver error.
	 * @return int
	 */
	function wp_insert_post( $datos = array(), $wp_error = false ) {
		unset( $datos, $wp_error );
		return 0;
	}
}

if ( ! function_exists( 'wp_is_block_theme' ) ) {
	/**
	 * ¿Tema FSE? (doble controlado por la prueba).
	 *
	 * @return bool
	 */
	function wp_is_block_theme() {
		return (bool) ( $GLOBALS['convoca_test_block_theme'] ?? false );
	}
}

if ( ! function_exists( 'remove_action' ) ) {
	/**
	 * Quita una acción (doble: no hay registro de acciones en el arnés).
	 *
	 * @param string   $hook     Hook.
	 * @param callable $callback Callback.
	 * @param int      $priority Prioridad.
	 * @return bool
	 */
	function remove_action( $hook, $callback, $priority = 10 ) {
		unset( $hook, $callback, $priority );
		return true;
	}
}

if ( ! function_exists( 'language_attributes' ) ) {
	/**
	 * Atributos del documento.
	 *
	 * @return void
	 */
	function language_attributes() {
		echo 'lang="es-ES"';
	}
}

if ( ! function_exists( 'bloginfo' ) ) {
	/**
	 * Datos del sitio.
	 *
	 * @param string $campo Campo.
	 * @return void
	 */
	function bloginfo( $campo = '' ) {
		if ( 'charset' === $campo ) {
			echo 'UTF-8';
		}
	}
}

if ( ! function_exists( 'wp_head' ) ) {
	/**
	 * Head de WordPress.
	 *
	 * @return void
	 */
	function wp_head() {
		echo '<meta name="wp-head" />';
	}
}

if ( ! function_exists( 'wp_body_open' ) ) {
	/**
	 * Apertura del body.
	 *
	 * @return void
	 */
	function wp_body_open() {
		echo '<a id="wp-body-open"></a>';
	}
}

if ( ! function_exists( 'body_class' ) ) {
	/**
	 * Clases del body, pasando por los filtros.
	 *
	 * @return void
	 */
	function body_class() {
		$clases = array( 'home', 'blog' );
		$filtro = $GLOBALS['convoca_courses_filtros']['body_class'] ?? null;

		if ( is_array( $filtro ) && isset( $filtro['callback'] ) && is_callable( $filtro['callback'] ) ) {
			$clases = (array) call_user_func( $filtro['callback'], $clases );
		}

		echo 'class="' . esc_attr( implode( ' ', $clases ) ) . '"';
	}
}

if ( ! function_exists( 'do_blocks' ) ) {
	/**
	 * Partes de plantilla del tema.
	 *
	 * @param string $bloque Bloque.
	 * @return string
	 */
	function do_blocks( $bloque ) {
		if ( false !== strpos( (string) $bloque, '"slug":"header"' ) ) {
			return '<header class="site-header">Cabecera</header>';
		}

		if ( false !== strpos( (string) $bloque, '"slug":"footer"' ) ) {
			return '<footer>Pie</footer>';
		}

		return '';
	}
}

if ( ! function_exists( 'get_stylesheet' ) ) {
	/**
	 * Tema activo.
	 *
	 * @return string
	 */
	function get_stylesheet() {
		return 'convoca';
	}
}

if ( ! function_exists( 'wp_footer' ) ) {
	/**
	 * Footer de WordPress.
	 *
	 * @return void
	 */
	function wp_footer() {
		echo '<script id="wp-footer"></script>';
	}
}
